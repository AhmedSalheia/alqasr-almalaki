<?php

namespace App\Livewire\Admin;

use App\Models\Invoice;
use App\Services\FinanceReport;
use Livewire\Attributes\On;
use Livewire\Component;

/** Finance hub (admins): this month at a glance, reports, weekly expenses, recent invoices. */
class Finance extends Component
{
    #[On('synced')]
    public function refreshFromSync(): void {}

    public function render()
    {
        return view('livewire.admin.finance', [
            's' => FinanceReport::forPeriod('month', today()->toDateString())->summary(),
            'invoices' => Invoice::query()->active()->with('event')->latest()->limit(10)->get(),
        ])->title(__('finance.finance'));
    }
}
