<?php

namespace Webkul\Product\Repositories;

use Elastic\Elasticsearch\Exception\ClientResponseException;
use Webkul\Core\Facades\ElasticSearch;
use Webkul\Product\Helpers\Product;

class VisualSearchRepository
{
    /**
     * Get the per-channel visual search index name.
     */
    public function getIndexName(string $channelCode, string $localeCode): string
    {
        return Product::formatVisualSearchIndexName($channelCode, $localeCode);
    }

    /**
     * Create the visual search index if missing.
     */
    public function ensureIndex(string $channelCode, string $localeCode): void
    {
        $indexName = $this->getIndexName($channelCode, $localeCode);

        if ($this->indexExists($indexName)) {
            return;
        }

        ElasticSearch::indices()->create([
            'index' => $indexName,
            'body'  => [
                'mappings' => [
                    'properties' => [
                        'product_id'           => ['type' => 'keyword'],
                        'image_id'             => ['type' => 'keyword'],
                        'channel_code'         => ['type' => 'keyword'],
                        'locale_code'          => ['type' => 'keyword'],
                        'image_path'           => ['type' => 'keyword'],
                        'image_url'            => ['type' => 'keyword'],
                        'position'             => ['type' => 'integer'],
                        'is_primary'           => ['type' => 'boolean'],
                        'status'               => ['type' => 'boolean'],
                        'visible_individually' => ['type' => 'boolean'],
                        'is_saleable'          => ['type' => 'boolean'],
                        'embedding_full'       => [
                            'type' => 'dense_vector',
                            'dims' => config('visual_search.embedding_dimensions', 512),
                        ],
                        'embedding_hair_center' => [
                            'type' => 'dense_vector',
                            'dims' => config('visual_search.embedding_dimensions', 512),
                        ],
                        'embedding_hair_left'  => [
                            'type' => 'dense_vector',
                            'dims' => config('visual_search.embedding_dimensions', 512),
                        ],
                        'embedding_hair_right' => [
                            'type' => 'dense_vector',
                            'dims' => config('visual_search.embedding_dimensions', 512),
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Delete all visual search indices.
     */
    public function deleteAllIndices(): void
    {
        try {
            ElasticSearch::indices()->delete([
                'index'              => Product::getVisualSearchIndexPattern(),
                'ignore_unavailable' => true,
            ]);
        } catch (ClientResponseException $exception) {
        }
    }

    /**
     * Upsert a product image embedding document.
     */
    public function upsert(
        string $channelCode,
        string $localeCode,
        int $productId,
        int $imageId,
        string $imagePath,
        string $imageUrl,
        array $embeddings,
        array $metadata = []
    ): void {
        $this->ensureIndex($channelCode, $localeCode);

        ElasticSearch::index([
            'index' => $this->getIndexName($channelCode, $localeCode),
            'id'    => $this->getDocumentId($productId, $imageId),
            'body'  => array_merge([
                'product_id'           => (string) $productId,
                'image_id'             => (string) $imageId,
                'channel_code'         => $channelCode,
                'locale_code'          => $localeCode,
                'image_path'           => $imagePath,
                'image_url'            => $imageUrl,
                'position'             => (int) ($metadata['position'] ?? 0),
                'is_primary'           => (bool) ($metadata['is_primary'] ?? false),
                'status'               => (bool) ($metadata['status'] ?? false),
                'visible_individually' => (bool) ($metadata['visible_individually'] ?? false),
                'is_saleable'          => (bool) ($metadata['is_saleable'] ?? false),
                'embedding_full'       => $embeddings['full'] ?? [],
                'embedding_hair_center' => $embeddings['hair_center'] ?? ($embeddings['full'] ?? []),
                'embedding_hair_left'  => $embeddings['hair_left'] ?? ($embeddings['hair_center'] ?? ($embeddings['full'] ?? [])),
                'embedding_hair_right' => $embeddings['hair_right'] ?? ($embeddings['hair_center'] ?? ($embeddings['full'] ?? [])),
            ], $metadata),
        ]);
    }

    /**
     * Delete a product across all visual search indices.
     */
    public function deleteProduct(int $productId): void
    {
        try {
            ElasticSearch::deleteByQuery([
                'index' => Product::getVisualSearchIndexPattern(),
                'body'  => [
                    'query' => [
                        'term' => [
                            'product_id' => (string) $productId,
                        ],
                    ],
                ],
            ]);
        } catch (ClientResponseException $exception) {
        }
    }

    /**
     * Search for visually similar products.
     */
    public function search(
        string $channelCode,
        string $localeCode,
        array $embeddings,
        int $limit = 12
    ): array {
        $indexName = $this->getIndexName($channelCode, $localeCode);

        if (! $this->indexExists($indexName)) {
            return [];
        }

        $candidateLimit = max(
            $limit,
            config('visual_search.search_candidate_limit', $limit * 5)
        );

        $hairWeight = (float) config('visual_search.hair_weight', 0.65);
        $fullWeight = (float) config('visual_search.full_weight', 0.25);
        $primaryBoost = (float) config('visual_search.primary_image_boost', 0.10);

        $results = ElasticSearch::search([
            'index' => $indexName,
            'body'  => [
                'size'    => $candidateLimit,
                '_source' => [
                    'product_id',
                    'image_id',
                    'image_path',
                    'image_url',
                    'position',
                    'is_primary',
                    'status',
                    'visible_individually',
                    'is_saleable',
                ],
                'query' => [
                    'script_score' => [
                        'query' => [
                            'bool' => [
                                'filter' => [
                                    ['term' => ['status' => true]],
                                    ['term' => ['visible_individually' => true]],
                                    ['term' => ['is_saleable' => true]],
                                ],
                            ],
                        ],
                        'script' => [
                            'source' => <<<PAINLESS
double fullScore = cosineSimilarity(params.embedding_full, 'embedding_full');
double hairCenterScore = cosineSimilarity(params.embedding_hair_center, 'embedding_hair_center');
double hairLeftScore = cosineSimilarity(params.embedding_hair_left, 'embedding_hair_left');
double hairRightScore = cosineSimilarity(params.embedding_hair_right, 'embedding_hair_right');
double hairScore = Math.max(hairCenterScore, Math.max(hairLeftScore, hairRightScore));
double primaryBoost = doc['is_primary'].size() != 0 && doc['is_primary'].value ? params.primary_boost : 0.0;
return ((params.hair_weight * hairScore) + (params.full_weight * fullScore) + primaryBoost) + 1.0;
PAINLESS,
                            'params' => [
                                'embedding_full' => $embeddings['full'] ?? [],
                                'embedding_hair_center' => $embeddings['hair_center'] ?? ($embeddings['full'] ?? []),
                                'embedding_hair_left' => $embeddings['hair_left'] ?? ($embeddings['hair_center'] ?? ($embeddings['full'] ?? [])),
                                'embedding_hair_right' => $embeddings['hair_right'] ?? ($embeddings['hair_center'] ?? ($embeddings['full'] ?? [])),
                                'hair_weight' => $hairWeight,
                                'full_weight' => $fullWeight,
                                'primary_boost' => $primaryBoost,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        return collect($results['hits']['hits'] ?? [])
            ->map(function ($hit) {
                return [
                    'product_id' => (int) ($hit['_source']['product_id'] ?? 0),
                    'image_id'   => (int) ($hit['_source']['image_id'] ?? 0),
                    'score'      => round(($hit['_score'] ?? 0) - 1.0, 6),
                    'image_path' => $hit['_source']['image_path'] ?? null,
                    'image_url'  => $hit['_source']['image_url'] ?? null,
                    'is_primary' => (bool) ($hit['_source']['is_primary'] ?? false),
                    'position'   => (int) ($hit['_source']['position'] ?? 0),
                ];
            })
            ->filter(fn ($hit) => ! empty($hit['product_id']))
            ->values()
            ->all();
    }

    /**
     * Determine whether an index exists.
     */
    protected function indexExists(string $indexName): bool
    {
        try {
            return ElasticSearch::indices()->exists([
                'index' => $indexName,
            ])->asBool();
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * Build the per-image visual search document id.
     */
    protected function getDocumentId(int $productId, int $imageId): string
    {
        return $productId.'_'.$imageId;
    }
}
