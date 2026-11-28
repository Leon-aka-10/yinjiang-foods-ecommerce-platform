<?php

use App\Domain\Orders\Actions\CancelOrder;
use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Domain\Reporting\Services\ReportService;
use App\Models\User;
use Database\Seeders\FinanceRoleSeeder;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([
        CurrencySeeder::class,
        RoleSeeder::class,
        FinanceRoleSeeder::class,
    ]);
    Notification::fake();
    Storage::fake(config('commerce.documents_disk'));
});

/** One USD order (5.99 + 8.00 shipping = 13.99) and one CNY order (39.00 + 55.00 = 94.00). */
function usdAndCnyOrders(): array
{
    shippingZone('SG', ['USD' => '8.00', 'CNY' => '55.00']);

    [$usd] = placedOrder(quantity: 1);

    $variant = sellableVariant(extraPrices: ['CNY_retail' => '39.00']);
    [$user, $address] = checkoutUser('SG');
    session(['currency' => 'CNY']);
    $cny = app(PlaceRetailOrder::class)->handle($user, cartWith($user, $variant, 1), $address, $address, 'k-cny');
    session()->forget('currency');

    return [$usd, $cny];
}

function reportRange(): array
{
    return [now()->subDay(), now()->addDay()];
}

it('keeps currencies separate and never adds them together', function () {
    [$usd, $cny] = usdAndCnyOrders();
    [$from, $to] = reportRange();

    $rows = app(ReportService::class)->salesByCurrency($from, $to)->keyBy('currency');

    expect($rows)->toHaveCount(2)
        ->and((int) $rows['USD']->total)->toBe(1399)
        ->and((int) $rows['CNY']->total)->toBe(9400)
        ->and((int) $rows['USD']->retail)->toBe(1399)
        ->and((int) $rows['USD']->wholesale)->toBe(0);
});

it('excludes cancelled orders from sales', function () {
    [$usd] = usdAndCnyOrders();
    [$from, $to] = reportRange();

    app(CancelOrder::class)->handle($usd, 'test', $usd->user);

    $rows = app(ReportService::class)->salesByCurrency($from, $to)->keyBy('currency');

    expect($rows->has('USD'))->toBeFalse()->and($rows->has('CNY'))->toBeTrue();
});

it('reports best sellers, periods and countries for one currency', function () {
    usdAndCnyOrders();
    [$from, $to] = reportRange();
    $reports = app(ReportService::class);

    expect($reports->topProducts($from, $to, 'USD'))->toHaveCount(1)
        ->and((int) $reports->topProducts($from, $to, 'USD')->first()->revenue)->toBe(599)
        ->and($reports->salesByPeriod($from, $to, 'USD', 'day')->first()['total'])->toBe(1399)
        ->and($reports->salesByCountry($from, $to, 'USD')->first()['country'])->toBe('SG');
});

it('lists outstanding payments with the amount still owed', function () {
    [$usd] = usdAndCnyOrders();

    $rows = app(ReportService::class)->outstanding('USD');

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['outstanding'])->toBe(1399);
});

it('measures quotation conversion', function () {
    \Illuminate\Support\Facades\Mail::fake();
    [$quotation, $customer] = sentQuotation();
    [$from, $to] = reportRange();

    $funnel = app(ReportService::class)->quotationFunnel($from, $to);

    expect($funnel['rfqs_submitted'])->toBe(1)
        ->and($funnel['rfqs_quoted'])->toBe(1)
        ->and($funnel['quotations_accepted'])->toBe(0)
        ->and($funnel['pending']->first()->quotations)->toEqual(1);
});

it('exports orders to CSV for reporting staff only, and neutralises spreadsheet formulas', function () {
    [$usd] = usdAndCnyOrders();
    $usd->update(['customer_email' => '=HYPERLINK("http://evil.test")']);

    $url = route('admin.reports.orders-csv', ['from' => now()->subDay()->toDateString(), 'to' => now()->addDay()->toDateString()]);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    $response = $this->actingAs(staffWithRole('sales_manager'))->get($url);
    $response->assertOk();

    $csv = $response->streamedContent();

    expect($csv)->toContain('reference,placed_at_utc')
        ->toContain($usd->reference)
        ->toContain("'=HYPERLINK")
        ->not->toContain(',=HYPERLINK');
});

it('shows reports to staff with the reports permission', function () {
    $this->actingAs(staffWithRole('order_manager'))->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs(staffWithRole('sales_manager'))->get(route('admin.reports.index'))->assertOk();
});

it('shows each staff member only the dashboard tiles they can act on', function () {
    $this->actingAs(staffWithRole('inventory_manager'))->get(route('admin.dashboard'))->assertOk()->assertSee('low-stock')->assertDontSee('bank transfers to verify');
    $this->actingAs(staffWithRole('finance_manager'))->get(route('admin.dashboard'))->assertOk()->assertSee('bank transfers to verify');
});
