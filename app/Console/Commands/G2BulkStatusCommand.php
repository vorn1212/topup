<?php

namespace App\Console\Commands;

use App\Exceptions\ProviderException;
use App\Services\TopUp\G2BulkService;
use Illuminate\Console\Command;

class G2BulkStatusCommand extends Command
{
    protected $signature = 'g2bulk:status';

    protected $description = 'Check the G2Bulk API key and reseller wallet balance.';

    public function handle(G2BulkService $api): int
    {
        if (! $api->isConfigured()) {
            $this->error('G2BULK_API_KEY is not set in .env.');
            return self::FAILURE;
        }

        try {
            $profile = $api->getProfile();
            $balance = $api->getBalance();
        } catch (ProviderException $e) {
            $this->error($e->getMessage().($e->httpStatus ? " (HTTP {$e->httpStatus})" : ''));
            return self::FAILURE;
        }

        $this->info('G2Bulk connection succeeded.');
        $this->line('Account: '.$profile['login']);
        $this->line('Balance: '.$balance['balance'].' '.$balance['currency']);
        return self::SUCCESS;
    }
}
