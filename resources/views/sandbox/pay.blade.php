<x-layouts.store title="Sandbox payment">
    <div class="container">
        <div class="page-title"><h1>Sandbox payment</h1></div>
        <div class="panel">
            <p class="muted">Development only. This stands in for the payment provider's hosted checkout page and sends a signed webhook to the real processing code.</p>
            <p>Order <strong>{{ $payment->order->reference }}</strong>: <strong>{{ $payment->amount()->format('en') }}</strong> ({{ $payment->kind->label() }})</p>

            <form method="POST" action="{{ route('sandbox.pay.complete', $payment) }}" style="display:flex;gap:.6rem;flex-wrap:wrap">
                @csrf
                <button class="btn btn-primary" name="outcome" value="succeed">Pay successfully</button>
                <button class="btn btn-outline" name="outcome" value="succeed_twice">Pay successfully (deliver the webhook twice)</button>
                <button class="btn btn-outline" name="outcome" value="wrong_amount">Send the wrong amount</button>
                <button class="btn btn-danger" name="outcome" value="fail">Fail the payment</button>
            </form>
        </div>
    </div>
</x-layouts.store>
