<?php

namespace App\Livewire\Admin\Rfqs;

use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Models\Rfq;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class RfqShow extends Component
{
    public Rfq $rfq;
    public string $note = '';
    public string $declineReason = '';

    public function mount(Rfq $rfq): void
    {
        Gate::authorize('rfqs.view');

        $this->rfq = $rfq;
    }

    /** Take ownership of the RFQ and mark it in review. */
    public function claim(): void
    {
        Gate::authorize('rfqs.manage');

        $this->transitionRfqStatus(RfqStatus::InReview, 'claimed', null, assign: true);
    }

    public function decline(): void
    {
        Gate::authorize('rfqs.manage');

        $this->validate(['declineReason' => ['required', 'string', 'max:1000']]);

        $this->transitionRfqStatus(RfqStatus::Rejected, 'declined', $this->declineReason);
        $this->declineReason = '';
    }

    public function addNote(): void
    {
        Gate::authorize('rfqs.manage');

        $this->validate(['note' => ['required', 'string', 'max:2000']]);

        $this->rfq->events()->create(['user_id' => auth()->id(), 'event_type' => 'note', 'note' => $this->note]);
        $this->note = '';
    }

    public function render()
    {
        $this->rfq->load(['items', 'user', 'assignee', 'events.user']);

        return view('livewire.admin.rfqs.rfq-show');
    }

    private function transitionRfqStatus(RfqStatus $to, string $event, ?string $note, bool $assign = false): void
    {
        DB::transaction(function () use ($to, $event, $note, $assign) {
            $rfq = Rfq::whereKey($this->rfq->id)->lockForUpdate()->firstOrFail();

            if (! in_array($rfq->status, [RfqStatus::Submitted, RfqStatus::InReview], true)) {
                $this->addError('action', 'This RFQ can no longer be changed.');

                return;
            }

            $from = $rfq->status->value;

            $rfq->update(['status' => $to] + ($assign ? ['assigned_to' => auth()->id()] : []));
            $rfq->events()->create([
                'user_id' => auth()->id(),
                'event_type' => $event,
                'note' => $note,
                'metadata' => ['from' => $from, 'to' => $to->value],
            ]);
        });

        $this->rfq->refresh();
    }
}
