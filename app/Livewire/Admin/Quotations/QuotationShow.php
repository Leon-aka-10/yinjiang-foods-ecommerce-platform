<?php

namespace App\Livewire\Admin\Quotations;

use App\Domain\Quotations\Models\Quotation;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class QuotationShow extends Component
{
    public Quotation $quotation;

    public function mount(Quotation $quotation): void
    {
        Gate::authorize('rfqs.view');

        $this->quotation = $quotation;
    }

    public function render()
    {
        $this->quotation->load(['items', 'events.user', 'rfq', 'order', 'preparedBy']);

        return view('livewire.admin.quotations.quotation-show');
    }
}
