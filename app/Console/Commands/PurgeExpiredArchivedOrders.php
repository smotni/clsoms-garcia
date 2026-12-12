<?php

namespace App\Console\Commands;

use App\Models\LaundryOrder;
use Illuminate\Console\Command;

class PurgeExpiredArchivedOrders extends Command
{
    protected $signature = 'orders:purge-expired-archives';

    protected $description = 'Permanently delete laundry orders archived for more than one month';

    public function handle(): int
    {
        $deletedCount = LaundryOrder::onlyTrashed()
            ->where('deleted_at', '<=', now()->subMonthNoOverflow())
            ->forceDelete();

        $this->info("Permanently deleted {$deletedCount} expired archived order(s).");

        return self::SUCCESS;
    }
}
