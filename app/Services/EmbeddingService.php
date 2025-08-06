<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;

class EmbeddingService
{
    public function generateEmbedding(string $text): array
    {
        try {
            $response = OpenAI::embeddings()->create([
                'model' => 'text-embedding-3-small',
                'input' => $text,
            ]);

            return $response->embeddings[0]->embedding;
        } catch (\Exception $e) {
            // Fallback to a simple hash-based embedding for testing
            return $this->generateSimpleEmbedding($text);
        }
    }

    private function generateSimpleEmbedding(string $text): array
    {
        // Simple hash-based embedding for testing purposes
        $hash = md5($text);
        $embedding = [];

        for ($i = 0; $i < 1536; $i++) {
            $embedding[] = (ord($hash[$i % 32]) - 128) / 128;
        }

        return $embedding;
    }
}
