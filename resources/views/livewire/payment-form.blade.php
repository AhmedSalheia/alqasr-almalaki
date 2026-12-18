@php use App\Support\Format; @endphp
<form wire:submit="save" class="space-y-4">
    <div class="text-center">
        <h1 class="font-display text-[26px] font-bold gold-text">{{ __('finance.new_payment') }}</h1>
        <p class="mt-1 text-[14px] font-medium text-ink-soft">{{ $event->groom_name }} · {{ Format::longDate($event->date) }}</p>
        <div class="gold-hairline mx-auto mt-2 w-40"></div>
    </div>

    <div class="grid grid-cols-3 gap-2 text-center">
        <div class="panel px-2 py-3"><div class="text-[11px] font-bold text-ink-soft">{{ __('event.total_cost') }}</div><div class="font-latin text-[16px] font-bold text-ink">{{ Format::money($event->netCost()) }}</div></div>
        <div class="panel px-2 py-3"><div class="text-[11px] font-bold text-ink-soft">{{ __('finance.total_paid') }}</div><div class="font-latin text-[16px] font-bold text-emerald-600 dark:text-emerald-400">{{ Format::money($event->totalPaid()) }}</div></div>
        <div class="panel px-2 py-3"><div class="text-[11px] font-bold text-ink-soft">{{ __('event.remaining') }}</div><div class="font-latin text-[16px] font-bold text-rose-600 dark:text-rose-300">{{ Format::money($remaining) }}</div></div>
    </div>

    <div class="panel space-y-4 p-5">
        <div>
            <label class="field-label" for="amount"><x-icon name="wallet" class="size-4 text-accent" />{{ __('finance.amount') }}</label>
            <div class="relative">
                <input id="amount" type="text" inputmode="decimal" wire:model="amount" class="field pe-9 font-latin text-[22px] font-bold" placeholder="0" required>
                <span class="pointer-events-none absolute inset-y-0 end-3 grid place-items-center text-ink-soft">{{ config('alqasr.currency.symbol') }}</span>
            </div>
            @error('amount') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="field-label">{{ __('finance.method') }}</div>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['cash' => __('finance.method_cash'), 'bank' => __('finance.method_bank')] as $key => $label)
                    <button type="button" wire:click="setMethod('{{ $key }}')" @class(['rounded-2xl border px-3 py-3 text-[14px] font-bold transition', 'border-gold-500 bg-gold-500/10 text-accent' => $method === $key, 'border-line text-ink-soft' => $method !== $key])>{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <div>
            <label class="field-label" for="date"><x-icon name="calendar" class="size-4 text-accent" />{{ __('finance.date') }}</label>
            <input id="date" type="date" wire:model="date" class="field" required>
            @error('date') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="field-label" for="payer"><x-icon name="user" class="size-4 text-accent" />{{ __('finance.payer') }}</label>
            <input id="payer" type="text" wire:model="payer" class="field" required>
            @error('payer') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="field-label" for="description"><x-icon name="notes" class="size-4 text-accent" />{{ __('finance.description') }}</label>
            <textarea id="description" rows="2" wire:model="description" class="field resize-none leading-relaxed"></textarea>
            @error('description') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="sticky bottom-24 z-30 pt-2">
        <button type="submit" class="btn-gold w-full py-4 text-[17px]" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save" class="flex items-center gap-2"><x-icon name="check" class="size-5" stroke="2.6" />{{ __('finance.record_payment') }}</span>
            <span wire:loading wire:target="save">{{ __('app.loading') }}</span>
        </button>
    </div>
</form>
