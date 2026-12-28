<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Create a dated database backup and keep the newest 30 files';

    public function handle(BackupService $backups): int
    {
        $path = $backups->make('Daily automatic backup');
        $this->info('Backup saved: '.basename($path));

        return self::SUCCESS;
    }
}
