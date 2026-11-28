<?php

namespace App\Providers;

use App\Domain\Orders\Models\Order;
use App\Domain\Payments\Gateways\PaymentGatewayManager;
use App\Domain\Payments\Models\Invoice;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Refund;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\SandboxPaymentController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class);
    }

    public function boot(): void
    {
        // Relations the Order model does not declare itself, so this phase never edits that file.
        Order::resolveRelationUsing('payments', fn (Order $order) => $order->hasMany(Payment::class)->orderBy('id'));
        Order::resolveRelationUsing('refunds', fn (Order $order) => $order->hasMany(Refund::class)->orderBy('id'));
        Order::resolveRelationUsing('invoice', fn (Order $order) => $order->hasOne(Invoice::class));

        // Server-to-server: no session, cookies or CSRF. Authenticity comes from the signature check.
        Route::post('/webhooks/payments/{provider}', PaymentWebhookController::class)
            ->middleware('throttle:120,1')
            ->name('webhooks.payments');

        // The fake hosted-checkout page exists in local development only.
        if ($this->app->environment(['local', 'testing'])) {
            Route::middleware(['web', 'auth'])->group(function () {
                Route::get('/dev/pay/{payment}', [SandboxPaymentController::class, 'show'])->name('sandbox.pay');
                Route::post('/dev/pay/{payment}', [SandboxPaymentController::class, 'complete'])->name('sandbox.pay.complete');
            });
        }
    }
}
