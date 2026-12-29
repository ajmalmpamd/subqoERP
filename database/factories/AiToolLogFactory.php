<?php

namespace Database\Factories;

use App\Enums\ToolLogStatus;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiToolLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiToolLog>
 */
class AiToolLogFactory extends Factory
{
    protected $model = AiToolLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'conversation_id' => AiConversation::factory(),
            'message_id' => AiMessage::factory(),
            'tool_name' => 'get_overdue_invoices',
            'input_arguments' => ['limit' => 10],
            'output_summary' => ['count' => 2],
            'status' => ToolLogStatus::Success,
            'error_message' => null,
            'execution_time_ms' => fake()->numberBetween(5, 80),
            'created_at' => now(),
        ];
    }

    public function rejected(string $reason = 'Tool not permitted'): static
    {
        return $this->state(fn () => [
            'status' => ToolLogStatus::Rejected,
            'error_message' => $reason,
        ]);
    }

    public function failed(string $reason = 'Validation failed'): static
    {
        return $this->state(fn () => [
            'status' => ToolLogStatus::Failed,
            'error_message' => $reason,
        ]);
    }
}