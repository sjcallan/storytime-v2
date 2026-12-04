<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Invoice;
use Throwable;

class InvoiceController extends Controller
{
    /**
     * List the user's Stripe invoices (subscriptions and credit packs).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $invoices = new Collection;
        $error = null;

        if ($user->hasStripeId()) {
            try {
                $invoices = $user->invoices(false, ['limit' => 48])->map(fn (Invoice $invoice) => $this->present($invoice));
            } catch (Throwable $exception) {
                report($exception);
                $error = 'We could not load your invoices right now. Please try again shortly.';
            }
        }

        return Inertia::render('settings/Invoices', [
            'invoices' => $invoices->values(),
            'error' => $error,
        ]);
    }

    /**
     * Redirect to the Stripe-hosted PDF for one of the user's invoices.
     */
    public function download(Request $request, string $invoiceId): RedirectResponse
    {
        $invoice = $request->user()->findInvoiceOrFail($invoiceId)->asStripeInvoice();

        abort_unless($invoice->invoice_pdf, 404);

        return redirect()->away($invoice->invoice_pdf);
    }

    /**
     * @return array{id: string, number: string|null, date: string, total: string, status: string, description: string, hosted_url: string|null}
     */
    protected function present(Invoice $invoice): array
    {
        $stripeInvoice = $invoice->asStripeInvoice();
        $firstLine = $stripeInvoice->lines->data[0] ?? null;

        return [
            'id' => $stripeInvoice->id,
            'number' => $stripeInvoice->number,
            'date' => $invoice->date()->toIso8601String(),
            'total' => $invoice->total(),
            'status' => (string) $stripeInvoice->status,
            'description' => (string) ($stripeInvoice->description ?: ($firstLine?->description ?? 'Storytime')),
            'hosted_url' => $stripeInvoice->hosted_invoice_url,
        ];
    }
}
