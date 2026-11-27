<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Approving a customer unlocks wholesale pricing. Only sales staff may do this (wholesale.approve). */
class ApproveWholesaleAccount
{
    public function handle(User $customer): void
    {
        $this->guard($customer);

        DB::transaction(function () use ($customer) {
            $customer->forceFill([
                'account_type' => AccountType::Wholesale,
                'status' => AccountStatus::Active,
                'wholesale_approved_at' => now(),
            ])->save();

            $customer->syncRoles(['wholesale_customer']);
        });
    }

    public function revoke(User $customer): void
    {
        $this->guard($customer);

        DB::transaction(function () use ($customer) {
            $customer->forceFill([
                'account_type' => AccountType::Retail,
                'wholesale_approved_at' => null,
            ])->save();

            $customer->syncRoles(['retail_customer']);
        });
    }

    private function guard(User $customer): void
    {
        if ($customer->account_type === AccountType::Staff) {
            throw new DomainException('Staff accounts cannot be changed into customer accounts.');
        }
    }
}
