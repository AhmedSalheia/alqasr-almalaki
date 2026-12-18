<?php

namespace App\Livewire\Admin;

use App\Models\Expense;
use App\Services\Payments;
use App\Support\Format;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Weekly expenses (admins): a few lines per week by category; the details stay on paper. */
class Expenses extends Component
{
    #[Url(as: 'w')]
    public string $week = '';

    public bool $adding = false;

    public string $date = '';

    public string $category = 'other';

    public string $amount = '';

    public string $note = '';

    public ?string $cancelling = null;

    public function mount(): void
    {
        $this->week = $this->weekStart($this->week ?: today()->toDateString())->toDateString();
    }

    protected function weekStart(string $date): CarbonImmutable
    {
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? CarbonImmutable::createFromFormat('!Y-m-d', $date) : CarbonImmutable::today();

        return $d->startOfWeek((int) config('alqasr.week_starts_on', 6));
    }

    public function previous(): void
    {
        $this->week = $this->weekStart($this->week)->subWeek()->toDateString();
        $this->adding = false;
    }

    public function next(): void
    {
        $this->week = $this->weekStart($this->week)->addWeek()->toDateString();
        $this->adding = false;
    }

    public function thisWeek(): void
    {
        $this->week = $this->weekStart(today()->toDateString())->toDateString();
    }

    public function startAdding(): void
    {
        $start = $this->weekStart($this->week);
        $today = CarbonImmutable::today();
        $this->date = ($today->betweenIncluded($start, $start->addDays(6)) ? $today : $start)->toDateString();
        $this->category = 'other';
        $this->amount = $this->note = '';
        $this->resetErrorBag();
        $this->adding = true;
    }

    public function setCategory(string $category): void
    {
        $this->category = in_array($category, Expense::CATEGORIES, true) ? $category : 'other';
    }

    public function save(Payments $payments): void
    {
        $this->amount = str_replace(',', '', Phone::normalize($this->amount));
        $start = $this->weekStart($this->week);
        $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'category' => [Rule::in(Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], ['date' => __('finance.date'), 'amount' => __('finance.amount'), 'note' => __('finance.note'), 'category' => __('finance.category')]);

        $payments->addExpense($this->only(['date', 'category', 'amount', 'note']));
        $this->week = $this->weekStart($this->date)->toDateString();
        $this->adding = false;
        $this->js('toast('.json_encode(__('finance.expense_saved')).')');
    }

    public function cancel(string $id, Payments $payments): void
    {
        if ($expense = Expense::query()->find($id)) {
            $payments->cancelExpense($expense);
            $this->js('toast('.json_encode(__('finance.expense_cancelled')).')');
        }
        $this->cancelling = null;
    }

    #[On('synced')]
    public function refreshFromSync(): void {}

    public function render()
    {
        $start = $this->weekStart($this->week);
        $end = $start->addDays(6);
        $lines = Expense::query()->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')->orderBy('created_at')->get();
        $active = $lines->where('cancelled', false);

        return view('livewire.admin.expenses', [
            'start' => $start,
            'end' => $end,
            'groups' => collect(Expense::CATEGORIES)
                ->mapWithKeys(fn ($c) => [$c => $lines->where('category', $c)->values()])
                ->filter(fn ($l) => $l->isNotEmpty()),
            'total' => $active->sum(fn ($e) => (float) $e->amount),
            'byCategory' => $active->groupBy('category')->map(fn ($l) => $l->sum(fn ($e) => (float) $e->amount)),
            'isThisWeek' => $start->equalTo($this->weekStart(today()->toDateString())),
        ])->title(__('finance.weekly_expenses'));
    }
}
