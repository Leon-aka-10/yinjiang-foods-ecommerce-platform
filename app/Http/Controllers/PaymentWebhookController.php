<?php

namespace App\Http\Controllers;

use App\Domain\Payments\Exceptions\InvalidWebhookSignature;
use App\Domain\Payments\Exceptions\UnknownPaymentProvider;
use App\Domain\Payments\Services\WebhookProcessor;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, WebhookProcessor $processor)
    {
        $headers = collect($request->headers->all())->map(fn ($values) => $values[0] ?? null)->all();

        try {
            // The raw body, byte for byte: the signature is computed over exactly these bytes.
            $processor->process($provider, $request->getContent(), $headers);
        } catch (UnknownPaymentProvider) {
            abort(404);
        } catch (InvalidWebhookSignature) {
            return response('invalid signature', 400);
        }

        // Any other exception becomes a 500, so the provider retries later.
        return response('ok', 200);
    }
}
