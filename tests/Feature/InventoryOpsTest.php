<?php

use App\Domain\Inventory\Actions\AdjustInventory;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Inventory\Models\Warehouse;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Notifications\LowStockDigestNotification;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->seed([CurrencySeeder::class, RoleSeeder::class]));

it('receives stock and records who did it and why', function () {
    $variant = sellableVariant(stock: 5);
    $staff = staffWithRole('inventory_manager');
    $warehouse = Warehouse::first();

    app(AdjustInventory::class)->handle($variant, $warehouse->id, 20, true, 'PO-1001', $staff);

    $movement = InventoryMovement::where('variant_id', $variant->id)->latest('id')->first();

    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_on_hand)->toEqual(25)
        ->and($movement->movement_type->value)->toBe('receipt')
        ->and($movement->quantity)->toEqual(20)
        ->and($movement->created_by)->toBe($staff->id)
        ->and($movement->note)->toBe('PO-1001');
});

it('requires a reason for an adjustment and never goes below zero or below the reserved amount', function () {
    [$order, $variant] = placedOrder(quantity: 3, stock: 10); // 3 reserved
    $staff = staffWithRole('inventory_manager');
    $warehouseId = Warehouse::first()->id;

    expect(fn () => app(AdjustInventory::class)->handle($variant, $warehouseId, -1, false, '', $staff))
        ->toThrow(FulfilmentException::class, 'reason');

    expect(fn () => app(AdjustInventory::class)->handle($variant, $warehouseId, -8, false, 'Stock count', $staff))
        ->toThrow(FulfilmentException::class, 'reserved');

    expect(fn () => app(AdjustInventory::class)->handle($variant, $warehouseId, -50, false, 'Stock count', $staff))
        ->toThrow(FulfilmentException::class);

    app(AdjustInventory::class)->handle($variant, $warehouseId, -7, false, 'Damaged in storage', $staff);

    expect(Inventory::where('variant_id', $variant->id)->first()->quantity_on_hand)->toEqual(3);
});

it('keeps stock screens to inventory staff', function () {
    $this->actingAs(wholesaleCustomer())->get(route('admin.inventory.index'))->assertForbidden();
    $this->actingAs(staffWithRole('sales_manager'))->get(route('admin.inventory.index'))->assertForbidden();
    $this->actingAs(staffWithRole('inventory_manager'))->get(route('admin.inventory.index'))->assertOk();
});

it('emails a low-stock digest to inventory staff only, and only when something is low', function () {
    Notification::fake();
    $inventory = staffWithRole('inventory_manager');
    $sales = staffWithRole('sales_manager');

    $this->artisan('inventory:low-stock-digest')->assertSuccessful();
    Notification::assertNothingSent();

    $variant = sellableVariant(stock: 2);
    Inventory::where('variant_id', $variant->id)->update(['low_stock_threshold' => 5]);

    $this->artisan('inventory:low-stock-digest')->assertSuccessful();

    Notification::assertSentTo($inventory, LowStockDigestNotification::class);
    Notification::assertNotSentTo($sales, LowStockDigestNotification::class);
});
