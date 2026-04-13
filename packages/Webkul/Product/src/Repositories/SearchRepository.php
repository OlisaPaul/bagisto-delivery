<?php

namespace Webkul\Product\Repositories;

use Illuminate\Container\Container;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Traits\Sanitizer;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Marketing\Repositories\SearchSynonymRepository;
use Webkul\Product\Services\VisualSearch\VisualSearchService;

class SearchRepository extends ProductRepository
{
    use Sanitizer;

    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected VisualSearchService $visualSearchService,
        CustomerRepository $customerRepository,
        AttributeRepository $attributeRepository,
        ProductAttributeValueRepository $productAttributeValueRepository,
        ElasticSearchRepository $elasticSearchRepository,
        SearchSynonymRepository $searchSynonymRepository,
        Container $container
    ) {
        parent::__construct(
            $customerRepository,
            $attributeRepository,
            $productAttributeValueRepository,
            $elasticSearchRepository,
            $searchSynonymRepository,
            $container
        );
    }

    /**
     * Upload provided image
     *
     * @param  array  $data
     * @return array
     */
    public function uploadSearchImage($data)
    {
        $path = request()->file('image')->store('product-search');

        $this->sanitizeSVG($path, $data['image']->getMimeType());

        return $this->visualSearchService->createSearchSession($path);
    }
}
