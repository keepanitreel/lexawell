<?php

namespace App\Services\Indexing;

use App\Models\ApiCredential;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class EmbeddingService
{
    /**
     * Generate an embedding for a single text.
     *
     * @return list<float>
     */
    public function embed(string $text, ApiCredential $credential): array
    {
        $result = $this->embedBatch([$text], $credential);

        return $result[0];
    }

    /**
     * Generate embeddings for multiple texts in a single API call.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedBatch(array $texts, ApiCredential $credential): array
    {
        return match ($credential->provider) {
            'openai' => $this->embedWithOpenAi($texts, $credential),
            default => throw new \InvalidArgumentException("Unsupported embedding provider: {$credential->provider}"),
        };
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     *
     * @throws RequestException
     */
    private function embedWithOpenAi(array $texts, ApiCredential $credential): array
    {
        $response = Http::withToken($credential->api_key)
            ->post('https://api.openai.com/v1/embeddings', [
                'model' => 'text-embedding-3-small',
                'input' => $texts,
            ])
            ->throw();

        $data = $response->json('data');

        // Sort by index to ensure order matches input
        usort($data, fn ($a, $b) => $a['index'] <=> $b['index']);

        return array_map(fn ($item) => $item['embedding'], $data);
    }
}
