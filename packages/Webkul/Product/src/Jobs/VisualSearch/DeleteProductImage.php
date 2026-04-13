<?php

namespace Webkul\Product\Jobs\VisualSearch;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Webkul\Product\Services\VisualSearch\VisualSearchService;

class DeleteProductImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(protected int $productId) {}

    public function handle(VisualSearchService $visualSearchService): void
    {
        $visualSearchService->deleteProduct($this->productId);
    }
}
