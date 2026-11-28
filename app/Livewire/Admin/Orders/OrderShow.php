<?php

namespace App\Livewire\Admin\Orders;

use App\Domain\Orders\Actions\AdminCancelOrder;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class OrderShow extends Component
{
    public Order $order;
    public string $note = '';
    public string $cancelReason = '';
    public string $error = '';

    public function mount(Order $order): void
    {
        Gate::authorize('orders.view');

        $this->order = $order;
    }

    public function addNote(): void
    {
        Gate::authorize('orders.manage');

        $this->validate(['note' => ['required', 'string', 'max:2000']]);

        $this->order->staffNotes()->create(['user_id' => auth()->id(), 'body' => $this->note]);
        $this->note = '';
    }

    public function cancelOrder(AdminCancelOrder $action): void
    {
        Gate::authorize('orders.manage');
        $this->error = '';

        try {
            $action->handle($this->order, $this->cancelReason, auth()->user());
            $this->cancelReason = '';
            session()->flash('status', 'Order cancelled.');
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }

        $this->order->refresh();
    }

    public function render()
    {
        $this->order->load(['items', 'user', 'history', 'staffNotes.user', 'payments', 'refunds', 'quotation']);

        return view('livewire.admin.orders.order-show', [
            'cancellable' => in_array($this->order->status, [OrderStatus::PendingPayment, OrderStatus::Processing], true),
        ]);
    }
}
