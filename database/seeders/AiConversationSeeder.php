<?php

namespace Database\Seeders;

use App\Enums\AiMessageRole;
use App\Enums\ToolLogStatus;
use App\Models\AiConversation;
use App\Models\AiToolLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class AiConversationSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->firstOrFail();

        $conversation = AiConversation::query()->firstOrCreate(
            ['user_id' => $owner->id, 'title' => 'Overdue invoices check'],
            ['status' => 'active', 'last_message_at' => now()]
        );

        if ($conversation->messages()->exists()) {
            return;
        }

        $conversation->messages()->create([
            'role' => AiMessageRole::User,
            'content' => 'Which invoices are currently overdue?',
        ]);

        $assistantMessage = $conversation->messages()->create([
            'role' => AiMessageRole::Assistant,
            'content' => 'There are 2 overdue invoices: INV-2026-0002 (Deccan Tech Solutions) and INV-2026-0003 (Patel Industrial Supplies).',
            'tool_calls' => [['name' => 'get_overdue_invoices', 'args' => ['limit' => 10]]],
            'model_name' => 'gemini-2.5-flash',
            'input_tokens' => 142,
            'output_tokens' => 58,
            'latency_ms' => 640,
        ]);

        AiToolLog::query()->create([
            'user_id' => $owner->id,
            'conversation_id' => $conversation->id,
            'message_id' => $assistantMessage->id,
            'tool_name' => 'get_overdue_invoices',
            'input_arguments' => ['limit' => 10],
            'output_summary' => ['overdue_count' => 2],
            'status' => ToolLogStatus::Success,
            'execution_time_ms' => 18,
            'created_at' => now(),
        ]);
    }
}