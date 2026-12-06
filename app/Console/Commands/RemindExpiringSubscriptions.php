<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;

class RemindExpiringSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:remind-expiring {--days=14 : Warn about subscriptions ending within this many days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire overdue subscriptions and list the ones ending soon, so the admin team can chase renewals';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');

        // Active subscriptions past their end date are overdue: flip
        // them to "expired" first, so the reminder list below only
        // ever shows subscriptions that can still be renewed.
        $expiredCount = Subscription::active()
            ->whereDate('end_date', '<', today())
            ->update(['status' => 'expired']);

        if ($expiredCount > 0) {
            $this->info("Marked {$expiredCount} overdue subscription(s) as expired.");
        }

        $expiring = Subscription::with(['customer', 'package'])
            ->expiringSoon($days)
            ->orderBy('end_date')
            ->get();

        if ($expiring->isEmpty()) {
            $this->info("No subscriptions expiring within {$days} days.");

            return self::SUCCESS;
        }

        $this->info("{$expiring->count()} subscription(s) expiring within {$days} days:");

        $this->table(
            ['Customer', 'Package', 'Ends', 'Days left'],
            $expiring->map(fn (Subscription $subscription) => [
                $subscription->customer->name,
                $subscription->package->name,
                $subscription->end_date->format('d M Y'),
                (string) now()->startOfDay()->diffInDays($subscription->end_date, false),
            ])->all()
        );

        return self::SUCCESS;
    }
}
