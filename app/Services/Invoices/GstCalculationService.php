<?php

namespace App\Services\Invoices;

use App\Models\PlatformGstSetting;
use InvalidArgumentException;

class GstCalculationService
{
    public const SUPPLY_INTRA_STATE = 'intra_state';
    public const SUPPLY_INTER_STATE = 'inter_state';
    public const SUPPLY_EXEMPT = 'exempt';

    /**
     * Calculate GST breakdown using saved Phase 1 PlatformGstSetting and place-of-supply state code.
     *
     * @return array{
     *   supply_type: string,
     *   sac_code: string|null,
     *   taxable_amount: string,
     *   gst_rate: string,
     *   cgst_rate: string,
     *   sgst_rate: string,
     *   igst_rate: string,
     *   cgst_amount: string,
     *   sgst_amount: string,
     *   igst_amount: string,
     *   total_gst_amount: string,
     *   grand_total: string
     * }
     */
    public function calculate(
        float|string $taxableAmount,
        PlatformGstSetting $setting,
        ?string $customerStateCode = null,
    ): array {
        $taxable = round((float) $taxableAmount, 2);
        if ($taxable < 0) {
            throw new InvalidArgumentException('Taxable amount cannot be negative.');
        }

        $treatment = (string) ($setting->tax_treatment ?: PlatformGstSetting::TAX_AUTO_POS);
        if (! $setting->tax_applicable || $treatment === PlatformGstSetting::TAX_EXEMPT) {
            return $this->zeroTaxResult($taxable, $setting->sac_code);
        }

        if ($setting->gst_rate === null || $setting->gst_rate === '') {
            throw new InvalidArgumentException('Applicable GST rate is not configured in Business GST Settings.');
        }

        $gstRate = round((float) $setting->gst_rate, 2);
        $supplierStateCode = trim((string) $setting->state_code);
        $recipientStateCode = trim((string) $customerStateCode);

        if ($treatment === PlatformGstSetting::TAX_AUTO_POS) {
            if ($supplierStateCode === '' || $recipientStateCode === '') {
                throw new InvalidArgumentException('Supplier state code and customer place-of-supply state code are required for GST calculation.');
            }
            $isIntraState = $supplierStateCode === $recipientStateCode;
        } elseif ($treatment === PlatformGstSetting::TAX_INTRA_ONLY) {
            if ($supplierStateCode === '') {
                throw new InvalidArgumentException('Supplier state code is required for intra-state GST calculation.');
            }
            $isIntraState = true;
        } else {
            if ($supplierStateCode === '') {
                throw new InvalidArgumentException('Supplier state code is required for inter-state GST calculation.');
            }
            $isIntraState = false;
        }

        if ($isIntraState) {
            $cgstRate = $setting->cgst_rate !== null ? round((float) $setting->cgst_rate, 2) : round($gstRate / 2, 2);
            $sgstRate = $setting->sgst_rate !== null ? round((float) $setting->sgst_rate, 2) : round($gstRate - $cgstRate, 2);

            $cgstAmount = round($taxable * ($cgstRate / 100), 2);
            $sgstAmount = round($taxable * ($sgstRate / 100), 2);
            $totalGst = round($cgstAmount + $sgstAmount, 2);
            $grandTotal = round($taxable + $totalGst, 2);

            return [
                'supply_type' => self::SUPPLY_INTRA_STATE,
                'sac_code' => $setting->sac_code,
                'taxable_amount' => $this->fmt($taxable),
                'gst_rate' => $this->fmt($gstRate),
                'cgst_rate' => $this->fmt($cgstRate),
                'sgst_rate' => $this->fmt($sgstRate),
                'igst_rate' => $this->fmt(0),
                'cgst_amount' => $this->fmt($cgstAmount),
                'sgst_amount' => $this->fmt($sgstAmount),
                'igst_amount' => $this->fmt(0),
                'total_gst_amount' => $this->fmt($totalGst),
                'grand_total' => $this->fmt($grandTotal),
            ];
        }

        $igstRate = $setting->igst_rate !== null ? round((float) $setting->igst_rate, 2) : $gstRate;
        $igstAmount = round($taxable * ($igstRate / 100), 2);
        $grandTotal = round($taxable + $igstAmount, 2);

        return [
            'supply_type' => self::SUPPLY_INTER_STATE,
            'sac_code' => $setting->sac_code,
            'taxable_amount' => $this->fmt($taxable),
            'gst_rate' => $this->fmt($gstRate),
            'cgst_rate' => $this->fmt(0),
            'sgst_rate' => $this->fmt(0),
            'igst_rate' => $this->fmt($igstRate),
            'cgst_amount' => $this->fmt(0),
            'sgst_amount' => $this->fmt(0),
            'igst_amount' => $this->fmt($igstAmount),
            'total_gst_amount' => $this->fmt($igstAmount),
            'grand_total' => $this->fmt($grandTotal),
        ];
    }

    /**
     * @return array{
     *   supply_type: string,
     *   sac_code: string|null,
     *   taxable_amount: string,
     *   gst_rate: string,
     *   cgst_rate: string,
     *   sgst_rate: string,
     *   igst_rate: string,
     *   cgst_amount: string,
     *   sgst_amount: string,
     *   igst_amount: string,
     *   total_gst_amount: string,
     *   grand_total: string
     * }
     */
    private function zeroTaxResult(float $taxable, ?string $sacCode): array
    {
        return [
            'supply_type' => self::SUPPLY_EXEMPT,
            'sac_code' => $sacCode,
            'taxable_amount' => $this->fmt($taxable),
            'gst_rate' => $this->fmt(0),
            'cgst_rate' => $this->fmt(0),
            'sgst_rate' => $this->fmt(0),
            'igst_rate' => $this->fmt(0),
            'cgst_amount' => $this->fmt(0),
            'sgst_amount' => $this->fmt(0),
            'igst_amount' => $this->fmt(0),
            'total_gst_amount' => $this->fmt(0),
            'grand_total' => $this->fmt($taxable),
        ];
    }

    private function fmt(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
