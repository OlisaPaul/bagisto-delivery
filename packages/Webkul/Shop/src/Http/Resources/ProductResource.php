<?php

namespace Webkul\Shop\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Webkul\Product\Helpers\Review;

class ProductResource extends JsonResource
{
    /**
     * Create a new resource instance.
     *
     * @param  mixed  $resource
     * @return void
     */
    public function __construct($resource)
    {
        $this->reviewHelper = app(Review::class);

        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $productTypeInstance = $this->getTypeInstance();
        $baseImage = product_image()->getProductBaseImage($this);
        $galleryImages = product_image()->getGalleryImages($this);
        $visualMatch = $this->visual_match ?? null;
        $matchedBaseImage = $this->resolveMatchedBaseImage($visualMatch, $galleryImages, $baseImage);

        return [
            'id'          => $this->id,
            'sku'         => $this->sku,
            'name'        => $this->name,
            'description' => $this->description,
            'url_key'     => $this->url_key,
            'base_image'  => $matchedBaseImage,
            'images'      => $galleryImages,
            'is_new'      => (bool) $this->new,
            'is_featured' => (bool) $this->featured,
            'on_sale'     => (bool) $productTypeInstance->haveDiscount(),
            'is_saleable' => (bool) $productTypeInstance->isSaleable(),
            'is_wishlist' => (bool) auth()->guard()->user()?->wishlist_items
                ->where('channel_id', core()->getCurrentChannel()->id)
                ->where('product_id', $this->id)->count(),
            'min_price'   => core()->formatPrice($productTypeInstance->getMinimalPrice()),
            'prices'      => $productTypeInstance->getProductPrices(),
            'price_html'  => $productTypeInstance->getPriceHtml(),
            'ratings'     => [
                'average' => $this->reviewHelper->getAverageRating($this),
                'total'   => $this->reviewHelper->getTotalRating($this),
            ],
            'reviews'     => [
                'total'   => $this->reviewHelper->getTotalReviews($this),
            ],
            'visual_match' => $visualMatch,
        ];
    }

    /**
     * Resolve the matched image for visual search results.
     */
    protected function resolveMatchedBaseImage(mixed $visualMatch, array $galleryImages, array $defaultBaseImage): array
    {
        if (! is_array($visualMatch)) {
            return $defaultBaseImage;
        }

        $matchedPath = $visualMatch['image_path'] ?? null;

        if (empty($matchedPath)) {
            return $defaultBaseImage;
        }

        foreach ($galleryImages as $image) {
            if (($image['path'] ?? null) === $matchedPath) {
                return [
                    'small_image_url'  => $image['small_image_url'] ?? ($defaultBaseImage['small_image_url'] ?? ''),
                    'medium_image_url' => $image['medium_image_url'] ?? ($defaultBaseImage['medium_image_url'] ?? ''),
                    'large_image_url'  => $image['large_image_url'] ?? ($defaultBaseImage['large_image_url'] ?? ''),
                    'original_image_url' => $image['original_image_url'] ?? ($defaultBaseImage['original_image_url'] ?? ''),
                ];
            }
        }

        return $defaultBaseImage;
    }
}
