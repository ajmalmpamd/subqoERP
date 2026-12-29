<?php

namespace Database\Factories;

use App\Enums\AiMessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiMessage>
 */
class AiMessageFactory extends Factory
{
    protected $model = AiMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => AiConversation::factory(),
            'role' => AiMessageRole::User,
            'content' => fake()->sentence(),
            'tool_calls' => null,
            'model_name' => null,
            'input_tokens' => null,
            'output_tokens' => null,
            'latency_ms' => null,
        ];
    }

    public function assistant(): static
    {
        return $this->state(fn () => [
            'role' => AiMessageRole::Assistant,
            'model_name' => 'gemini-2.5-flash',
            'input_tokens' => fake()->numberBetween(80, 400),
            'output_tokens' => fake()->numberBetween(40, 250),
            'latency_ms' => fake()->numberBetween(200, 1500),
        ]);
    }
}