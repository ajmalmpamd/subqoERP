<?php

namespace App\Models;

use App\Enums\ToolLogStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiToolLog extends Model
{
    /** @use HasFactory<\Database\Factories\AiToolLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'conversation_id',
        'message_id',
        'tool_name',
        'input_arguments',
        'output_summary',
        'status',
        'error_message',
        'execution_time_ms',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_arguments' => 'array',
            'output_summary' => 'array',
            'status' => ToolLogStatus::class,
            'execution_time_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'message_id');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', ToolLogStatus::Failed->value);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', ToolLogStatus::Rejected->value);
    }

    public function scopeForTool(Builder $query, string $toolName): Builder
    {
        return $query->where('tool_name', $toolName);
    }
}