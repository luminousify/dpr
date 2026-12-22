<?php

namespace App\Console\Commands;

use App\Services\Sync\SyncQueueService;
use Illuminate\Console\Command;

class DrainSyncQueueCommand extends Command
{
    protected $signature = 'dpr:sync-drain {--limit=50 : Maximum pending rows to claim per run}';

    protected $description = 'Drain pending PWA DPR records from t_sync_queue into production tables';

    public function handle(SyncQueueService $service): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $result = $service->drainBatch($limit);

        $this->line((string) json_encode($result));

        return self::SUCCESS;
    }
}
