<?php

namespace Database\Factories;

use App\Enums\MessageEmailStatus;
use App\Enums\MessageSource;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'thread_id' => MessageThread::factory(),
            'sender_id' => User::factory(),
            'sender_role' => 'student',
            'body' => fake()->paragraph(),
            'is_system' => false,
            'email_status' => MessageEmailStatus::NotApplicable,
            'source' => MessageSource::Web,
        ];
    }
}
