<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\Invoice;
use App\Services\Invoices;
use App\Support\Format;
use App\Support\Phone;
use Livewire\Component;

/** Issue an invoice for a reservation (admins): the services provided, line by line. */
class InvoiceForm extends Component
{
    public Event $event;

    public string $date = '';

    public string $to_name = '';

    /** @var array<int, array{description:string, amount:string}> */
    public array $items = [];

    public function mount(Event $event): void
    {
        abort_if($event->deleted, 404);
        $this->event = $event;
        $this->date = today()->toDateString();

        // Re-issuing starts from the current invoice; a first invoice from one line with the reservation total.
        $current = $event->activeInvoice();
        $this->to_name = $current?->to_name ?? $event->groom_name;
        $this->items = $current
            ? array_map(fn ($i) => ['description' => (string) $i['description'], 'amount' => $this->plain($i['amount'])], (array) $current->items)
            : [['description' => Invoices::defaultLine($event), 'amount' => $this->plain($event->total_cost)]];
    }

    protected function plain($amount): string
    {
        $f = (float) $amount;

        return $f == 0.0 ? '' : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
    }

    public function addItem(): void
    {
        $this->items[] = ['description' => '', 'amount' => ''];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        if ($this->items === []) {
            $this->addItem();
        }
    }

    public function itemsSum(): float
    {
        return round(array_sum(array_map(fn ($i) => is_numeric($n = str_replace(',', '', Phone::normalize((string) ($i['amount'] ?? '')))) ? (float) $n : 0, $this->items)), 2);
    }

    public function save(Invoices $invoices)
    {
        foreach ($this->items as $i => $item) {
            $this->items[$i]['amount'] = str_replace(',', '', Phone::normalize((string) ($item['amount'] ?? '')));
            $this->items[$i]['description'] = trim((string) ($item['description'] ?? ''));
        }
        $this->items = array_values(array_filter($this->items, fn ($i) => $i['description'] !== '' || $i['amount'] !== ''));

        $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'to_name' => ['required', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:250'],
            'items.*.amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ], [
            'items.required' => __('finance.items_required'),
            'items.min' => __('finance.items_required'),
        ], [
            'date' => __('finance.date'), 'to_name' => __('finance.invoice_to'),
            'items.*.description' => __('finance.item_description'), 'items.*.amount' => __('finance.amount'),
        ]);

        $invoice = $invoices->issue($this->event, ['date' => $this->date, 'to_name' => $this->to_name, 'items' => $this->items]);
        session()->flash('toast', __('finance.invoice_saved'));

        return $this->redirectRoute('invoices.show', $invoice, navigate: true);
    }

    public function render()
    {
        $sum = $this->itemsSum();

        return view('livewire.invoice-form', [
            'sum' => $sum,
            'mismatch' => abs($sum - (float) $this->event->total_cost) > 0.009 && (float) $this->event->total_cost > 0,
            'suggestions' => Invoice::query()->latest()->limit(60)->get()
                ->flatMap(fn ($inv) => array_column((array) $inv->items, 'description'))->unique()->take(25)->values(),
            'replacing' => $this->event->activeInvoice(),
        ])->layout('components.layouts.app', ['back' => route('events.show', $this->event)])
            ->title(__('finance.new_invoice'));
    }
}
