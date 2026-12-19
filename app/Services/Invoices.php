<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Invoice;
use App\Support\Format;

/** Issuing and cancelling invoices (admins). One active invoice per reservation. */
class Invoices
{
    public function __construct(protected AuthSession $session, protected SyncScheduler $scheduler) {}

    public static function defaultLine(Event $event): string
    {
        return __($event->isEventType() ? 'finance.invoice_default_line' : 'finance.invoice_default_line_wedding', ['date' => $event->date->format('d/m/Y')]);
    }

    /**
     * @param  array{date:string, to_name:string, items:array<int, array{description:string, amount:float|string}>}  $data
     */
    public function issue(Event $event, array $data): Invoice
    {
        abort_unless($this->session->isAdmin(), 403);

        $items = array_values(array_map(fn ($i) => [
            'description' => trim((string) $i['description']),
            'amount' => round((float) $i['amount'], 2),
        ], array_filter($data['items'], fn ($i) => trim((string) ($i['description'] ?? '')) !== '')));
        $subtotal = round(array_sum(array_column($items, 'amount')), 2);
        $discount = round((float) $event->discount, 2);

        // A reservation has one active invoice: issuing a new one replaces (cancels) the old.
        foreach ($event->invoices()->active()->get() as $old) {
            $this->cancel($old, __('finance.replaced_by_new'));
        }

        $invoice = Invoice::create([
            'number' => DocumentNumbers::next(DocumentNumbers::INVOICE),
            'event_id' => $event->id,
            'date' => $data['date'],
            'to_name' => trim($data['to_name']) ?: $event->groom_name,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, round($subtotal - $discount, 2)),
            'created_by' => $this->session->uid(),
            'created_by_name' => $this->session->name(),
            'sync_status' => Invoice::PENDING,
        ]);
        $this->scheduler->request();

        return $invoice;
    }

    public function cancel(Invoice $invoice, string $reason): void
    {
        abort_unless($this->session->isAdmin(), 403);
        if ($invoice->cancelled) {
            return;
        }
        $invoice->fill([
            'cancelled' => true,
            'cancel_reason' => trim($reason) ?: null,
            'cancelled_by_name' => $this->session->name(),
            'cancelled_at' => now()->toIso8601String(),
            'sync_status' => Invoice::PENDING,
        ])->save();
        $this->scheduler->request();
    }

    /** Data for the invoice document (resources/views/components/docs/invoice.blade.php). */
    public static function invoiceData(Invoice $invoice): array
    {
        $event = $invoice->event;

        return [
            'number' => $invoice->number ?? '—',
            'date' => $invoice->date->format('d/m/Y'),
            'to' => $invoice->to_name,
            'booking' => $event ? Format::weekday($event->date).' · '.$event->date->format('d/m/Y').' · '.Format::time($event->start_time) : null,
            'items' => array_map(fn ($i) => [$i['description'], (float) $i['amount']], (array) $invoice->items),
            'discount' => (float) $invoice->discount,
            // Paid / remaining and voucher numbers stay live; the lines and amounts above are frozen.
            'paid' => $event ? min($event->totalPaid(), (float) $invoice->total) : 0,
            'vouchers' => $event ? $event->payments()->active()->whereNotNull('number')->orderBy('date')->pluck('number')->all() : [],
            'cancelled' => $invoice->cancelled,
        ];
    }
}
