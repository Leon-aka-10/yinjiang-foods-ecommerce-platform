<?php

namespace App\Livewire\Admin\Reports;

use App\Domain\Reporting\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class SalesReports extends Component
{
    public string $from = '';
    public string $to = '';
    public string $currency = 'USD';
    public string $granularity = 'day';

    public function mount(): void
    {
        Gate::authorize('reports.view');

        $this->to = now()->toDateString();
        $this->from = now()->subDays(29)->toDateString();
        $this->currency = config('commerce.default_currency');
    }

    public function render(ReportService $reports)
    {
        $this->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'currency' => ['required', 'in:' . implode(',', array_keys(config('commerce.currencies')))],
            'granularity' => ['required', 'in:day,month'],
        ]);

        $from = CarbonImmutable::parse($this->from)->startOfDay();
        $to = CarbonImmutable::parse($this->to)->endOfDay();

        if (abs($from->diffInDays($to)) > 366) {
            $this->addError('to', 'Choose a range of one year or less.');
            $to = $from->addDays(366)->endOfDay();
        }

        return view('livewire.admin.reports.sales-reports', [
            'salesByCurrency' => $reports->salesByCurrency($from, $to),
            'collected' => $reports->collectedByCurrency($from, $to),
            'byPeriod' => $reports->salesByPeriod($from, $to, $this->currency, $this->granularity),
            'topProducts' => $reports->topProducts($from, $to, $this->currency),
            'byCountry' => $reports->salesByCountry($from, $to, $this->currency),
            'outstanding' => $reports->outstanding($this->currency),
            'funnel' => $reports->quotationFunnel($from, $to),
        ]);
    }

    /** Format minor units for a currency without ever touching floats. */
    public function money(int $minor, ?string $currency = null): string
    {
        $currency ??= $this->currency;

        return \App\Support\Money::fromSnapshot($minor, $currency, config("commerce.currencies.$currency"))->format('en');
    }
}
