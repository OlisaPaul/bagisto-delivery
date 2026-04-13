<?php

namespace Webkul\Product\Services\VisualSearch;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Product\Repositories\VisualSearchRepository;

class VisualSearchService
{
    /**
     * Cached product attributes by code.
     */
    protected array $attributes = [];

    public function __construct(
        protected EmbeddingClient $embeddingClient,
        protected VisualSearchRepository $visualSearchRepository,
        protected ProductRepository $productRepository,
        protected AttributeRepository $attributeRepository,
    ) {}

    /**
     * Create a visual search session for an uploaded image.
     */
    public function createSearchSession(string $path): array
    {
        $visualSearchId = (string) Str::uuid();
        $imageUrl = Storage::url($path);
        $embeddings = $this->embeddingClient->embedStoragePath($path);

        $results = collect();
        $topScore = 0;

        if ($embeddings) {
            $results = $this->aggregateImageMatches(
                $this->visualSearchRepository->search(
                    core()->getCurrentChannelCode(),
                    app()->getLocale(),
                    $embeddings,
                    config('visual_search.result_limit', 12)
                ),
                config('visual_search.result_limit', 12)
            );

            $topScore = (float) ($results->first()['score'] ?? 0);
        }

        $payload = [
            'visual_search_id' => $visualSearchId,
            'image_url'        => $imageUrl,
            'image_path'       => $path,
            'query_embeddings' => $embeddings ?? [],
            'product_ids'      => $results->pluck('product_id')->values()->all(),
            'scores'           => $results->mapWithKeys(fn ($result) => [$result['product_id'] => $result['score']])->all(),
            'matched_image_paths' => $results->mapWithKeys(fn ($result) => [$result['product_id'] => $result['image_path']])->all(),
            'matched_image_ids'   => $results->mapWithKeys(fn ($result) => [$result['product_id'] => $result['image_id']])->all(),
            'matched_image_urls'  => $results->mapWithKeys(fn ($result) => [$result['product_id'] => $result['image_url']])->all(),
            'top_score'        => $topScore,
            'fallback_terms'   => [],
        ];

        Cache::put(
            $this->getCacheKey($visualSearchId),
            $payload,
            now()->addSeconds(config('visual_search.cache_ttl', 1800))
        );

        $this->storeSessionFile($visualSearchId, $payload);

        return $payload;
    }

    /**
     * Resolve products for a visual search session.
     */
    public function getVisualMatchProducts(?string $visualSearchId): Collection
    {
        $payload = $this->getSession($visualSearchId);

        if (
            empty($payload)
            || empty($payload['product_ids'])
            || (float) ($payload['top_score'] ?? 0) < (float) config('visual_search.similarity_threshold', 0.25)
        ) {
            return collect();
        }

        $productIds = $payload['product_ids'];
        $ids = implode(',', $productIds);
        $scores = $payload['scores'] ?? [];
        $matchedImagePaths = $payload['matched_image_paths'] ?? [];
        $matchedImageIds = $payload['matched_image_ids'] ?? [];
        $matchedImageUrls = $payload['matched_image_urls'] ?? [];

        $products = $this->productRepository
            ->with([
                'attribute_family',
                'images',
                'videos',
                'attribute_values',
                'price_indices',
                'inventory_indices',
                'reviews',
                'variants',
                'variants.attribute_family',
                'variants.attribute_values',
                'variants.price_indices',
                'variants.inventory_indices',
            ])
            ->scopeQuery(fn ($query) => $query
                ->whereIn('products.id', $productIds)
                ->orderByRaw("FIELD(id, $ids)")
            )
            ->get();

        return $products->filter(function ($product) {
            try {
                return (bool) $product->status
                    && (bool) $product->visible_individually
                    && (bool) $product->getTypeInstance()->isSaleable();
            } catch (\Throwable $exception) {
                return false;
            }
        })->map(function ($product) use ($scores, $matchedImagePaths, $matchedImageIds, $matchedImageUrls) {
            $product->setAttribute('visual_match', [
                'score'      => (float) ($scores[$product->id] ?? 0),
                'image_path' => $matchedImagePaths[$product->id] ?? null,
                'image_id'   => $matchedImageIds[$product->id] ?? null,
                'image_url'  => $matchedImageUrls[$product->id] ?? null,
            ]);

            return $product;
        })->values();
    }

    /**
     * Get the cached session payload.
     */
    public function getSession(?string $visualSearchId): ?array
    {
        if (empty($visualSearchId)) {
            return null;
        }

        return Cache::get($this->getCacheKey($visualSearchId))
            ?? $this->readSessionFile($visualSearchId);
    }

