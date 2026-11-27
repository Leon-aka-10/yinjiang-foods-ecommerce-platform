<?php

namespace App\Http\Controllers;

use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationPdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class QuotationDocumentController extends Controller
{
    public function pdf(Quotation $quotation, QuotationPdf $pdf)
    {
        Gate::authorize('view', $quotation); // owners (never drafts) and staff only

        $filename = $quotation->label() . '.pdf';
        $disk = Storage::disk(config('commerce.documents_disk'));

        // Prefer the exact file that was sent. Drafts, and versions sent before storage existed, render on demand.
        if ($quotation->pdf_path && $disk->exists($quotation->pdf_path)) {
            return $disk->download($quotation->pdf_path, $filename);
        }

        return response()->streamDownload(
            fn () => print($pdf->render($quotation)),
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }
}
