<?php

namespace Webkul\Product\Helpers;

class Product
{
    /**
     * Format the elastic search index name. Elasticsearch index name should be in
     * lowercase. Otherwise elasticsearch will silently fail to create the index.
     */
    public static function formatElasticSearchIndexName(string $channelCode, string $localeCode): string
    {
        return 'products_'.strtolower($channelCode).'_'.strtolower($localeCode).'_index';
    }

    /**
     * Format the visual search index name.
     */
    public static function formatVisualSearchIndexName(string $channelCode, string $localeCode): string
    {
        return config('visual_search.index_prefix', 'visual_products')
            .'_'.strtolower($channelCode)
            .'_'.strtolower($localeCode)
            .'_index';
    }

    /**
     * Return the visual search index wildcard.
     */
    public static function getVisualSearchIndexPattern(): string
    {
        return config('visual_search.index_prefix', 'visual_products').'*';
    }
}
