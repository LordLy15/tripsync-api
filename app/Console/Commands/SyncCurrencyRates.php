<?php

namespace App\Console\Commands;

use App\Services\CurrencyService;
use Illuminate\Console\Command;

class SyncCurrencyRates extends Command
{
    protected $signature = 'currency:sync';

    protected $description = 'Sync currency rates from Frankfurter API';

    public function handle(): int
    {
        $this->info('Syncing currency rates from Frankfurter API...');

        $success = CurrencyService::syncRates();

        if ($success) {
            $this->info('Currency rates synced successfully!');
            return Command::SUCCESS;
        }

        $this->error('Failed to sync currency rates. Check logs for details.');
        return Command::FAILURE;
    }
}
