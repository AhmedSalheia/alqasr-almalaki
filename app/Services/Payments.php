<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Expense;
use App\Models\Payment;
use App\Support\Format;

/**
 * Recording payments (= receipt vouchers) and expenses, and cancelling them. Nothing is deleted.
 */
class Payments
{
    public function __construct(protected AuthSession $session, protected SyncScheduler $scheduler) {}

    public static function defaultDescription(Event $event): string
    {
        return __('finance.description_default', ['name' => $event->groom_name, 'date' => $event->date->format('d/m/Y')]);
    }

    public function record(Event $event, array $data): Payment
    {
        $payment = Payment::create([
            'number' => DocumentNumbers::next(DocumentNumbers::VOUCHER),
            'event_id' => $event->id,
            'date' => $data['date'] ?? today()->toDateString(),
            'amount' => round((float) $data['amount'], 2),
            'method' => in_array($data['method'] ?? 'cash', Payment::METHODS, true) ? ($data['method'] ?? 'cash') : 'cash',
            'payer' => trim((string) ($data['payer'] ?? '')) ?: $event->groom_name,
            'description' => trim((string) ($data['description'] ?? '')) ?: static::defaultDescription($event),
            'created_by' => $this->session->uid(),
            'created_by_name' => $this->session->name(),
            'sync_status' => Payment::PENDING,
        ]);
        $this->scheduler->request();

        return $payment;
    }

    public function cancelPayment(Payment $payment, string $reason): void
    {
        abort_unless($this->session->isAdmin(), 403);
        if ($payment->cancelled) {
            return;
        }
        $payment->fill([
            'cancelled' => true,
            'cancel_reason' => trim($reason) ?: null,
            'cancelled_by_name' => $this->session->name(),
            'cancelled_at' => now()->toIso8601String(),
            'sync_status' => Payment::PENDING,
        ])->save();
        $this->scheduler->request();
    }

    public function addExpense(array $data): Expense
    {
        abort_unless($this->session->isAdmin(), 403);
        $expense = Expense::create([
            'number' => DocumentNumbers::next(DocumentNumbers::EXPENSE),
            'date' => $data['date'],
            'category' => in_array($data['category'] ?? '', Expense::CATEGORIES, true) ? $data['category'] : 'other',
            'amount' => round((float) $data['amount'], 2),
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'created_by' => $this->session->uid(),
            'created_by_name' => $this->session->name(),
            'sync_status' => Expense::PENDING,
        ]);
        $this->scheduler->request();

        return $expense;
    }

    public function cancelExpense(Expense $expense, string $reason = ''): void
    {
        abort_unless($this->session->isAdmin(), 403);
        if ($expense->cancelled) {
            return;
        }
        $expense->fill([
            'cancelled' => true,
            'cancel_reason' => trim($reason) ?: null,
            'cancelled_by_name' => $this->session->name(),
            'cancelled_at' => now()->toIso8601String(),
            'sync_status' => Expense::PENDING,
        ])->save();
        $this->scheduler->request();
    }

    /** Data for the voucher document (resources/views/components/docs/voucher.blade.php). */
    public static function voucherData(Payment $payment): array
    {
        $event = $payment->event;
        $paidBefore = null;
        if ($event) {
            $earlier = $event->payments()->active()->where('id', '!=', $payment->id)
                ->where(fn ($q) => $q->where('date', '<', $payment->date->format('Y-m-d'))
                    ->orWhere(fn ($q) => $q->where('date', $payment->date->format('Y-m-d'))->where('created_at', '<', $payment->created_at)))
                ->sum('amount');
            $paidBefore = round($event->openingPaid() + (float) $earlier, 2);
        }

        return [
            'number' => $payment->number ?? '—',
            'date' => $payment->date->format('d/m/Y'),
            'from' => $payment->payer,
            'amount' => (float) $payment->amount,
            'method' => $payment->method,
            'for' => $payment->description,
            'booking' => $event ? $event->groom_name.' · '.$event->date->format('d/m/Y').' · '.Format::time($event->start_time) : null,
            'total' => $event ? $event->netCost() : null,
            'paidBefore' => $paidBefore,
            'recorder' => $payment->created_by_name,
            'cancelled' => $payment->cancelled,
        ];
    }
}
