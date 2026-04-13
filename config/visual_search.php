<?php

return [
    'enabled' => env('VISUAL_SEARCH_ENABLED', true),

    'service_url' => env('VISUAL_SEARCH_SERVICE_URL', 'http://visual-search:8000/embed'),

    'timeout' => (int) env('VISUAL_SEARCH_TIMEOUT', 10),

    'result_limit' => (int) env('VISUAL_SEARCH_RESULT_LIMIT', 12),

    'similarity_threshold' => (float) env('VISUAL_SEARCH_SIMILARITY_THRESHOLD', 0.25),

    'embedding_dimensions' => (int) env('VISUAL_SEARCH_EMBEDDING_DIMENSIONS', 512),

    'search_candidate_limit' => (int) env('VISUAL_SEARCH_SEARCH_CANDIDATE_LIMIT', 60),

    'hair_weight' => (float) env('VISUAL_SEARCH_HAIR_WEIGHT', 0.65),

    'full_weight' => (float) env('VISUAL_SEARCH_FULL_WEIGHT', 0.25),

    'primary_image_boost' => (float) env('VISUAL_SEARCH_PRIMARY_IMAGE_BOOST', 0.10),

    'cache_ttl' => (int) env('VISUAL_SEARCH_CACHE_TTL', 1800),

    'cache_prefix' => env('VISUAL_SEARCH_CACHE_PREFIX', 'visual_search.results.'),

    'index_prefix' => env('VISUAL_SEARCH_INDEX_PREFIX', 'visual_products_v2'),
];
