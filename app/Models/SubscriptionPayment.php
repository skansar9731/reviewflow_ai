<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    use HasFactory;

    public const METHOD_CASH = 'cash';
    public const METHOD_UPI = 'upi';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_OTHER = 'other';
    public const METHOD_RAZORPAY = 'razorpay';

    /** @var array<string, string> */
    public const MANUAL_METHODS = [
        self::METHOD_CASH => 'Cash',
        self::METHOD_UPI => 'UPI',
        self::METHOD_BANK_TRANSFER => 'Bank Transfer',
        self::METHOD_OTHER => 'Other',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    public const GATEWAY_MANUAL = 'manual';
    public const GATEWAY_RAZORPAY = 'razorpay';

    protected $fillable = [
        'business_id',
        'business_subscription_id',
        'invoice_id',
        'invoice_generation_status',
        'invoice_generation_error',
        'plan_id',
        'recorded_by',
        'amount',
        'currency',
        'payment_method',
        'payment_status',
        'payment_date',
        'reference_id',
        'gateway',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_signature',
        'gateway_payload',
        'notes',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BusinessSubscription::class, 'business_subscription_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        return self::MANUAL_METHODS[$this->payment_method]
            ?? ($this->payment_method === self::METHOD_RAZORPAY ? 'Razorpay' : ucfirst((string) $this->payment_method));
    }

    public function formattedAmount(): string
    {
        $symbol = strtoupper($this->currency) === 'INR' ? '₹' : strtoupper($this->currency) . ' ';

        return $symbol . number_format((float) $this->amount, 2);
    }
}
