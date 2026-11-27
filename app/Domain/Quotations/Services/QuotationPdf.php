<?php

namespace App\Domain\Quotations\Services;

use App\Domain\Quotations\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class QuotationPdf
{
    /** Renders the quotation as PDF bytes. Always English, regardless of the viewer's locale. */
    public function render(Quotation $quotation): string
    {
        $quotation->loadMissing(['items', 'rfq']);

        $previous = app()->getLocale();
        app()->setLocale('en');

        try {
            return Pdf::loadView('pdf.quotation', [
                'quotation' => $quotation,
                'company' => config('commerce.company'),
            ])->setPaper('a4')->output();
        } finally {
            app()->setLocale($previous);
        }
    }

    /** Stores the PDF on the private documents disk and records its path. Used when a quotation is sent. */
    public function store(Quotation $quotation): string
    {
        $quotation->loadMissing('rfq');

        $path = "quotations/{$quotation->rfq->reference}/{$quotation->label()}.pdf";

        Storage::disk(config('commerce.documents_disk'))->put($path, $this->render($quotation));
        $quotation->update(['pdf_path' => $path]);

        return $path;
    }
}
