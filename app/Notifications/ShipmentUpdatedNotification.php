<?php

namespace App\Notifications;

use App\Domain\Shipping\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShipmentUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Shipment $shipment, public string $kind) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shipment = $this->shipment->loadMissing('order.user');
        $order = $shipment->order;

        $subject = match ($this->kind) {
            'shipped' => __('Your order :ref has shipped', ['ref' => $order->reference]),
            'delivered' => __('Your order :ref was delivered', ['ref' => $order->reference]),
            default => __('Shipment update for order :ref', ['ref' => $order->reference]),
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting(__('Hello :name,', ['name' => $order->user?->name ?? '']));

        if ($shipment->carrier) {
            $mail->line(__('Carrier: :carrier', ['carrier' => $shipment->carrier]));
        }

        if ($shipment->tracking_number) {
            $mail->line(__('Tracking number: :number', ['number' => $shipment->tracking_number]));
        }

        if ($shipment->tracking_url) {
            $mail->line($shipment->tracking_url);
        }

        return $mail->action(__('View your order'), route('account.orders.show', $order));
    }
}
