<?php

namespace App\Models;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\AccountType;
use App\Domain\Identity\Models\Address;
use App\Domain\Identity\Models\UserPreference;
use App\Support\Concerns\HasPublicId;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles, HasPublicId, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'company_name',
        'account_type', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'wholesale_approved_at' => 'datetime',
            'password' => 'hashed',
            'account_type' => AccountType::class,
            'status' => AccountStatus::class,
        ];
    }

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** Wholesale pricing is gated on explicit approval, not just account type. */
    public function canSeeWholesalePrices(): bool
    {
        return $this->account_type === AccountType::Wholesale
            && $this->wholesale_approved_at !== null
            && $this->status === AccountStatus::Active;
    }

    public function carts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Domain\Cart\Models\Cart::class);
    }
}
