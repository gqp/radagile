<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Models\AiUsage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * The one gateway for every AI feature.
 *
 * - Off unless an Anthropic key is configured, the admin master switch
 *   (setting ai_enabled) is on, and that feature's switch
 *   (setting ai_feature_<feature>) is on: Admin → Settings → AI assistant.
 * - The user's plan must include the tool (plan feature "ai-<feature>").
 * - Each user gets their plan's ai_monthly_limit successful uses per calendar
 *   month (null = unlimited, 0 = none); admins are unlimited.
 * - Calls Claude Haiku 5.5 (config services.anthropic.model) at low effort,
 *   optionally constrained to a JSON schema, and logs tokens + estimated cost
 *   to ai_usages.
 */
class Ai
{
    /** Feature key => label shown in admin. Settings are ai_feature_<key>. */
    public const FEATURES = [
        'questions' => 'Question drafting',
        'explain' => 'Explain this question',
        'feedback' => 'Results feedback',
        'clarity' => 'Question clarity check',
    ];

    /** Tools only admins use: not offered on plans. */
    public const ADMIN_ONLY = ['clarity'];

    /** Longer explanation shown under each feature switch in admin. */
    public const FEATURE_HELP = [
        'questions' => 'Single AI questions and full assessment drafts.',
        'explain' => 'Plain-language help with a question while someone takes an assessment, for their team\'s framework and domain. Shared between similar teams, so it\'s nearly free.',
        'feedback' => 'What should we work on next? on the results page: strengths, focus areas and next steps from the team\'s scores. Made once per assessment and shared with the team.',
        'clarity' => 'Admins only: on the question form, flags vague, two-in-one or framework-specific wording and suggests a clearer version and scoring guide.',
    ];

    /** Dollar amount for small AI costs: "$0.00028", "$0.42", "$12.50". */
    public static function money(float $usd): string
    {
        if ($usd == 0.0) {
            return '$0';
        }

        return '$'.($usd < 0.01 ? rtrim(number_format($usd, 5), '0') : number_format($usd, 2));
    }

    public function __construct(private ?Client $client = null) {}

    public static function configured(): bool
    {
        return filled(config('services.anthropic.api_key'));
    }

    public static function enabled(string $feature): bool
    {
        return self::configured()
            && (bool) Setting::get('ai_enabled')
            && (bool) Setting::get('ai_feature_'.$feature);
    }

    /** Uses per month for this user; null = unlimited. */
    public static function monthlyLimit(User $user): ?int
    {
        if ($user->hasPermissionTo('access-admin-panel')) {
            return null;
        }

        $plan = $user->activeSubscription()?->plan;

        return $plan ? $plan->ai_monthly_limit : 0;
    }

    public static function usedThisMonth(User $user): int
    {
        return AiUsage::where('user_id', $user->id)
            ->where('status', 'success')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    /** Uses left this month; null = unlimited. */
    public static function remaining(User $user): ?int
    {
        $limit = self::monthlyLimit($user);

        return $limit === null ? null : max(0, $limit - self::usedThisMonth($user));
    }

    /** Plan feature key that grants an AI tool, e.g. "ai-questions". */
    public static function planFeatureKey(string $feature): string
    {
        return 'ai-'.$feature;
    }

    /** Plan feature key => label, for the plan form ("AI tools"). */
    public static function planFeatures(): array
    {
        return collect(self::FEATURES)->except(self::ADMIN_ONLY)->mapWithKeys(fn ($label, $key) => [self::planFeatureKey($key) => $label])->all();
    }

    /** Whether the user's plan includes this AI tool (admins: always). */
    public static function planAllows(User $user, string $feature): bool
    {
        if ($user->hasPermissionTo('access-admin-panel')) {
            return true;
        }

        return (bool) $user->activeSubscription()?->plan?->hasFeature(self::planFeatureKey($feature));
    }

    /** Whether to offer this feature to this user right now. */
    public static function allowed(User $user, string $feature): bool
    {
        if (! self::enabled($feature) || ! self::planAllows($user, $feature)) {
            return false;
        }
        $remaining = self::remaining($user);

        return $remaining === null || $remaining > 0;
    }

    /**
     * Run one AI request.
     *
     * @param  array{system?: string, schema?: array, maxTokens?: int, teamId?: int|null, timeout?: float}  $options
     * @return array{text: string, data: array|null}
     *
     * @throws AiUnavailableException with a message safe to show the user
     */
    public function generate(User $user, string $feature, string $prompt, array $options = []): array
    {
        if (! self::enabled($feature)) {
            throw new AiUnavailableException('The AI assistant is turned off right now.');
        }
        if (! self::planAllows($user, $feature)) {
            throw new AiUnavailableException("Your plan doesn't include this AI tool.");
        }
        $remaining = self::remaining($user);
        if ($remaining !== null && $remaining <= 0) {
            throw new AiUnavailableException("You've used all your AI uses for this month. They reset on the 1st.");
        }

        $model = (string) config('services.anthropic.model');
        $outputConfig = ['effort' => 'low'];
        if (isset($options['schema'])) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $options['schema']];
        }

