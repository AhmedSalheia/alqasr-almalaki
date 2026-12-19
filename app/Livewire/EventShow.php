<?php

namespace App\Livewire;

use App\Models\Event;
use App\Services\AuthSession;
use App\Services\SyncScheduler;
use App\Support\Native;
use Livewire\Attributes\On;
use Livewire\Component;

class EventShow extends Component
{
    public Event $event;

    public string $cardStyle = 'ivory';

    public bool $showPayments = true;

    public bool $confirmingDelete = false;

    public function mount(Event $event): void
    {
        abort_if($event->deleted, 404);
        $this->event = $event;
        $this->cardStyle = (string) \App\Models\AppState::get('pref.card_style', 'ivory');
        $this->showPayments = (bool) \App\Models\AppState::get('pref.card_payments', true);
    }

    public function updatedCardStyle(string $value): void
    {
        $this->cardStyle = $value === 'royal' ? 'royal' : 'ivory';
        \App\Models\AppState::put('pref.card_style', $this->cardStyle);
    }

    public function updatedShowPayments(bool $value): void
    {
        \App\Models\AppState::put('pref.card_payments', $value);
    }

    #[On('synced')]
    public function reload()
    {
        $fresh = Event::query()->find($this->event->id);
        if (! $fresh || $fresh->deleted) {
            session()->flash('toast', __('event.deleted'));

            return $this->redirectRoute('calendar', navigate: true);
        }
        $this->event = $fresh;
    }

    /** Staff may cancel only reservations without payments or an invoice (those need an admin). */
    protected function canCancel(AuthSession $session): bool
    {
        return $session->isAdmin()
            || ($this->event->payments()->active()->doesntExist() && $this->event->invoices()->active()->doesntExist());
    }

    /** إلغاء الحجز: removed from every phone; its vouchers and invoice are cancelled (never hard-deleted). */
    public function delete(AuthSession $session, SyncScheduler $scheduler)
    {
        abort_unless($this->canCancel($session), 403);
        $reason = __('event.cancelled_with_reservation');
        foreach ($this->event->payments()->active()->get() as $payment) {
            app(\App\Services\Payments::class)->cancelPayment($payment, $reason);
        }
        foreach ($this->event->invoices()->active()->get() as $invoice) {
            app(\App\Services\Invoices::class)->cancel($invoice, $reason);
        }

        $this->event->fill([
            'deleted' => true,
            'sync_status' => Event::PENDING,
            'updated_by_name' => $session->name(),
        ])->save();

        $scheduler->request();
        session()->flash('toast', __('event.reservation_cancelled'));

        return $this->redirectRoute('calendar', ['d' => $this->event->date->toDateString()], navigate: true);
    }

    public function render(AuthSession $session)
    {
        $digits = preg_replace('/\D+/', '', (string) $this->event->phone);

        $this->event->load('payments');

        return view('livewire.event-show', [
            'activeInvoice' => $this->event->activeInvoice(),
            'activeVouchers' => $this->event->payments->where('cancelled', false)->count(),
            'canCancel' => $this->canCancel($session),
            'isAdmin' => $session->isAdmin(),
            'payments' => $this->event->payments->sortByDesc(fn ($p) => $p->date->format('Y-m-d').$p->created_at)->values(),
            'isNative' => Native::isNative(),
            'phoneDigits' => $digits,
            'whatsapp' => Event::whatsappNumber($this->event->phone),
            'djDigits' => (str_starts_with(trim((string) $this->event->dj_phone), '+') ? '+' : '').preg_replace('/\D+/', '', (string) $this->event->dj_phone),
            'djWhatsapp' => Event::whatsappNumber($this->event->dj_phone),
            'fileName' => 'alqasr-'.$this->event->date->format('Y-m-d').'-'.(\Illuminate\Support\Str::slug($this->event->groom_name) ?: 'event').'.png',
        ])->layout('components.layouts.app', [
            'back' => route('calendar', ['d' => $this->event->date->toDateString()]),
        ])->title(__('event.details'));
    }
}
