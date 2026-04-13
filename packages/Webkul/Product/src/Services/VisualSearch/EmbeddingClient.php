<?php

namespace Webkul\Product\Services\VisualSearch;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EmbeddingClient
{
    /**
     * Generate embeddings from a stored file path.
     */
    public function embedStoragePath(string $path): ?array
    {
        if (! Storage::exists($path)) {
            return null;
        }

        return $this->embedBinary(
            Storage::get($path),
            basename($path),
            Storage::mimeType($path) ?: 'image/jpeg'
        );
    }

    /**
     * Generate embeddings from binary image contents.
     */
    public function embedBinary(string $binary, string $filename, string $mimeType): ?array
    {
        if (! config('visual_search.enabled')) {
            return null;
        }

        try {
            $response = Http::timeout(config('visual_search.timeout', 10))
                ->attach('image', $binary, $filename, ['Content-Type' => $mimeType])
                ->post(config('visual_search.service_url'));

            if (! $response->successful()) {
                Log::warning('Visual search embedding request failed', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);

                return null;
            }

            $embeddings = $response->json('embeddings');

            if (is_array($embeddings) && ! empty($embeddings)) {
                return $this->normalizeEmbeddingMap($embeddings);
            }

            $embedding = $response->json('embedding');

            if (! is_array($embedding) || empty($embedding)) {
                return null;
            }

            return [
                'full' => array_map('floatval', $embedding),
            ];
        } catch (\Throwable $exception) {
            Log::warning('Visual search embedding client error', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Normalize the embedding response payload.
     */
    protected function normalizeEmbeddingMap(array $embeddings): ?array
    {
        $normalized = collect($embeddings)
            ->map(function ($embedding) {
                if (! is_array($embedding) || empty($embedding)) {
                    return null;
                }

                return array_map('floatval', $embedding);
            })
            ->filter()
            ->all();

        return empty($normalized) ? null : $normalized;
    }
}
