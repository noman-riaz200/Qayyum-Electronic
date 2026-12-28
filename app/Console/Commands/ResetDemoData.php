<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ResetDemoData extends Command
{
    protected $signature = 'shop:reset-demo {--force : Skip the confirmation prompt}';

    protected $description = 'Delete all shop data and reload the sample customers, sales, and settings';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This deletes the current shop data and reloads the demo records. Continue?')) {
            $this->warn('Reset cancelled.');

            return self::SUCCESS;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->info('Demo data has been reset.');

        return self::SUCCESS;
    }
}
