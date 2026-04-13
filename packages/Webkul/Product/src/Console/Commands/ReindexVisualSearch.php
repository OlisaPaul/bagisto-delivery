<?php

namespace Webkul\Product\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Product\Jobs\VisualSearch\SyncProductImage;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Product\Repositories\VisualSearchRepository;
use Webkul\Product\Services\VisualSearch\VisualSearchService;

class ReindexVisualSearch extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'visual-search:reindex {--fresh : Delete all visual indices before rebuilding} {--sync : Run indexing synchronously instead of queuing jobs}';

    /**
     * The console command description.
     */
    protected $description = 'Rebuild the visual search index for eligible catalog products.';

    public function __construct(
        protected ProductRepository $productRepository,
        protected VisualSearchRepository $visualSearchRepository,
        protected VisualSearchService $visualSearchService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->visualSearchRepository->deleteAllIndices();
        }

        $this->info('Reindexing visual search catalog...');

        $this->productRepository
            ->scopeQuery(fn ($query) => $query->select('products.id')->orderBy('products.id'))
            ->chunk(100, function ($products) {
                foreach ($products as $product) {
                    if ($this->option('sync')) {
                        $this->visualSearchService->syncProduct($product->id);
                    } else {
                        SyncProductImage::dispatch($product->id);
                    }
                }
            });

        $this->info('Visual search reindex scheduled successfully.');

        return self::SUCCESS;
    }
}
