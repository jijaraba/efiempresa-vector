<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'original_filename' => $this->faker->word().'.pdf',
            'file_path' => 'documents/'.$this->faker->uuid().'.pdf',
            'total_pages' => $this->faker->numberBetween(1, 50),
            'language' => $this->faker->randomElement(['en', 'es', 'fr', 'de']),
            'user_id' => User::factory(),
        ];
    }
}
