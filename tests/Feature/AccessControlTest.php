<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('redirects guests away from the admin area', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('forbids retail customers from the admin area', function () {
    $user = User::factory()->create();
    $user->assignRole('retail_customer');

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('allows staff roles into the admin area', function () {
    $user = User::factory()->create();
    $user->assignRole('sales_manager');

    $this->actingAs($user)->get('/admin')->assertOk();
});

it('only grants wholesale prices to approved, active wholesale accounts', function () {
    $user = User::factory()->create(['account_type' => 'wholesale']);
    expect($user->canSeeWholesalePrices())->toBeFalse();

    $user->forceFill(['wholesale_approved_at' => now()])->save();
    expect($user->fresh()->canSeeWholesalePrices())->toBeTrue();
});
