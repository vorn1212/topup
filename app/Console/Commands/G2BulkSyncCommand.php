<?php

namespace App\Console\Commands;

use App\Exceptions\ProviderException;
use App\Services\TopUp\CatalogSyncService;
use Illuminate\Console\Command;
use RuntimeException;

class G2BulkSyncCommand extends Command
{
    protected $signature = 'g2bulk:sync';

    protected $description = 'Sync G2Bulk games, packages and live supplier costs.';

    public function handle(CatalogSyncService $sync): int
    {
        try {
            $summary = $sync->sync('g2bulk');
        } catch (ProviderException|RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf('Synced %d games and %d packages (%d price changes).', $summary['categories'], $summary['offers'], $summary['price_changes']));
        foreach ($summary['errors'] as $error) $this->warn($error);

        return self::SUCCESS;
    }
}
