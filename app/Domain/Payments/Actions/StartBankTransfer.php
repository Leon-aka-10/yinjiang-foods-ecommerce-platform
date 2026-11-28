<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\BankDetails;
use App\Domain\Payments\Services\PaymentGuard;
use App\Domain\Payments\Services\PaymentPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartBankTransfer
{
    public function handle(Order $order, User $user): Payment
    {
        return DB::transaction(function () use ($order, $user) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            PaymentGuard::assertPayable($locked, $user);

            if (! BankDetails::forCurrency($locked->currency)) {
                throw new PaymentException(__('Bank transfer is not available for this currency.'));
            }

            $amount = PaymentPlan::dueNowMinor($locked);

            // Re-use the open instruction for the same amount instead of piling up duplicates.
            $existing = Payment::where('order_id', $locked->id)
                ->where('method', PaymentMethod::BankTransfer->value)
                ->whereIn('status', [PaymentRecordStatus::Pending->value, PaymentRecordStatus::Processing->value])
                ->where('amount_minor', $amount)
                ->first();

            if ($existing) {
                return $existing;
            }

            $payment = Payment::create([
                'order_id' => $locked->id,
                'method' => PaymentMethod::BankTransfer,
                'provider' => null,
                'kind' => PaymentPlan::kindFor($locked, $amount),
                'status' => PaymentRecordStatus::Pending,
                'currency' => $locked->currency,
                'currency_precision' => $locked->currency_precision,
                'amount_minor' => $amount,
            ]);

            // Bank transfers take days: extend the stock hold for unpaid retail orders.
            if ($locked->reservation_expires_at) {
                $holdUntil = now()->addDays(config('payments.bank_transfer.hold_days'));

                if ($holdUntil->gt($locked->reservation_expires_at)) {
                    $locked->update(['reservation_expires_at' => $holdUntil]);
                }
            }

            $locked->history()->create([
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'note' => 'Bank transfer chosen',
                'user_id' => $user->id,
            ]);

            return $payment;
        });
    }
}
