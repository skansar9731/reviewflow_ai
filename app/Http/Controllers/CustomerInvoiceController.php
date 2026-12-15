<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use App\Services\Invoices\InvoicePdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CustomerInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $invoices = Invoice::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->getKey())
                    ->orWhereHas('business', function ($b) use ($user): void {
                        $b->where('owner_id', $user->getKey())
                            ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->getKey()));
                    });
            })
            ->with(['business', 'subscription.plan', 'items.plan'])
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(15);

        return view('invoices.index', [
            'invoices' => $invoices,
        ]);
    }

    public function viewPdf(Request $request, Invoice $invoice, InvoicePdfService $pdf): Response
    {
        $this->authorizeInvoice($request->user(), $invoice);

        return response($pdf->renderPdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->filename($invoice) . '"',
        ]);
    }

    public function downloadPdf(Request $request, Invoice $invoice, InvoicePdfService $pdf): Response
    {
        $this->authorizeInvoice($request->user(), $invoice);

        return response($pdf->renderPdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $pdf->filename($invoice) . '"',
        ]);
    }

    private function authorizeInvoice(User $user, Invoice $invoice): void
    {
        if ((int) $invoice->user_id === (int) $user->getKey()) {
            return;
        }

        if ($invoice->business && $invoice->business->hasMember($user)) {
            return;
        }

        abort(403, 'Unauthorized.');
    }
}
