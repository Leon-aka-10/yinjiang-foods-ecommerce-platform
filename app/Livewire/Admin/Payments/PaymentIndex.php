<?php

namespace App\Livewire\Admin\Payments;

use App\Domain\Payments\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class PaymentIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filter = '';

    public function mount(): void
    {
        Gate::authorize('payments.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $payments = Payment::query()
            ->with('order')
            ->when($this->filter === 'awaiting', fn ($q) => $q->where('status', 'processing')->where('method', 'bank_transfer'))
            ->when($this->filter === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->when($this->filter === 'paid', fn ($q) => $q->where('status', 'paid'))
            ->when($this->filter === 'failed', fn ($q) => $q->whereIn('status', ['failed', 'cancelled']))
            // Money received for an order that was cancelled, with no refund recorded yet.
            ->when($this->filter === 'attention', fn ($q) => $q->where('status', 'paid')
                ->whereHas('order', fn ($o) => $o->where('status', 'cancelled'))
                ->doesntHave('refunds'))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('bank_reference', 'like', $like)
                    ->orWhereHas('order', fn ($o) => $o->where('reference', 'like', $like)->orWhere('customer_email', 'like', $like)));
            })
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.payments.payment-index', compact('payments'));
    }
}
