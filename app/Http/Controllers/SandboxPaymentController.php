<?php

namespace App\Http\Controllers;

use App\Domain\Payments\Gateways\SandboxGateway;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Services\WebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Local development only: a stand-in for the provider's hosted checkout page. */
class SandboxPaymentController extends Controller
{
    public function show(Payment $payment)
    {
        abort_unless($payment->order->user_id === auth()->id(), 403);

        return view('sandbox.pay', compact('payment'));
    }

    public function complete(Request $request, Payment $payment, SandboxGateway $sandbox, WebhookProcessor $processor)
    {
        abort_unless($payment->order->user_id === auth()->id(), 403);

        $outcome = $request->input('outcome');
        abort_unless(in_array($outcome, ['succeed', 'succeed_twice', 'fail', 'wrong_amount'], true), 422);

        $payload = json_encode([
            'id' => 'evt_' . Str::lower((string) Str::ulid()),
            'type' => $outcome === 'fail' ? 'payment_failed' : 'payment_succeeded',
            'payment_id' => $payment->public_id,
            'reference' => $payment->provider_reference,
            'amount_minor' => $outcome === 'wrong_amount' ? $payment->amount_minor - 1 : $payment->amount_minor,
            'currency' => $payment->currency,
        ]);

        // Goes through the same signature check and de-duplication as a real provider's webhook.
        $headers = ['x-sandbox-signature' => $sandbox->signatureFor($payload)];

        $processor->process('sandbox', $payload, $headers);

        if ($outcome === 'succeed_twice') {
            $processor->process('sandbox', $payload, $headers); // identical event id: must change nothing
        }

        return redirect()->route('account.orders.show', $payment->order)->with('status', 'Sandbox event sent: ' . $outcome);
    }
}
