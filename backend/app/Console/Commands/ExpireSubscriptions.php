<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Bookkeeping: marks subscriptions whose period has ended as expired. Access already
 * follows the dates (an ended subscription counts as Free), so this only keeps the status column honest.
 */
class ExpireSubscriptions extends Command
{
    protected $signature = 'solidfit:expire-subscriptions';

    protected $description = 'Mark subscriptions past their end date as expired';

    public function handle(): int
    {
        $count = Subscription::where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '<=', now())
            ->update(['status' => Subscription::STATUS_EXPIRED]);

        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
