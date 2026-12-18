<?php

namespace App\Livewire;

use App\Models\Payment;
use App\Services\AuthSession;
use App\Services\Payments;
use Livewire\Attributes\On;
use Livewire\Component;

/** A receipt voucher: preview, save/share as PDF, and (admins) cancel. */
class VoucherShow extends Component
{
    public Payment $payment;

    public bool $confirmingCancel = false;

    public string $cancelReason = '';

    public function mount(Payment $payment): void
    {
        $this->payment = $payment;
    }

    #[On('synced')]
    public function reload(): void
    {
        $this->payment = $this->payment->fresh() ?? $this->payment;
    }

    public function cancel(Payments $payments): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'max:300']], [], ['cancelReason' => __('finance.cancel_reason')]);
        $payments->cancelPayment($this->payment, $this->cancelReason);
        $this->payment = $this->payment->fresh();
        $this->confirmingCancel = false;
        $this->js('toast('.json_encode(__('finance.voucher_cancelled')).')');
    }

    public function render(AuthSession $session)
    {
        $event = $this->payment->event;

        return view('livewire.voucher-show', [
            'v' => Payments::voucherData($this->payment),
            'isAdmin' => $session->isAdmin(),
            'fileName' => 'receipt-voucher-'.($this->payment->number ?? 'pending'),
        ])->layout('components.layouts.app', [
            'back' => $event ? route('events.show', $event) : route('calendar'),
        ])->title(__('finance.voucher'));
    }
}
