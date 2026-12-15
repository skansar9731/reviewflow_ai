<?php

namespace App\Services\Invoices;

class AmountInWordsService
{
    /** @var array<int, string> */
    private const ONES = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
        10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
        15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
    ];

    /** @var array<int, string> */
    private const TENS = [
        20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty',
        60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety',
    ];

    public function toIndianCurrencyWords(float|string $amount, string $currency = 'INR'): string
    {
        $rounded = round((float) $amount, 2);
        $rupees = (int) floor($rounded);
        $paise = (int) round(($rounded - $rupees) * 100);

        $prefix = strtoupper($currency) === 'INR' ? 'Rupees' : strtoupper($currency);
        $rupeeWords = $rupees === 0 ? 'Zero' : $this->convertInteger($rupees);

        if ($paise > 0) {
            $paiseWords = $this->convertInteger($paise);

            return "{$prefix} {$rupeeWords} and {$paiseWords} Paise Only";
        }

        return "{$prefix} {$rupeeWords} Only";
    }

    private function convertInteger(int $number): string
    {
        if ($number === 0) {
            return '';
        }

        $parts = [];

        if ($number >= 10000000) {
            $crores = intdiv($number, 10000000);
            $parts[] = $this->convertInteger($crores) . ' Crore';
            $number %= 10000000;
        }

        if ($number >= 100000) {
            $lakhs = intdiv($number, 100000);
            $parts[] = $this->convertBelowThousand($lakhs) . ' Lakh';
            $number %= 100000;
        }

        if ($number >= 1000) {
            $thousands = intdiv($number, 1000);
            $parts[] = $this->convertBelowThousand($thousands) . ' Thousand';
            $number %= 1000;
        }

        if ($number > 0) {
            $parts[] = $this->convertBelowThousand($number);
        }

        return trim(implode(' ', $parts));
    }

    private function convertBelowThousand(int $number): string
    {
        $parts = [];

        if ($number >= 100) {
            $hundreds = intdiv($number, 100);
            $parts[] = self::ONES[$hundreds] . ' Hundred';
            $number %= 100;
        }

        if ($number >= 20) {
            $tens = intdiv($number, 10) * 10;
            $ones = $number % 10;
            $parts[] = trim(self::TENS[$tens] . ' ' . self::ONES[$ones]);
        } elseif ($number > 0) {
            $parts[] = self::ONES[$number];
        }

        return trim(implode(' ', $parts));
    }
}
