<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Expense;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Income and expenses for a period (admins).
 *
 *  booked     = reservations held in the period, after discount
 *  collected  = receipt vouchers dated in the period (not cancelled)
 *               + opening balances (paid before vouchers) of reservations held in the period
 *  expenses   = expense lines dated in the period (not cancelled)
 *  net        = collected − expenses
 */
class FinanceReport
{
    public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function between(string $from, string $to): static
    {
        $a = CarbonImmutable::createFromFormat('!Y-m-d', $from);
        $b = CarbonImmutable::createFromFormat('!Y-m-d', $to);

        return $a->lte($b) ? new static($a, $b) : new static($b, $a);
    }

    /** week | month | year containing $date (weeks start on the venue's first weekday). */
    public static function forPeriod(string $period, string $date): static
    {
        $d = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        return match ($period) {
            'week' => new static($d->startOfWeek((int) config('alqasr.week_starts_on', 5)), $d->startOfWeek((int) config('alqasr.week_starts_on', 5))->addDays(6)),
            'year' => new static($d->startOfYear(), $d->endOfYear()->startOfDay()),
            default => new static($d->startOfMonth(), $d->endOfMonth()->startOfDay()),
        };
    }

    protected function range(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    /** @return Collection<int, Event> */
    public function reservations(): Collection
    {
        return Event::query()->visible()->whereBetween('date', $this->range())->with('payments')->ordered()->get();
    }

    /** @return Collection<int, Payment> */
    public function vouchers(): Collection
    {
        return Payment::query()->active()->whereBetween('date', $this->range())->with('event')->orderBy('date')->orderBy('number')->get()
            ->filter(fn (Payment $p) => ! $p->event || ! $p->event->deleted)->values();
    }

    /** @return Collection<int, Expense> */
    public function expenses(): Collection
    {
        return Expense::query()->active()->whereBetween('date', $this->range())->orderBy('date')->orderBy('number')->get();
    }

    public function summary(): array
    {
        $reservations = $this->reservations();
        $vouchers = $this->vouchers();
        $expenses = $this->expenses();

        $byMethod = ['cash' => 0.0, 'bank' => 0.0];
        foreach ($vouchers as $p) {
            $byMethod[$p->method === 'bank' ? 'bank' : 'cash'] += (float) $p->amount;
        }
        $opening = round($reservations->sum(fn (Event $e) => $e->openingPaid()), 2);
        $collected = round(array_sum($byMethod) + $opening, 2);
        $spent = round($expenses->sum(fn (Expense $e) => (float) $e->amount), 2);
        $byCategory = [];
        foreach (Expense::CATEGORIES as $c) {
            $sum = round($expenses->where('category', $c)->sum(fn ($e) => (float) $e->amount), 2);
            if ($sum > 0) {
                $byCategory[$c] = $sum;
            }
        }
        arsort($byCategory);
        $byType = [];
        foreach (Event::TYPES as $type) {
            $of = $reservations->filter(fn (Event $e) => ($e->isEventType() ? 'event' : 'wedding') === $type);
            $byType[$type] = ['count' => $of->count(), 'booked' => round($of->sum(fn (Event $e) => $e->netCost()), 2)];
        }

        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'reservations' => $reservations->count(),
            'booked' => round($reservations->sum(fn (Event $e) => $e->netCost()), 2),
            'outstanding' => round($reservations->sum(fn (Event $e) => $e->remaining()), 2),
            'vouchers' => $vouchers->count(),
            'cash' => round($byMethod['cash'], 2),
            'bank' => round($byMethod['bank'], 2),
            'opening' => $opening,
            'collected' => $collected,
            'expenses' => $spent,
            'by_category' => $byCategory,
            'by_type' => $byType,
            'net' => round($collected - $spent, 2),
        ];
    }
}
