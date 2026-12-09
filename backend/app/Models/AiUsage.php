<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsage extends Model
{
    protected $table = 'ai_usage';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'billed_to_user_id', 'feature', 'provider', 'model', 'input_tokens', 'output_tokens', 'cache_read_tokens',
        'cache_write_tokens', 'cost_usd', 'duration_ms', 'success', 'error',
    ];

    protected function casts(): array
    {
        return ['cost_usd' => 'float', 'success' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
