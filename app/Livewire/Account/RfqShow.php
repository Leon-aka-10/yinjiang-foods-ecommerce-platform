<?php

namespace App\Livewire\Account;

use App\Domain\RFQ\Actions\CancelRfq;
use App\Domain\RFQ\Models\Rfq;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class RfqShow extends Component
{
    public Rfq $rfq;

    public function mount(Rfq $rfq): void
    {
        Gate::authorize('view', $rfq);

        $this->rfq = $rfq;
    }

    public function cancel(CancelRfq $action): void
    {
        Gate::authorize('cancel', $this->rfq);

        $action->handle($this->rfq, auth()->user());
        $this->rfq->refresh();
    }

    public function render()
    {
        $this->rfq->load(['items', 'quotations']);

        return view('livewire.account.rfq-show')->title($this->rfq->reference);
    }
}
