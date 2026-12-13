<?php

namespace Database\Factories;

use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationDocument>
 */
class ApplicationDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->uuid().'.jpg';

        return [
            'application_id' => Application::factory(),
            'type' => DocumentType::PhotoSubmitted,
            'disk' => 'local',
            'path' => 'private/documents/'.$name,
            'original_name' => 'photo.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 12450,
            'width' => 600,
            'height' => 600,
            'sha256' => hash('sha256', $name),
            'state' => DocumentState::Active,
            'uploaded_by' => User::factory(),
        ];
    }
}
