<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Services\AuthSession;
use App\Services\Invoices;
use Livewire\Attributes\On;
use Livewire\Component;

/** An invoice: preview, save/share as PDF and (admins) cancel. Staff can view. */
class InvoiceShow extends Component
{
    public Invoice $invoice;

    public bool $confirmingCancel = false;

    public string $cancelReason = '';

    public function mount(Invoice $invoice): void
    {
        // Cancelled invoices are hidden from the app (they stay in Firebase for the record).
        abort_if($invoice->cancelled, 404);
        $this->invoice = $invoice;
    }

    #[On('synced')]
    public function reload(): void
    {
        $this->invoice = $this->invoice->fresh() ?? $this->invoice;
    }

    /** إلغاء الفاتورة مع حذفها: cancelled (kept in Firebase, number never reused) and hidden from the app. */
    public function cancel(Invoices $invoices)
    {
        $this->validate(['cancelReason' => ['required', 'string', 'max:300']], [], ['cancelReason' => __('finance.cancel_reason')]);
        $invoices->cancel($this->invoice, $this->cancelReason);
        session()->flash('toast', __('finance.invoice_cancelled'));
        $event = $this->invoice->event;

        return $event && ! $event->deleted
            ? $this->redirectRoute('events.show', $event, navigate: true)
            : $this->redirectRoute('admin.finance', navigate: true);
    }

    public function render(AuthSession $session)
    {
        $event = $this->invoice->event;

        return view('livewire.invoice-show', [
            'inv' => Invoices::invoiceData($this->invoice),
            'isAdmin' => $session->isAdmin(),
            'fileName' => 'invoice-'.($this->invoice->number ?? 'pending'),
        ])->layout('components.layouts.app', [
            'back' => $event ? route('events.show', $event) : route('admin.finance'),
        ])->title(__('finance.invoice'));
    }
}
