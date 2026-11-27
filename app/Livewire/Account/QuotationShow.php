<?php

namespace App\Livewire\Account;

use App\Domain\Quotations\Actions\RespondToQuotation;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class QuotationShow extends Component
{
    public Quotation $quotation;
    public string $responseNote = '';
    public bool $acceptTerms = false;

    public function mount(Quotation $quotation): void
    {
        Gate::authorize('view', $quotation); // owner only, and never a draft

        $this->quotation = $quotation;
    }

    public function accept(RespondToQuotation $action): void
    {
        if (! $this->acceptTerms) {
            $this->addError('acceptTerms', __('Please confirm that you accept the terms of this quotation.'));

            return;
        }

        $this->respond($action, RespondToQuotation::ACCEPT);
    }

    public function reject(RespondToQuotation $action): void
    {
        $this->respond($action, RespondToQuotation::REJECT);
    }

    public function requestChanges(RespondToQuotation $action): void
    {
        if (trim($this->responseNote) === '') {
            $this->addError('responseNote', __('Please describe the changes you need.'));

            return;
        }

        $this->respond($action, RespondToQuotation::REVISE);
    }

    public function render()
    {
        $this->quotation->load(['items', 'rfq', 'order']);

        return view('livewire.account.quotation-show')->title($this->quotation->label());
    }

    private function respond(RespondToQuotation $action, string $decision): void
    {
        $this->resetErrorBag();

        try {
            $action->handle($this->quotation, auth()->user(), $decision, $this->responseNote);
        } catch (QuotationException $e) {
            $this->addError('response', $e->getMessage());

            return;
        }

        $this->quotation->refresh();
        $this->responseNote = '';
        $this->acceptTerms = false;

        session()->flash('status', __('Your response has been recorded.'));
    }
}
