<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DocumentPage>
 */
class DocumentPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_id' => Document::factory(),
            'page_number' => $this->faker->numberBetween(1, 100),
            'content' => $this->faker->paragraphs(3, true),
            'embedding' => array_map(fn() => $this->faker->randomFloat(3, -1, 1), range(1, 1536)),
        ];
    }
}
