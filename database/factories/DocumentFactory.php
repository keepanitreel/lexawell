<?php

namespace Database\Factories;

use App\Models\DataSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'data_source_id' => DataSource::factory(),
            'title' => fake()->sentence(3),
            'file_path' => null,
            'mime_type' => fake()->randomElement(['application/pdf', 'text/plain', 'text/csv']),
            'file_size' => fake()->numberBetween(1024, 1048576),
            'content_hash' => fake()->sha256(),
            'chunk_count' => 0,
        ];
    }
}
