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
        $this->invoice = $invoice;
    }

    #[On('synced')]
    public function reload(): void
    {
        $this->invoice = $this->invoice->fresh() ?? $this->invoice;
    }

    public function cancel(Invoices $invoices): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'max:300']], [], ['cancelReason' => __('finance.cancel_reason')]);
        $invoices->cancel($this->invoice, $this->cancelReason);
        $this->invoice = $this->invoice->fresh();
        $this->confirmingCancel = false;
        $this->js('toast('.json_encode(__('finance.invoice_cancelled')).')');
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
