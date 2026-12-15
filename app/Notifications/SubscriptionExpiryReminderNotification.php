<?php

namespace App\Notifications;

use App\Models\BusinessSubscription;
use App\Models\SubscriptionLog;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiryReminderNotification extends Notification
{
    public function __construct(
        public readonly BusinessSubscription $subscription,
        public readonly string $milestone,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $businessName = $this->subscription->business?->name ?? 'Your Business';
        $planName = $this->subscription->plan?->name ?? 'Subscription';
        $expiryDate = $this->subscription->expires_at?->format('M d, Y') ?? 'N/A';

        $subject = match ($this->milestone) {
            SubscriptionLog::MILESTONE_7_DAYS => "{$businessName}: Subscription expires in 7 days",
            SubscriptionLog::MILESTONE_3_DAYS => "{$businessName}: Subscription expires in 3 days",
            SubscriptionLog::MILESTONE_EXPIRY_DAY => "{$businessName}: Subscription expires today",
            SubscriptionLog::MILESTONE_EXPIRED => "{$businessName}: Subscription has expired",
            default => "{$businessName}: Subscription reminder",
        };

        $line = match ($this->milestone) {
            SubscriptionLog::MILESTONE_EXPIRED => "Your {$planName} plan for {$businessName} expired on {$expiryDate}. Please contact GSM DIGITAL SOLUTIONS AI to renew.",
            default => "Your {$planName} plan for {$businessName} is scheduled to expire on {$expiryDate}.",
        };

        return (new MailMessage())
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line($line)
            ->action('View Subscription Dashboard', url('/dashboard'))
            ->line('Thank you for using GSM DIGITAL SOLUTIONS AI.');
    }
}
