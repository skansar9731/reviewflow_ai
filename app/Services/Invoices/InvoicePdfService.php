<?php

namespace App\Services\Invoices;

use App\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;

class InvoicePdfService
{
    public function __construct(
        private readonly AmountInWordsService $amountInWords,
    ) {}

    public function renderPdfBytes(Invoice $invoice): string
    {
        $invoice->loadMissing(['business', 'customer', 'subscription.plan', 'items.plan']);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'amountInWords' => $this->amountInWords->toIndianCurrencyWords(
                (string) $invoice->grand_total,
                (string) ($invoice->currency ?: 'INR')
            ),
        ])->render();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function filename(Invoice $invoice): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '-', (string) $invoice->invoice_number);

        return trim((string) $safeNumber, '-') . '.pdf';
    }
}