    /**
     * Sync a product into the visual search index across its channels and locales.
     */
    public function syncProduct(int $productId): void
    {
        $product = $this->productRepository
            ->with([
                'images',
                'channels',
                'channels.locales',
                'attribute_values',
            ])
            ->find($productId);

        if (! $product) {
            $this->visualSearchRepository->deleteProduct($productId);

            return;
        }

        if (! $product->images->count()) {
            $this->visualSearchRepository->deleteProduct($productId);

            return;
        }

        $this->visualSearchRepository->deleteProduct($productId);

        $images = $product->images
            ->sortBy(fn ($image) => [$image->position, $image->id])
            ->values();

        $primaryImageId = optional($images->first())->id;

        foreach ($product->channels as $channel) {
            foreach ($channel->locales as $locale) {
                $metadata = [
                    'status'               => $this->resolveBooleanAttribute($product, 'status', $channel->code, $locale->code, false),
                    'visible_individually' => $this->resolveBooleanAttribute($product, 'visible_individually', $channel->code, $locale->code, false),
                    'is_saleable'          => $this->resolveIsSaleable($product),
                ];

                if (! $this->isEligible($metadata)) {
                    continue;
                }

                foreach ($images as $image) {
                    if (! Storage::exists($image->path)) {
                        continue;
                    }

                    $embeddings = $this->embeddingClient->embedStoragePath($image->path);

                    if (! $embeddings) {
                        Log::warning('Visual search embedding missing for product image sync', [
                            'product_id' => $productId,
                            'image_id'   => $image->id,
                            'image_path' => $image->path,
                        ]);

                        continue;
                    }

                    $this->visualSearchRepository->upsert(
                        $channel->code,
                        $locale->code,
                        $product->id,
                        $image->id,
                        $image->path,
                        Storage::url($image->path),
                        $embeddings,
                        array_merge($metadata, [
                            'position'   => (int) ($image->position ?? 0),
                            'is_primary' => $image->id === $primaryImageId,
                        ])
                    );
                }
            }
        }
    }

    /**
     * Delete a product from the visual search index.
     */
    public function deleteProduct(int $productId): void
    {
        $this->visualSearchRepository->deleteProduct($productId);
    }

    /**
     * Build a cache key for the visual search session.
     */
    protected function getCacheKey(string $visualSearchId): string
    {
        return config('visual_search.cache_prefix', 'visual_search.results.').$visualSearchId;
    }

    /**
     * Persist the session payload on the local disk so HTTP rendering does not depend on the shared cache store.
     */
    protected function storeSessionFile(string $visualSearchId, array $payload): void
    {
        try {
            Storage::disk('local')->put(
                $this->getSessionFilePath($visualSearchId),
                json_encode($payload, JSON_THROW_ON_ERROR)
            );
        } catch (\Throwable $exception) {
            Log::warning('Unable to persist visual search session file', [
                'visual_search_id' => $visualSearchId,
                'message'          => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Read the persisted session payload from the local disk.
     */
    protected function readSessionFile(string $visualSearchId): ?array
    {
        try {
            if (! Storage::disk('local')->exists($this->getSessionFilePath($visualSearchId))) {
                return null;
            }

            $payload = json_decode(
                Storage::disk('local')->get($this->getSessionFilePath($visualSearchId)),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $exception) {
            Log::warning('Unable to read visual search session file', [
                'visual_search_id' => $visualSearchId,
                'message'          => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolve the local-disk path used for visual search sessions.
     */
    protected function getSessionFilePath(string $visualSearchId): string
    {
        return 'visual-search-sessions/'.$visualSearchId.'.json';
    }

    /**
     * Determine if product metadata is eligible for the visual index.
     */
    protected function isEligible(array $metadata): bool
    {
        return (bool) ($metadata['status'] ?? false)
            && (bool) ($metadata['visible_individually'] ?? false)
            && (bool) ($metadata['is_saleable'] ?? false);
    }

    /**
     * Resolve a boolean product attribute for a given channel and locale.
     */
    protected function resolveBooleanAttribute(
        mixed $product,
        string $attributeCode,
        string $channelCode,
        string $localeCode,
        bool $default = false
    ): bool {
        $attribute = $this->getAttribute($attributeCode);

        if (! $attribute) {
            return $default;
        }

        $attributeValues = $product->attribute_values
            ->where('attribute_id', $attribute->id);

        if ($attribute->value_per_channel && $attribute->value_per_locale) {
            $value = $attributeValues
                ->where('channel', $channelCode)
                ->where('locale', $localeCode)
                ->first()?->{$attribute->column_name};

            if ($value === null) {
                $value = $attributeValues
                    ->where('channel', core()->getDefaultChannelCode())
                    ->where('locale', core()->getDefaultLocaleCodeFromDefaultChannel())
                    ->first()?->{$attribute->column_name};
            }
        } elseif ($attribute->value_per_channel) {
            $value = $attributeValues
                ->where('channel', $channelCode)
                ->first()?->{$attribute->column_name};
        } elseif ($attribute->value_per_locale) {
            $value = $attributeValues
                ->where('locale', $localeCode)
                ->first()?->{$attribute->column_name};

            if ($value === null) {
                $value = $attributeValues
                    ->where('locale', core()->getDefaultLocaleCodeFromDefaultChannel())
                    ->first()?->{$attribute->column_name};
            }
        } else {
            $value = $attributeValues->first()?->{$attribute->column_name};
        }

        if ($value === null) {
            return $default;
        }

        return (bool) $value;
    }

    /**
     * Resolve whether the product is saleable.
     */
    protected function resolveIsSaleable(mixed $product): bool
    {
        try {
            return (bool) $product->getTypeInstance()->isSaleable();
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * Get and cache a product attribute by code.
     */
    protected function getAttribute(string $code): mixed
    {
        if (array_key_exists($code, $this->attributes)) {
            return $this->attributes[$code];
        }

        return $this->attributes[$code] = $this->attributeRepository->findOneByField('code', $code);
    }

    /**
     * Convert image-level matches into one best match per product.
     */
    protected function aggregateImageMatches(array $results, int $limit): Collection
    {
        return collect($results)
            ->sortByDesc('score')
            ->groupBy('product_id')
            ->map(function (Collection $matches) {
                return $matches
                    ->sortBy([
                        ['score', 'desc'],
                        ['is_primary', 'desc'],
                        ['position', 'asc'],
                    ])
                    ->first();
            })
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }
}
