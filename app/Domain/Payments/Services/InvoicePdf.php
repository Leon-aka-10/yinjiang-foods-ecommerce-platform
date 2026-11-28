<?php

namespace App\Domain\Payments\Services;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoicePdf
{
    /** Renders in English. A proforma invoice is not a tax document and consumes no invoice number. */
    public function render(Order $order, bool $proforma = false, ?Invoice $invoice = null): string
    {
        $order->loadMissing(['items', 'payments', 'invoice']);
        $invoice ??= $order->invoice;

        $previous = app()->getLocale();
        app()->setLocale('en');

        try {
            return Pdf::loadView('pdf.invoice', [
                'order' => $order,
                'invoice' => $invoice,
                'proforma' => $proforma,
                'company' => config('commerce.company'),
                'bank' => $proforma ? BankDetails::forCurrency($order->currency) : null,
            ])->setPaper('a4')->output();
        } finally {
            app()->setLocale($previous);
        }
    }

    public function store(Invoice $invoice): string
    {
        $order = $invoice->order;
        $path = "invoices/{$invoice->issued_at->format('Y')}/{$invoice->number}.pdf";

        Storage::disk(config('commerce.documents_disk'))->put($path, $this->render($order, false, $invoice));
        $invoice->update(['document_path' => $path]);

        return $path;
    }
}
