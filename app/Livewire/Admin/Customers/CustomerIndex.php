<?php

namespace App\Livewire\Admin\Customers;

use App\Domain\Identity\Actions\ApproveWholesaleAccount;
use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class CustomerIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $type = '';

    public function mount(): void
    {
        Gate::authorize('customers.manage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function approve(int $userId, ApproveWholesaleAccount $action): void
    {
        Gate::authorize('wholesale.approve');

        $action->handle($this->customer($userId));
        session()->flash('status', 'Wholesale account approved. Wholesale prices are now visible to this customer.');
    }

    public function revoke(int $userId, ApproveWholesaleAccount $action): void
    {
        Gate::authorize('wholesale.approve');

        $action->revoke($this->customer($userId));
        session()->flash('status', 'Wholesale approval removed.');
    }

    public function render()
    {
        $term = trim($this->search);

        $customers = User::query()
            ->where('account_type', '!=', AccountType::Staff->value)
            ->when($this->type !== '', fn ($q) => $q->where('account_type', $this->type))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('company_name', 'like', $like));
            })
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.customers.customer-index', compact('customers'));
    }

    private function customer(int $id): User
    {
        return User::where('account_type', '!=', AccountType::Staff->value)->findOrFail($id);
    }
}
