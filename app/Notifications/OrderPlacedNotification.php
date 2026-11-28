<?php

namespace App\Notifications;

use App\Domain\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items', 'user');

        $mail = (new MailMessage)
            ->subject(__('Order :ref received', ['ref' => $order->reference]))
            ->greeting(__('Hello :name,', ['name' => $order->user?->name ?? '']))
            ->line(__('Thank you for your order. Order total: :total.', ['total' => $order->total()->format()]));

        foreach ($order->items as $item) {
            $mail->line('- ' . number_format($item->quantity) . ' x ' . $item->displayName() . ' (' . $item->packaging_snapshot . ')');
        }

        return $mail
            ->line($order->isWholesale()
                ? __('Payment follows the terms of your quotation. You can pay and track this order from your account.')
                : __('Your order is reserved for you. Complete payment from your account to confirm it.'))
            ->action(__('View your order'), route('account.orders.show', $order));
    }
}
