<?php

namespace App\Livewire\Account;

use App\Domain\Orders\Actions\CancelOrder;
use App\Domain\Orders\Models\Order;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class OrderShow extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);

        $this->order = $order;
    }

    public function cancel(CancelOrder $action): void
    {
        Gate::authorize('cancel', $this->order);

        $action->handle($this->order, 'Cancelled by customer', auth()->user());
        $this->order->refresh();
    }

    public function render()
    {
        $this->order->load(['items', 'history']);

        return view('livewire.account.order-show')->title(__('Order') . ' ' . $this->order->reference);
    }
}
