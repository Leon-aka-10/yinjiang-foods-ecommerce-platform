<?php

namespace App\Actions\Fortify;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered customer account.
     *
     * Public registration is limited to retail and wholesale accounts.
     * Staff accounts must be provisioned internally.
     *
     * @param array<string, string> $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => [
                'nullable',
                'string',
                'max:255',
                'required_if:account_type,wholesale',
            ],
            'account_type' => [
                'required',
                Rule::in([
                    AccountType::Retail->value,
                    AccountType::Wholesale->value,
                ]),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $accountType = AccountType::from($input['account_type']);

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'] ?? null,
            'company_name' => $input['company_name'] ?? null,
            'password' => $input['password'],
            'account_type' => $accountType,
            'status' => $accountType === AccountType::Wholesale
                ? AccountStatus::PendingApproval
                : AccountStatus::Active,
        ]);
    }
}
