<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\Payment;
use App\Services\Payments;
use App\Support\Format;
use App\Support\Phone;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Record a payment on a reservation (staff and admins). Issues a receipt voucher. */
class PaymentForm extends Component
{
    public Event $event;

    public string $amount = '';

    public string $date = '';

    public string $method = 'cash';

    public string $payer = '';

    public string $description = '';

    public function mount(Event $event): void
    {
        abort_if($event->deleted, 404);
        $this->event = $event;
        $remaining = $event->remaining();
        $this->amount = $remaining > 0 ? rtrim(rtrim(number_format($remaining, 2, '.', ''), '0'), '.') : '';
        $this->date = today()->toDateString();
        $this->payer = $event->groom_name;
        $this->description = Payments::defaultDescription($event);
    }

    public function setMethod(string $method): void
    {
        $this->method = in_array($method, Payment::METHODS, true) ? $method : 'cash';
    }

    public function save(Payments $payments)
    {
        $this->amount = str_replace(',', '', Phone::normalize($this->amount));
        $remaining = $this->event->remaining();

        $this->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.max($remaining, 0)],
            'date' => ['required', 'date_format:Y-m-d'],
            'method' => [Rule::in(Payment::METHODS)],
            'payer' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.max' => $remaining > 0 ? __('finance.more_than_remaining', ['remaining' => Format::money($remaining)]) : __('finance.nothing_remaining'),
        ], [
            'amount' => __('finance.amount'), 'date' => __('finance.date'), 'payer' => __('finance.payer'), 'description' => __('finance.description'),
        ]);

        $payment = $payments->record($this->event, $this->only(['amount', 'date', 'method', 'payer', 'description']));
        session()->flash('toast', __('finance.payment_saved'));

        return $this->redirectRoute('payments.show', $payment, navigate: true);
    }

    public function render()
    {
        return view('livewire.payment-form', ['remaining' => $this->event->remaining()])
            ->layout('components.layouts.app', ['back' => route('events.show', $this->event)])
            ->title(__('finance.new_payment'));
    }
}
