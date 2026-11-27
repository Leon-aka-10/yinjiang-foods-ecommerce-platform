<?php

namespace App\Livewire\Account;

use App\Domain\RFQ\Models\Rfq;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.store')]
class RfqIndex extends Component
{
    use WithPagination;

    public function render()
    {
        $rfqs = Rfq::where('user_id', auth()->id())->latest('id')->paginate(10);

        return view('livewire.account.rfq-index', compact('rfqs'))->title(__('Quote requests'));
    }
}
