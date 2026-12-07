<?php

namespace App\Console\Commands;

use App\Services\CatalogImporter;
use Illuminate\Console\Command;

class ImportLegacyCatalogCommand extends Command
{
    protected $signature = 'zapitees:import-catalog {--path= : Custom path to products.json}';

    protected $description = 'Idempotently import Zapitees 89 products, variations, optimized media, size charts, CMS & 301 redirects.';

    public function handle(CatalogImporter $importer): int
    {
        $this->info('Importing Zapitees catalog into MySQL...');
        $stats = $importer->import($this->option('path'));

        $this->table(
            ['Entity', 'Imported / Synced'],
            [
                ['Published Products', $stats['products']],
                ['Size × Color Variations', $stats['variants']],
                ['Responsive Product Images', $stats['images']],
                ['Transparent Rack Cutouts', $stats['rack_cutouts']],
                ['Legacy 301 Redirects', $stats['redirects']],
            ]
        );

        return self::SUCCESS;
    }
}
