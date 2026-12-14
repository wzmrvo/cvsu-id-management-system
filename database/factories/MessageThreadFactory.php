<?php

namespace Database\Factories;

use App\Enums\MessageCategory;
use App\Enums\MessageThreadKind;
use App\Enums\MessageThreadStatus;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageThread>
 */
class MessageThreadFactory extends Factory
{
    protected $model = MessageThread::class;

    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(4),
            'category' => MessageCategory::Application,
            'kind' => MessageThreadKind::Direct,
            'created_by' => User::factory(),
            'status' => MessageThreadStatus::Open,
            'last_message_at' => now(),
        ];
    }
}
