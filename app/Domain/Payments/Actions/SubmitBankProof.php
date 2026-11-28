<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Enums\PaymentMethod;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Domain\Payments\Exceptions\PaymentException;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\PaymentProof;
use App\Domain\Payments\Services\OrderPaymentSync;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmitBankProof
{
    private const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png'];

    public function __construct(private OrderPaymentSync $sync) {}

    /**
     * Stores the customer's proof of transfer and puts the payment in "processing".
     * This NEVER marks the payment or the order as paid: only finance verification does.
     */
    public function handle(Payment $payment, User $user, UploadedFile $file): PaymentProof
    {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIME, true)
            || $file->getSize() > config('payments.bank_transfer.proof_max_kb') * 1024) {
            throw new PaymentException(__('Payment proof must be a PDF, JPG or PNG file.'));
        }

        return DB::transaction(function () use ($payment, $user, $file) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($order->user_id !== $user->id
                || $locked->method !== PaymentMethod::BankTransfer
                || ! $locked->isOpen()) {
                throw new PaymentException(__('This order cannot be paid right now.'));
            }

            $extension = match ($file->getMimeType()) {
                'application/pdf' => 'pdf',
                'image/png' => 'png',
                default => 'jpg',
            };

            // Private disk only, under a generated name: the customer's file name is never trusted.
            $path = $file->storeAs(
                "payment-proofs/{$order->reference}/{$locked->public_id}",
                Str::lower((string) Str::ulid()) . '.' . $extension,
                ['disk' => config('commerce.documents_disk')],
            );

            $proof = PaymentProof::create([
                'payment_id' => $locked->id,
                'user_id' => $user->id,
                'path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
                'mime' => $file->getMimeType(),
                'size_kb' => (int) ceil($file->getSize() / 1024),
            ]);

            $locked->update(['status' => PaymentRecordStatus::Processing, 'rejection_note' => null]);
            $this->sync->sync($order);

            $order->history()->create([
                'from_status' => $order->status->value,
                'to_status' => $order->status->value,
                'note' => 'Proof of payment submitted, awaiting verification',
                'user_id' => $user->id,
            ]);

            \App\Domain\Payments\Events\BankProofSubmitted::dispatch($proof);

            return $proof;
        });
    }
}
