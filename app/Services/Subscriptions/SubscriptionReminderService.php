<?php

namespace App\Services\Subscriptions;

use App\Models\BusinessSubscription;
use App\Models\SubscriptionLog;
use App\Notifications\SubscriptionExpiryReminderNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

class SubscriptionReminderService
{
    /**
     * Evaluate active/expired subscriptions and send milestone reminders without duplicates.
     */
    public function sendDueReminders(?CarbonInterface $asOf = null): int
    {
        $today = ($asOf ? CarbonImmutable::instance($asOf) : CarbonImmutable::today())->startOfDay();
        $sent = 0;

        $subscriptions = BusinessSubscription::query()
            ->with(['business.owner', 'plan'])
            ->whereIn('subscription_status', [
                BusinessSubscription::STATUS_ACTIVE,
                BusinessSubscription::STATUS_EXPIRED,
            ])
            ->get();

        foreach ($subscriptions as $subscription) {
            if (! $subscription->expires_at) {
                continue;
            }

            $expiry = CarbonImmutable::instance($subscription->expires_at)->startOfDay();
            $daysDiff = (int) $today->diffInDays($expiry, false);

            $milestone = match (true) {
                $daysDiff === 7 => SubscriptionLog::MILESTONE_7_DAYS,
                $daysDiff === 3 => SubscriptionLog::MILESTONE_3_DAYS,
                $daysDiff === 0 => SubscriptionLog::MILESTONE_EXPIRY_DAY,
                $daysDiff < 0 => SubscriptionLog::MILESTONE_EXPIRED,
                default => null,
            };

            if ($milestone === null) {
                continue;
            }

            if ($milestone === SubscriptionLog::MILESTONE_EXPIRED
                && $subscription->subscription_status === BusinessSubscription::STATUS_ACTIVE) {
                $subscription->update(['subscription_status' => BusinessSubscription::STATUS_EXPIRED]);
            }

            $alreadySent = SubscriptionLog::query()
                ->where('business_subscription_id', $subscription->getKey())
                ->where('action', SubscriptionLog::ACTION_REMINDER_SENT)
                ->where('milestone', $milestone)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $owner = $subscription->business?->owner;
            if ($owner && $owner->email) {
                try {
                    $owner->notify(new SubscriptionExpiryReminderNotification($subscription, $milestone));
                } catch (\Throwable $e) {
                    Log::warning('Subscription expiry reminder email failed.', [
                        'subscription_id' => $subscription->getKey(),
                        'milestone' => $milestone,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            SubscriptionLog::create([
                'business_id' => $subscription->business_id,
                'business_subscription_id' => $subscription->getKey(),
                'actor_id' => null,
                'action' => SubscriptionLog::ACTION_REMINDER_SENT,
                'milestone' => $milestone,
                'description' => sprintf('Sent %s reminder for subscription #%d.', str_replace('_', ' ', $milestone), $subscription->getKey()),
                'metadata' => ['expires_at' => $expiry->toDateString()],
                'created_at' => now(),
            ]);

            $sent++;
        }

        return $sent;
    }
}