        try {
            $client = $this->client ??= new Client(
                apiKey: config('services.anthropic.api_key'),
                requestOptions: ['timeout' => $options['timeout'] ?? 60.0, 'maxRetries' => 1],
            );

            $message = $client->messages->create(
                model: $model,
                maxTokens: $options['maxTokens'] ?? 4000,
                system: $options['system'] ?? null,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: $outputConfig,
            );
        } catch (RateLimitException $e) {
            $this->log($user, $feature, $model, $options, null, 'error');
            throw new AiUnavailableException('The AI assistant is busy. Please try again in a minute.');
        } catch (APIStatusException $e) {
            Log::error('AI request failed', ['feature' => $feature, 'type' => $e->type?->value, 'message' => $e->getMessage()]);
            $this->log($user, $feature, $model, $options, null, 'error');
            throw new AiUnavailableException('The AI assistant had a problem. Please try again.');
        } catch (APIConnectionException $e) {
            Log::error('AI connection failed', ['feature' => $feature, 'message' => $e->getMessage()]);
            $this->log($user, $feature, $model, $options, null, 'error');
            throw new AiUnavailableException("Couldn't reach the AI assistant. Please try again.");
        } catch (AnthropicException $e) {
            Log::error('AI request error', ['feature' => $feature, 'message' => $e->getMessage()]);
            $this->log($user, $feature, $model, $options, null, 'error');
            throw new AiUnavailableException('The AI assistant had a problem. Please try again.');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        if ($message->stopReason === 'refusal' || $text === '') {
            $this->log($user, $feature, $model, $options, $message->usage, 'error');
            throw new AiUnavailableException("The AI assistant couldn't help with that request.");
        }

        $data = null;
        if (isset($options['schema'])) {
            $data = json_decode($text, true);
            if (! is_array($data)) {
                Log::error('AI returned invalid JSON', ['feature' => $feature, 'stop' => $message->stopReason]);
                $this->log($user, $feature, $model, $options, $message->usage, 'error');
                throw new AiUnavailableException('The AI assistant gave an incomplete answer. Please try again.');
            }
        }

        $this->log($user, $feature, $model, $options, $message->usage, 'success');

        return ['text' => $text, 'data' => $data];
    }

    private function log(User $user, string $feature, string $model, array $options, ?object $usage, string $status): void
    {
        $in = (int) ($usage->inputTokens ?? 0);
        $out = (int) ($usage->outputTokens ?? 0);
        $cached = (int) ($usage->cacheReadInputTokens ?? 0);
        [$inPrice, $outPrice] = config("services.anthropic.prices.{$model}", [0, 0]);

        AiUsage::create([
            'user_id' => $user->id,
            'team_id' => $options['teamId'] ?? null,
            'feature' => $feature,
            'model' => $model,
            'input_tokens' => $in,
            'output_tokens' => $out,
            'cache_read_tokens' => $cached,
            'cost_usd' => ($in * $inPrice + $cached * $inPrice * 0.1 + $out * $outPrice) / 1_000_000,
            'status' => $status,
        ]);
    }
}
