<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockDigestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<int, array{sku: string, name: string, available: int, threshold: int}> $items */
    public function __construct(public array $items, public int $total) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Low stock: {$this->total} item(s) need attention")
            ->line("{$this->total} active item(s) are at or below their low-stock threshold:");

        foreach (array_slice($this->items, 0, 30) as $item) {
            $mail->line("- {$item['sku']} {$item['name']}: {$item['available']} available (threshold {$item['threshold']})");
        }

        return $mail->action('Open inventory', route('admin.inventory.index', ['low' => 1]));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => "Low stock: {$this->total} item(s)", 'url' => route('admin.inventory.index', ['low' => 1])];
    }
}
