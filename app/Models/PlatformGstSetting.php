<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformGstSetting extends Model
{
    use HasFactory;

    public const RESET_FINANCIAL_YEAR = 'financial_year';
    public const RESET_NEVER = 'never';

    /** @var array<string, string> */
    public const RESET_POLICIES = [
        self::RESET_FINANCIAL_YEAR => 'Reset every Financial Year',
        self::RESET_NEVER => 'Continuous (Never reset)',
    ];

    public const TAX_AUTO_POS = 'auto_pos';
    public const TAX_INTRA_ONLY = 'intra_state_only';
    public const TAX_INTER_ONLY = 'inter_state_only';
    public const TAX_EXEMPT = 'exempt_or_unregistered';

    /** @var array<string, string> */
    public const TAX_TREATMENTS = [
        self::TAX_AUTO_POS => 'Evaluate Place of Supply (CGST+SGST vs IGST)',
        self::TAX_INTRA_ONLY => 'Intra-State Supply Only (CGST + SGST)',
        self::TAX_INTER_ONLY => 'Inter-State Supply Only (IGST)',
        self::TAX_EXEMPT => 'Tax Not Applicable / Exempt / Unregistered',
    ];

    /** @var array<string, string> */
    public const INDIAN_STATES = [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu',
        '27' => 'Maharashtra',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh',
        '38' => 'Ladakh',
        '97' => 'Other Territory',
    ];

    protected $fillable = [
        'legal_business_name',
        'trade_name',
        'gstin',
        'registered_address',
        'state',
        'state_code',
        'pin_code',
        'business_email',
        'business_phone',
        'country',
        'invoice_prefix',
        'financial_year',
        'starting_sequence',
        'number_padding',
        'reset_policy',
        'currency',
        'default_payment_terms',
        'signatory_name',
        'signatory_designation',
        'invoice_footer_notes',
        'sac_code',
        'gst_rate',
        'cgst_rate',
        'sgst_rate',
        'igst_rate',
        'tax_treatment',
        'tax_applicable',
        'tax_effective_from',
        'tax_notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'starting_sequence' => 'integer',
            'number_padding' => 'integer',
            'gst_rate' => 'decimal:2',
            'cgst_rate' => 'decimal:2',
            'sgst_rate' => 'decimal:2',
            'igst_rate' => 'decimal:2',
            'tax_applicable' => 'boolean',
            'tax_effective_from' => 'date',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): self
    {
        return self::query()->latest('id')->first() ?? new self([
            'country' => 'India',
            'invoice_prefix' => 'GSM',
            'financial_year' => self::suggestedFinancialYear(),
            'starting_sequence' => 1,
            'number_padding' => 4,
            'reset_policy' => self::RESET_FINANCIAL_YEAR,
            'currency' => 'INR',
            'tax_treatment' => self::TAX_AUTO_POS,
            'tax_applicable' => false,
        ]);
    }

    public static function suggestedFinancialYear(): string
    {
        $now = now();
        $startYear = $now->month >= 4 ? $now->year : $now->year - 1;
        $endShort = substr((string) ($startYear + 1), -2);

        return "{$startYear}-{$endShort}";
    }

    public function sampleInvoiceNumber(): string
    {
        $prefix = strtoupper((string) ($this->invoice_prefix ?: 'GSM'));
        $fy = (string) ($this->financial_year ?: self::suggestedFinancialYear());
        $padding = max(1, min(8, (int) ($this->number_padding ?: 4)));
        $seq = str_pad((string) ($this->starting_sequence ?: 1), $padding, '0', STR_PAD_LEFT);

        return "{$prefix}/{$fy}/{$seq}";
    }
}
