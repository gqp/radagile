<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One AI call: who, which feature, tokens and estimated cost (App\Services\Ai\Ai). */
class AiUsage extends Model
{
    protected $fillable = [
        'user_id', 'team_id', 'feature', 'model',
        'input_tokens', 'output_tokens', 'cache_read_tokens', 'cost_usd', 'status',
    ];

    protected $casts = ['cost_usd' => 'decimal:6'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
