<?php

namespace Tests\Fakes;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * PSR-18 transport for the Anthropic SDK in tests: returns queued Messages
 * API responses and records every request body. No network.
 */
class FakeAnthropicTransport implements ClientInterface
{
    /** @var array<int, array{status:int, body:array}> */
    private array $queue = [];

    /** @var array<int, array> decoded request bodies */
    public array $requests = [];

    /** Queue a successful reply whose text is $text (JSON-encoded if an array). */
    public function reply(string|array $text, int $in = 1000, int $out = 500, string $stop = 'end_turn'): self
    {
        $this->queue[] = ['status' => 200, 'body' => [
            'id' => 'msg_'.count($this->queue), 'type' => 'message', 'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => is_array($text) ? json_encode($text) : $text]],
            'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => $in, 'output_tokens' => $out],
        ]];

        return $this;
    }

    public function fail(int $status = 500, string $type = 'api_error'): self
    {
        $this->queue[] = ['status' => $status, 'body' => ['type' => 'error', 'error' => ['type' => $type, 'message' => 'boom']]];

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = json_decode((string) $request->getBody(), true);
        $next = array_shift($this->queue) ?? ['status' => 500, 'body' => ['type' => 'error', 'error' => ['type' => 'api_error', 'message' => 'no reply queued']]];

        return new Response($next['status'], ['content-type' => 'application/json'], json_encode($next['body']));
    }
}
