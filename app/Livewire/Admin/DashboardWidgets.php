<?php

namespace App\Livewire\Admin;

use App\Domain\Inventory\Models\Inventory;
use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Models\Payment;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\RFQ\Models\Rfq;
use Livewire\Component;

class DashboardWidgets extends Component
{
    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.admin.dashboard-widgets', [
            // Each tile appears only for people who may act on it.
            'toShip' => $user->can('orders.view') ? Order::where('status', 'processing')->count() : null,
            'awaitingPaymentVerification' => $user->can('payments.view')
                ? Payment::where('status', 'processing')->where('method', 'bank_transfer')->count() : null,
            'newRfqs' => $user->can('rfqs.view') ? Rfq::where('status', 'submitted')->count() : null,
            'quotesWaiting' => $user->can('rfqs.view') ? Quotation::where('status', 'sent')->count() : null,
            'lowStock' => $user->can('inventory.manage')
                ? Inventory::whereRaw('quantity_on_hand - quantity_reserved <= low_stock_threshold')->count() : null,
            'notifications' => $user->unreadNotifications()->latest()->limit(8)->get(),
        ]);
    }
}
