<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A read-only reporting API key for one organization. The plain key
 * ("rad_" + 40 random characters) is returned once by generate(); only its
 * SHA-256 hash is stored.
 */
class OrganizationApiKey extends Model
{
    protected $fillable = ['organization_id', 'name', 'prefix', 'token_hash', 'created_by', 'last_used_at'];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_used_at' => 'datetime'];

    /** Maximum keys per organization. */
    public const MAX_PER_ORGANIZATION = 10;

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return array{0: self, 1: string} the saved key and the plain key to show once */
    public static function generate(Organization $organization, string $name, User $creator): array
    {
        $plain = 'rad_'.Str::random(40);

        $key = static::create([
            'organization_id' => $organization->id,
            'name' => $name,
            'prefix' => substr($plain, 0, 10),
            'token_hash' => self::hash($plain),
            'created_by' => $creator->id,
        ]);

        return [$key, $plain];
    }

    public static function findByPlain(string $plain): ?self
    {
        return str_starts_with($plain, 'rad_') ? static::with('organization.owner')->where('token_hash', self::hash($plain))->first() : null;
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
