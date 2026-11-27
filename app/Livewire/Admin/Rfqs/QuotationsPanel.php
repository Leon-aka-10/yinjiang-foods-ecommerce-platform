<?php

namespace App\Livewire\Admin\Rfqs;

use App\Domain\Quotations\Actions\CreateQuotationFromRfq;
use App\Domain\Quotations\Actions\ReviseQuotation;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Models\Rfq;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class QuotationsPanel extends Component
{
    public Rfq $rfq;
    public string $revisionNotes = '';

    public function mount(Rfq $rfq): void
    {
        Gate::authorize('rfqs.view');

        $this->rfq = $rfq;
    }

    public function createQuotation(CreateQuotationFromRfq $action)
    {
        Gate::authorize('quotations.manage');

        try {
            $quotation = $action->handle($this->rfq, auth()->user());
        } catch (QuotationException $e) {
            $this->addError('quotation', $e->getMessage());

            return;
        }

        return $this->redirectRoute('admin.quotations.edit', ['quotation' => $quotation]);
    }

    public function revise(int $quotationId, ReviseQuotation $action)
    {
        Gate::authorize('quotations.manage');

        $from = Quotation::where('rfq_id', $this->rfq->id)->findOrFail($quotationId);

        try {
            $quotation = $action->handle($from, auth()->user(), $this->revisionNotes ?: null);
        } catch (QuotationException $e) {
            $this->addError('quotation', $e->getMessage());

            return;
        }

        return $this->redirectRoute('admin.quotations.edit', ['quotation' => $quotation]);
    }

    public function render()
    {
        return view('livewire.admin.rfqs.quotations-panel', [
            'quotations' => $this->rfq->quotations()->with('order')->get(),
        ]);
    }
}
