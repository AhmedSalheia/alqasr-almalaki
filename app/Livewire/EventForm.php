<?php

namespace App\Livewire;

use App\Models\AppState;
use App\Models\Event;
use App\Services\AuthSession;
use App\Services\SyncScheduler;
use App\Support\Phone;
use App\Support\Venue;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class EventForm extends Component
{
    public ?Event $event = null;

    #[Url(as: 'date', history: false, keep: false)]
    public string $prefillDate = '';

    public string $groom_name = '';

    public string $date = '';

    public string $start_time = '20:00';

    public string $end_time = '';

    /** wedding (حجز حفل زفاف) | event (حجز تنظيم فعالية — no DJ). */
    public string $type = 'wedding';

    /** false = the venue DJ (config alqasr.venue_dj), true = an external DJ typed in by hand. */
    public bool $dj_external = false;

    public string $dj_name = '';

    public string $dj_phone = '';

    public string $dj_phone_code = Phone::DEFAULT_CODE;

    public string $phone = '';

    public string $total_cost = '';

    /** New reservations only: an optional first payment (deposit) — it gets a receipt voucher. */
    public string $paid_amount = '';

    public string $deposit_method = 'cash';

    /** A fixed amount (₪) taken off the total — not a percentage. */
    public string $discount = '';

    public string $notes = '';

    public function mount(?Event $event = null): void
    {
        if ($event && $event->exists) {
            abort_if($event->deleted, 404);
            $this->event = $event;
            $this->groom_name = $event->groom_name;
            $this->date = $event->date->toDateString();
            $this->start_time = $event->start_time;
            $this->end_time = (string) $event->end_time;
            $this->type = $event->isEventType() ? 'event' : 'wedding';
            $this->dj_external = static::isExternalDj($event->dj_name, $event->dj_phone);
            if ($this->dj_external) {
                $this->dj_name = (string) $event->dj_name;
                [$this->dj_phone_code, $this->dj_phone] = Phone::split($event->dj_phone);
            }
            $this->phone = (string) $event->phone;
            $this->total_cost = $this->plain($event->total_cost);
            $this->discount = $this->plain($event->discount);

            $this->notes = (string) $event->notes;

            return;
        }

        $this->event = null;
        $candidate = $this->prefillDate ?: (string) AppState::get('pref.last_date', '');
        $this->date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate) ? $candidate : today()->toDateString();
    }

    /** An event uses an external DJ when it has a DJ saved that isn't the venue DJ. */
    public static function isExternalDj(?string $name, ?string $phone): bool
    {
        $name = trim((string) $name);
        if ($name === '') {
            return false;
        }
        $venue = Venue::get();
        $national = Phone::national($phone);

        return $name !== trim($venue['dj_name'])
            || ($national !== '' && $national !== Phone::national($venue['dj_phone']));
    }

    /** Net total after the discount, as typed so far (for the live "remaining" line). */
    public function netTotal(): float
    {
        $total = is_numeric($this->total_cost) ? (float) $this->total_cost : 0;
        $discount = is_numeric($this->discount) ? (float) $this->discount : 0;

        return max(0, $total - $discount);
    }

    public function setType(string $type): void
    {
        $this->type = in_array($type, Event::TYPES, true) ? $type : 'wedding';
        $this->resetErrorBag(['dj_name', 'dj_phone']);
    }

    public function useVenueDj(): void
    {
        $this->dj_external = false;
        $this->resetErrorBag(['dj_name', 'dj_phone']);
    }

    public function useExternalDj(): void
    {
        $this->dj_external = true;
    }

    protected function plain($amount): string
    {
        $f = (float) $amount;

        return $f == 0.0 ? '' : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
    }

    protected function rules(): array
    {
        return [
            'groom_name' => ['required', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'type' => [Rule::in(Event::TYPES)],
            'dj_name' => [Rule::requiredIf($this->type === 'wedding' && $this->dj_external), 'nullable', 'string', 'max:120'],
            'dj_phone' => [Rule::requiredIf($this->type === 'wedding' && $this->dj_external), 'nullable', 'string', 'max:30', 'regex:/^[0-9\-\s()]{6,30}$/'],
            'dj_phone_code' => [Rule::in(Phone::CODES)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'total_cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'discount' => ['nullable', 'numeric', 'min:0', Rule::when(is_numeric($this->total_cost), ['lte:total_cost'])],
            // Creating: optional deposit (≤ total after discount). Editing: payments are recorded as vouchers instead.
            'paid_amount' => $this->event ? ['nullable'] : ['nullable', 'numeric', 'min:0', Rule::when(is_numeric($this->total_cost), ['max:'.$this->netTotal()])],
            'deposit_method' => [Rule::in(\App\Models\Payment::METHODS)],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'paid_amount.max' => __('event.paid_more_than_total'),
            'discount.lte' => __('event.discount_more_than_total'),
        ];
    }

    protected function validationAttributes(): array
    {
        return collect(array_keys($this->rules()))->mapWithKeys(fn ($k) => [$k => __('event.'.$k)])
            ->merge(['paid_amount' => __('finance.first_payment'), 'deposit_method' => __('finance.method')])->all();
    }

    public function setDepositMethod(string $method): void
    {
        $this->deposit_method = in_array($method, \App\Models\Payment::METHODS, true) ? $method : 'cash';
    }

    /** What is already paid on this reservation (editing), or the deposit being typed (creating). */
    public function paidSoFar(): float
    {
        if ($this->event) {
            return $this->event->totalPaid();
        }

        return is_numeric($this->paid_amount) ? (float) $this->paid_amount : 0;
    }

    /** Normalise Arabic-Indic digits typed on Arabic keyboards. */
    protected function normaliseDigits(string $v): string
    {
        return strtr($v, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.', ',' => '',
        ]);
    }

    public function save(AuthSession $session, SyncScheduler $scheduler, \App\Services\Payments $payments)
    {
        foreach (['phone', 'dj_phone', 'total_cost', 'discount', 'paid_amount'] as $f) {
            $this->{$f} = trim($this->normaliseDigits($this->{$f}));
        }
        $this->groom_name = trim($this->groom_name);

        $data = $this->validate();
        $data['total_cost'] = (float) ($data['total_cost'] ?: 0);
        $data['discount'] = (float) ($data['discount'] ?: 0);
        $deposit = $this->event ? 0.0 : (float) ($data['paid_amount'] ?: 0);
        unset($data['paid_amount'], $data['deposit_method']);   // the opening balance is never edited here

        // The total after discount can't drop below what has been paid already.
        if ($this->event && $data['total_cost'] > 0 && round($data['total_cost'] - $data['discount'], 2) < $this->event->totalPaid()) {
            $this->addError('discount', __('finance.net_below_paid', ['paid' => \App\Support\Format::money($this->event->totalPaid())]));

            return null;
        }
        $data['end_time'] = $data['end_time'] ?: null;
        foreach (['dj_name', 'dj_phone', 'phone', 'notes'] as $f) {
            $data[$f] = filled($data[$f]) ? trim($data[$f]) : null;
        }
        if ($this->type === 'event') {
            // Event-organising reservations have no DJ.
            $data['dj_name'] = $data['dj_phone'] = null;
        } elseif ($this->dj_external) {
            $data['dj_phone'] = Phone::join($this->dj_phone_code, $data['dj_phone']);
        } else {
            $data['dj_name'] = Venue::value('dj_name');
            $data['dj_phone'] = Venue::value('dj_phone');
        }
        unset($data['dj_phone_code']);
        $data['sync_status'] = Event::PENDING;
        $data['updated_by_name'] = $session->name();

        if ($this->event) {
            $this->event->fill($data)->save();
            $event = $this->event;
            $message = __('event.updated');
        } else {
            $event = Event::create($data + [
                'paid_amount' => 0,
                'created_by' => $session->uid(),
                'created_by_name' => $session->name(),
            ]);
            $message = __('event.created');
            if ($deposit > 0) {
                $payments->record($event, ['amount' => $deposit, 'method' => $this->deposit_method]);
            }
        }

        $scheduler->request();

        session()->flash('toast', $message);

        return $this->redirectRoute('events.show', $event, navigate: true);
    }

    public function render()
    {
        $sameDay = 0;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date)) {
            $sameDay = Event::query()->visible()->where('date', $this->date)
                ->when($this->event, fn ($q) => $q->whereKeyNot($this->event->id))->count();
        }

        $title = $this->event ? __('event.edit') : __('event.new');

        return view('livewire.event-form', ['sameDay' => $sameDay, 'heading' => $title])
            ->layout('components.layouts.app', [
                'back' => $this->event ? route('events.show', $this->event) : route('calendar'),
            ])
            ->title($title);
    }
}
