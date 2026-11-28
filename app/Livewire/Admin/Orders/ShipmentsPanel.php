<?php

namespace App\Livewire\Admin\Orders;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Shipping\Actions\AddShipmentEvent;
use App\Domain\Shipping\Actions\AttachShipmentDocument;
use App\Domain\Shipping\Actions\CancelShipment;
use App\Domain\Shipping\Actions\CreateShipment;
use App\Domain\Shipping\Actions\MarkShipmentShipped;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Domain\Shipping\Services\OrderFulfilment;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class ShipmentsPanel extends Component
{
    use WithFileUploads;

    public Order $order;

    /** @var array<int, string> order_item_id => quantity for the new shipment */
    public array $qty = [];
    public string $carrier = '';
    public string $tracking = '';
    public string $trackingUrl = '';
    public string $notes = '';

    /** @var array<int, string> shipment_id => event status / text */
    public array $eventStatus = [];
    public array $eventNote = [];

    public $docFile = null;
    public ?int $docShipmentId = null;
    public string $docType = 'packing_list';
    public bool $docVisible = false;

    public string $error = '';

    public function mount(Order $order): void
    {
        Gate::authorize('orders.view');

        $this->order = $order;
    }

    public function createShipment(CreateShipment $action): void
    {
        Gate::authorize('shipments.manage');
        $this->error = '';

        try {
            $action->handle($this->order, $this->qty, $this->carrier, $this->tracking, $this->notes, auth()->user(), $this->trackingUrl);
            $this->reset(['qty', 'carrier', 'tracking', 'trackingUrl', 'notes']);
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function ship(int $shipmentId, MarkShipmentShipped $action): void
    {
        Gate::authorize('shipments.manage');
        $this->error = '';

        try {
            $action->handle($this->shipment($shipmentId), auth()->user());
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function cancel(int $shipmentId, CancelShipment $action): void
    {
        Gate::authorize('shipments.manage');
        $this->error = '';

        try {
            $action->handle($this->shipment($shipmentId), auth()->user());
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function addEvent(int $shipmentId, AddShipmentEvent $action): void
    {
        Gate::authorize('shipments.manage');
        $this->error = '';

        $status = ShipmentStatus::tryFrom($this->eventStatus[$shipmentId] ?? '');

        if (! $status) {
            $this->error = 'Choose a status for the update.';

            return;
        }

        try {
            $action->handle($this->shipment($shipmentId), $status, $this->eventNote[$shipmentId] ?? null, null, auth()->user());
            unset($this->eventStatus[$shipmentId], $this->eventNote[$shipmentId]);
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function attachDocument(AttachShipmentDocument $action): void
    {
        Gate::authorize('shipments.manage');
        $this->error = '';

        $this->validate(['docFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], 'docShipmentId' => ['required', 'integer']]);

        try {
            $action->handle($this->shipment($this->docShipmentId), $this->docFile, $this->docType, $this->docVisible, auth()->user());
            $this->reset(['docFile', 'docVisible']);
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        $this->order->refresh()->load('items');

        $allocated = OrderFulfilment::allocated($this->order);

        return view('livewire.admin.orders.shipments-panel', [
            'shipments' => $this->order->shipments()->with(['items.orderItem', 'events.user', 'documents'])->get(),
            'remaining' => $this->order->items->mapWithKeys(fn ($item) => [$item->id => $item->quantity - ($allocated[$item->id] ?? 0)]),
            'canShip' => $this->order->status === OrderStatus::Processing,
            'statuses' => [ShipmentStatus::InTransit, ShipmentStatus::Delivered, ShipmentStatus::Exception],
        ]);
    }

    private function shipment(int $id): Shipment
    {
        return Shipment::where('order_id', $this->order->id)->findOrFail($id); // scoped to this order
    }
}
