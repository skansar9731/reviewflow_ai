<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Invoice extends Model
{
    use HasFactory;

    public const TYPE_TAX_INVOICE = 'tax_invoice';
    public const TYPE_BILL_OF_SUPPLY = 'bill_of_supply';
    public const TYPE_PROFORMA = 'proforma';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_PAID = 'paid';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIALLY_PAID = 'partially_paid';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_REFUNDED = 'refunded';

    /** @var list<string> */
    private const IMMUTABLE_FIELDS = [
        'invoice_number',
        'financial_year',
        'sequence_number',
        'invoice_date',
        'invoice_type',
        'platform_gst_setting_id',
        'supplier_legal_name',
        'supplier_trade_name',
        'supplier_gstin',
        'supplier_address',
        'supplier_state',
        'supplier_state_code',
        'supplier_pin_code',
        'supplier_email',
        'supplier_phone',
        'supplier_country',
        'supplier_snapshot',
        'user_id',
        'business_id',
        'business_subscription_id',
        'subscription_start_date',
        'subscription_end_date',
        'customer_name',
        'customer_email',
        'customer_gstin',
        'customer_billing_address',
        'customer_state',
        'customer_state_code',
        'customer_snapshot',
        'currency',
        'taxable_amount',
        'discount_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_gst_amount',
        'grand_total',
        'sac_code',
        'gst_rate',
        'tax_treatment',
        'tax_snapshot',
    ];

    protected $fillable = [
        'invoice_number',
        'financial_year',
        'sequence_number',
        'invoice_date',
        'invoice_type',
        'platform_gst_setting_id',
        'supplier_legal_name',
        'supplier_trade_name',
        'supplier_gstin',
        'supplier_address',
        'supplier_state',
        'supplier_state_code',
        'supplier_pin_code',
        'supplier_email',
        'supplier_phone',
        'supplier_country',
        'supplier_snapshot',
        'user_id',
        'business_id',
        'business_subscription_id',
        'subscription_start_date',
        'subscription_end_date',
        'subscription_payment_id',
        'customer_name',
        'customer_email',
        'customer_gstin',
        'customer_billing_address',
        'customer_state',
        'customer_state_code',
        'customer_snapshot',
        'currency',
        'taxable_amount',
        'discount_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_gst_amount',
        'grand_total',
        'amount_paid',
        'balance_due',
        'sac_code',
        'gst_rate',
        'tax_treatment',
        'tax_snapshot',
        'payment_status',
        'invoice_status',
        'payment_reference',
        'notes',
        'issued_at',
        'paid_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'invoice_date' => 'date',
            'subscription_start_date' => 'date',
            'subscription_end_date' => 'date',
            'supplier_snapshot' => 'array',
            'customer_snapshot' => 'array',
            'taxable_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'total_gst_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'tax_snapshot' => 'array',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $invoice): void {
            $originalStatus = (string) $invoice->getOriginal('invoice_status');
            if ($originalStatus === self::STATUS_DRAFT) {
                return;
            }

            foreach (self::IMMUTABLE_FIELDS as $field) {
                if ($invoice->isDirty($field)) {
                    throw new LogicException("Issued invoice snapshot field '{$field}' is immutable and cannot be modified.");
                }
            }
        });
    }

    public function isImmutable(): bool
    {
        return $this->invoice_status !== self::STATUS_DRAFT;
    }

    public function gstSetting(): BelongsTo
    {
        return $this->belongsTo(PlatformGstSetting::class, 'platform_gst_setting_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BusinessSubscription::class, 'business_subscription_id');
    }

    public function primaryPayment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class, 'subscription_payment_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class, 'invoice_id')->latest('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
