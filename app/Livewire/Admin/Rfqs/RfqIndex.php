<?php

namespace App\Livewire\Admin\Rfqs;

use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Models\Rfq;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class RfqIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public bool $mine = false;

    public function mount(): void
    {
        Gate::authorize('rfqs.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingMine(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $rfqs = Rfq::query()
            ->with(['user', 'assignee'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->mine, fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('company_name', 'like', $like));
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.rfqs.rfq-index', ['rfqs' => $rfqs, 'statuses' => RfqStatus::cases()]);
    }
}
