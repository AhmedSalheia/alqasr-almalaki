<?php

namespace App\Livewire\Admin;

use App\Services\FinanceReport;
use App\Support\Export\ReportWorkbook;
use Carbon\CarbonImmutable;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Financial reports for a week, month, year or custom range; export as PDF and Excel (admins). */
class Reports extends Component
{
    public const PERIODS = ['week', 'month', 'year', 'custom'];

    #[Url(as: 'p')]
    public string $period = 'month';

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'from')]
    public string $from = '';

    #[Url(as: 'to')]
    public string $to = '';

    public function mount(): void
    {
        $this->period = in_array($this->period, self::PERIODS, true) ? $this->period : 'month';
        $this->date = $this->valid($this->date) ? $this->date : today()->toDateString();
        if ($this->period === 'custom' && ! ($this->valid($this->from) && $this->valid($this->to))) {
            $this->from = today()->startOfMonth()->toDateString();
            $this->to = today()->toDateString();
        }
    }

    protected function valid(string $d): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
    }

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, self::PERIODS, true) ? $period : 'month';
        if ($this->period === 'custom') {
            $r = $this->report();
            $this->from = $this->from ?: $r->from->toDateString();
            $this->to = $this->to ?: $r->to->toDateString();
        }
    }

    public function previous(): void
    {
        $this->shift(-1);
    }

    public function next(): void
    {
        $this->shift(1);
    }

    protected function shift(int $dir): void
    {
        $d = CarbonImmutable::createFromFormat('!Y-m-d', $this->date);
        $moved = match ($this->period) {
            'week' => $d->addWeeks($dir),
            'year' => $d->addYearsNoOverflow($dir),
            default => $d->addMonthsNoOverflow($dir),
        };
        $this->date = $moved->toDateString();
    }

    public function report(): FinanceReport
    {
        if ($this->period === 'custom' && $this->valid($this->from) && $this->valid($this->to)) {
            return FinanceReport::between($this->from, $this->to);
        }

        return FinanceReport::forPeriod($this->period === 'custom' ? 'month' : $this->period, $this->date);
    }

    #[On('synced')]
    public function refreshFromSync(): void {}

    public function render()
    {
        $report = $this->report();
        $summary = $report->summary();
        $pages = ReportWorkbook::pages($report);

        return view('livewire.admin.reports', [
            'report' => $report,
            's' => $summary,
            'pages' => $pages,
            'pageIds' => collect(range(1, 1 + count(array_filter($pages))))->map(fn ($n) => ['report-page-'.$n, 'A4'])->all(),
            'fileName' => 'financial-report-'.$report->from->format('Ymd').'-'.$report->to->format('Ymd'),
        ])->title(__('finance.reports'));
    }
}
