<div>
    <div class="page-title"><h1>Customers</h1></div>
    <p class="muted small">Approving a customer as wholesale unlocks wholesale prices for them. Do this only after checking the company.</p>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, email or company">
        <select class="input" wire:model.live="type">
            <option value="">All customers</option>
            <option value="retail">Retail</option>
            <option value="wholesale">Wholesale</option>
        </select>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Type</th><th>Wholesale approval</th><th></th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr wire:key="c-{{ $customer->id }}">
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->company_name }}</td>
                        <td>{{ $customer->email }}</td>
                        <td>{{ $customer->account_type->value }}</td>
                        <td>{{ $customer->wholesale_approved_at ? 'approved ' . $customer->wholesale_approved_at->isoFormat('LL') : '—' }}</td>
                        <td style="white-space:nowrap">
                            @can('wholesale.approve')
                                @if ($customer->wholesale_approved_at)
                                    <button class="btn btn-danger btn-sm" wire:click="revoke({{ $customer->id }})" wire:confirm="Remove wholesale approval?">Revoke</button>
                                @else
                                    <button class="btn btn-primary btn-sm" wire:click="approve({{ $customer->id }})" wire:confirm="Approve this customer as wholesale?">Approve wholesale</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No customers match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem">{{ $customers->links() }}</div>
</div>
