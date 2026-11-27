<?php

namespace App\Livewire\Account;

use App\Domain\Orders\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.store')]
class OrderIndex extends Component
{
    use WithPagination;

    public function render()
    {
        $orders = Order::where('user_id', auth()->id())->latest('id')->paginate(10);

        return view('livewire.account.order-index', compact('orders'))->title(__('My orders'));
    }
}
