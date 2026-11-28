<?php

namespace App\Http\Controllers;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Models\Invoice;
use App\Domain\Payments\Services\InvoicePdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OrderDocumentController extends Controller
{
    public function invoice(Order $order, InvoicePdf $pdf)
    {
        Gate::authorize('view', $order);

        $invoice = Invoice::where('order_id', $order->id)->firstOrFail();
        $disk = Storage::disk(config('commerce.documents_disk'));

        // The PDF is created the first time it is asked for, then kept: later downloads are the same file.
        if (! $invoice->document_path || ! $disk->exists($invoice->document_path)) {
            $pdf->store($invoice);
        }

        return $disk->download($invoice->document_path, $invoice->number . '.pdf');
    }

    public function proforma(Order $order, InvoicePdf $pdf)
    {
        Gate::authorize('view', $order);

        return response()->streamDownload(
            fn () => print($pdf->render($order, proforma: true)),
            'PROFORMA-' . $order->reference . '.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
