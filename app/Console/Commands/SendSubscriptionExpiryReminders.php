<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\SubscriptionReminderService;
use Illuminate\Console\Command;

class SendSubscriptionExpiryReminders extends Command
{
    protected $signature = 'subscriptions:send-reminders';

    protected $description = 'Send due subscription expiry reminders (7d, 3d, expiry day, expired) without duplicates.';

    public function handle(SubscriptionReminderService $reminderService): int
    {
        $count = $reminderService->sendDueReminders();

        $this->info("Processed {$count} subscription reminder(s).");

        return self::SUCCESS;
    }
}
