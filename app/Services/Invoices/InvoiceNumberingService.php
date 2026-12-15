<?php

namespace App\Services\Invoices;

use App\Models\InvoiceSequence;
use App\Models\PlatformGstSetting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceNumberingService
{
    /**
     * Allocate the next unique sequential invoice number atomically using row locking.
     *
     * @return array{invoice_number: string, financial_year: string, sequence_number: int, prefix: string}
     */
    public function allocateNext(?PlatformGstSetting $gstSetting = null): array
    {
        $setting = $gstSetting ?? PlatformGstSetting::query()->latest('id')->first();
        if (! $setting) {
            throw new InvalidArgumentException('Business GST & Invoice Settings must be configured before generating invoice numbers.');
        }

        $prefix = strtoupper(trim((string) $setting->invoice_prefix));
        if ($prefix === '' || ! preg_match('/^[A-Z0-9\-_]{1,20}$/', $prefix)) {
            throw new InvalidArgumentException('Configured invoice prefix is missing or invalid.');
        }

        $financialYear = trim((string) $setting->financial_year);
        if (! preg_match('/^\d{4}-\d{2}$/', $financialYear)) {
            throw new InvalidArgumentException('Configured financial year is missing or invalid (expected YYYY-YY).');
        }

        $startingSequence = max(1, (int) $setting->starting_sequence);
        $padding = max(1, min(8, (int) $setting->number_padding));
        $resetPolicy = (string) ($setting->reset_policy ?: PlatformGstSetting::RESET_FINANCIAL_YEAR);

        $sequenceKey = $resetPolicy === PlatformGstSetting::RESET_NEVER
            ? 'global'
            : "fy:{$financialYear}";

        return DB::transaction(function () use ($sequenceKey, $prefix, $financialYear, $startingSequence, $padding): array {
            $sequence = InvoiceSequence::query()
                ->where('sequence_key', $sequenceKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                try {
                    InvoiceSequence::create([
                        'sequence_key' => $sequenceKey,
                        'prefix' => $prefix,
                        'financial_year' => $financialYear,
                        'last_sequence' => 0,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Another concurrent transaction inserted the counter row first.
                }

                $sequence = InvoiceSequence::query()
                    ->where('sequence_key', $sequenceKey)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nextSequence = max($startingSequence, ((int) $sequence->last_sequence) + 1);

            $sequence->update([
                'prefix' => $prefix,
                'financial_year' => $financialYear,
                'last_sequence' => $nextSequence,
            ]);

            $padded = str_pad((string) $nextSequence, $padding, '0', STR_PAD_LEFT);
            $invoiceNumber = "{$prefix}/{$financialYear}/{$padded}";

            return [
                'invoice_number' => $invoiceNumber,
                'financial_year' => $financialYear,
                'sequence_number' => $nextSequence,
                'prefix' => $prefix,
            ];
        });
    }
}
