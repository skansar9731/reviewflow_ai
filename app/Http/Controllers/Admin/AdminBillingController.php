<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Invoices\InvoicePdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminBillingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $paymentStatus = trim((string) $request->query('payment_status', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $baseActiveQuery = Invoice::query()
            ->where('invoice_status', '!=', Invoice::STATUS_CANCELLED);

        $summary = [
            'total_invoices' => Invoice::count(),
            'total_invoiced' => (float) (clone $baseActiveQuery)->sum('grand_total'),
            'total_paid' => (float) (clone $baseActiveQuery)->sum('amount_paid'),
            'pending_amount' => (float) (clone $baseActiveQuery)->sum('balance_due'),
        ];

        $query = Invoice::query()
            ->with(['business', 'customer', 'subscription.plan', 'items.plan'])
            ->latest('invoice_date')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhereHas('business', fn ($b) => $b->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($paymentStatus !== '') {
            $query->where('payment_status', $paymentStatus);
        }

        if ($dateFrom !== '') {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }

        return view('admin.billing.index', [
            'summary' => $summary,
            'invoices' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'paymentStatus' => $paymentStatus,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'business',
            'customer',
            'subscription.plan',
            'items.plan',
            'payments.recordedBy',
        ]);

        return view('admin.billing.show', [
            'invoice' => $invoice,
        ]);
    }

    public function viewPdf(Invoice $invoice, InvoicePdfService $pdf): Response
    {
        return response($pdf->renderPdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->filename($invoice) . '"',
        ]);
    }

    public function downloadPdf(Invoice $invoice, InvoicePdfService $pdf): Response
    {
        return response($pdf->renderPdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $pdf->filename($invoice) . '"',
        ]);
    }
}
