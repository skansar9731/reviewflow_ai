<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'subscription_plan_id',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'taxable_amount',
        'sac_code',
        'gst_rate',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'line_total',
        'plan_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'plan_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $item): void {
            if ($item->invoice && $item->invoice->isImmutable()) {
                throw new LogicException('Invoice items on an issued invoice are immutable.');
            }
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
