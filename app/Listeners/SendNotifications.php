<?php

namespace App\Listeners;

use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Payments\Events\BankProofSubmitted;
use App\Domain\Payments\Events\PaymentConfirmed;
use App\Domain\Quotations\Events\QuotationResponded;
use App\Domain\RFQ\Events\RfqSubmitted;
use App\Domain\Shipping\Events\ShipmentUpdated;
use App\Models\User;
use App\Notifications\NewRfqNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\ProofSubmittedNotification;
use App\Notifications\QuotationRespondedNotification;
use App\Notifications\RfqReceivedNotification;
use App\Notifications\ShipmentUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Throwable;

/**
 * One listener for every business event that sends email. Laravel discovers each handleX method from its
 * event type hint. A failure to notify is reported but never breaks the business action that caused it.
 */
class SendNotifications implements ShouldQueue
{
    public int $tries = 3;

    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('user', 'items');

        $this->toCustomer($order->customer_email, $order->user, new OrderPlacedNotification($order));
    }

    public function handlePaymentConfirmed(PaymentConfirmed $event): void
    {
        $payment = $event->payment->loadMissing('order.user');

        $this->toCustomer($payment->order->customer_email, $payment->order->user, new PaymentConfirmedNotification($payment));
    }

    public function handleShipmentUpdated(ShipmentUpdated $event): void
    {
        $shipment = $event->shipment->loadMissing('order.user');

        $this->toCustomer($shipment->order->customer_email, $shipment->order->user, new ShipmentUpdatedNotification($shipment, $event->kind));
    }

    public function handleRfqSubmitted(RfqSubmitted $event): void
    {
        $rfq = $event->rfq->loadMissing('user');

        $this->toCustomer($rfq->contact_email, $rfq->user, new RfqReceivedNotification($rfq));
        $this->toStaff('rfqs.manage', new NewRfqNotification($rfq));
    }

    public function handleQuotationResponded(QuotationResponded $event): void
    {
        $this->toStaff('rfqs.manage', new QuotationRespondedNotification($event->quotation, $event->decision));
    }

    public function handleBankProofSubmitted(BankProofSubmitted $event): void
    {
        $this->toStaff('payments.verify', new ProofSubmittedNotification($event->proof));
    }

    private function toCustomer(string $email, ?User $user, Notification $notification): void
    {
        try {
            // The customer's saved language, not the language of whoever triggered the event.
            $locale = $user?->preference?->locale ?? config('commerce.default_locale');

            NotificationFacade::route('mail', $email)->notify($notification->locale($locale));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function toStaff(string $permission, Notification $notification): void
    {
        try {
            $staff = User::permission($permission)->get();

            if ($staff->isNotEmpty()) {
                NotificationFacade::send($staff, $notification);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
