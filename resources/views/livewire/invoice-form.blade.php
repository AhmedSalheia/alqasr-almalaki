@php use App\Support\Format; @endphp
<form wire:submit="save" class="space-y-4">
    <div class="text-center">
        <h1 class="font-display text-[26px] font-bold gold-text">{{ $replacing ? __('finance.reissue_invoice') : __('finance.issue_invoice') }}</h1>
        <p class="mt-1 text-[14px] font-medium text-ink-soft">{{ $event->groom_name }} · {{ Format::longDate($event->date) }}</p>
        <div class="gold-hairline mx-auto mt-2 w-40"></div>
    </div>

    @if ($replacing)
        <p class="flex items-center gap-1.5 rounded-xl bg-gold-500/10 px-3 py-2 text-[13px] font-medium text-gold-800 dark:text-gold-200">
            <x-icon name="alert" class="size-4 shrink-0" />{{ __('finance.reissue_hint') }} <span class="font-latin font-bold" dir="ltr">{{ $replacing->number }}</span>
        </p>
    @endif

    <div class="panel space-y-4 p-5">
        <div>
            <label class="field-label" for="to_name"><x-icon name="user" class="size-4 text-accent" />{{ __('finance.invoice_to') }}</label>
            <input id="to_name" type="text" wire:model="to_name" class="field" required>
            @error('to_name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="field-label" for="date"><x-icon name="calendar" class="size-4 text-accent" />{{ __('finance.date') }}</label>
            <input id="date" type="date" wire:model="date" class="field" required>
            @error('date') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="panel space-y-3 p-5">
        <div class="field-label"><x-icon name="list" class="size-4 text-accent" />{{ __('finance.invoice_items') }}</div>
        <datalist id="invoice-lines">
            @foreach ($suggestions as $s)<option value="{{ $s }}"></option>@endforeach
        </datalist>
        @foreach ($items as $i => $item)
            <div class="rounded-2xl border border-line p-3" wire:key="line-{{ $i }}">
                <div class="mb-2 flex items-center justify-between">
                    <span class="grid size-6 place-items-center rounded-full bg-navy-900 font-latin text-[12px] font-bold text-gold-300 dark:bg-gold-500 dark:text-navy-950">{{ $i + 1 }}</span>
                    <button type="button" wire:click="removeItem({{ $i }})" class="text-[12px] font-bold text-rose-600 dark:text-rose-300">{{ __('finance.remove_item') }}</button>
                </div>
                <textarea rows="2" wire:model="items.{{ $i }}.description" list="invoice-lines" class="field resize-none leading-snug" placeholder="{{ __('finance.item_description') }}"></textarea>
                @error('items.'.$i.'.description') <p class="field-error">{{ $message }}</p> @enderror
                <div class="relative mt-2">
                    <input type="text" inputmode="decimal" wire:model.live.debounce.400ms="items.{{ $i }}.amount" class="field pe-9 font-latin text-[17px] font-bold" placeholder="0">
                    <span class="pointer-events-none absolute inset-y-0 end-3 grid place-items-center text-ink-soft">{{ config('alqasr.currency.symbol') }}</span>
                </div>
                @error('items.'.$i.'.amount') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endforeach
        @error('items') <p class="field-error">{{ $message }}</p> @enderror
        <button type="button" wire:click="addItem" class="btn-outline w-full py-2.5 text-[14px]"><x-icon name="plus" class="size-4" stroke="2.4" />{{ __('finance.add_item') }}</button>

        <div class="space-y-1.5 rounded-2xl bg-surface-2 px-4 py-3 text-[14px]">
            <div class="flex justify-between"><span class="text-ink-soft">{{ __('finance.subtotal') }}</span><span class="font-latin font-bold">{{ Format::money($sum) }}</span></div>
            <div class="flex justify-between"><span class="text-ink-soft">{{ __('finance.discount') }}</span><span class="font-latin font-bold">{{ Format::money($event->discount) }}</span></div>
            <div class="flex justify-between border-t border-line pt-1.5"><span class="font-bold text-ink">{{ __('finance.total_due') }}</span><span class="font-latin text-[17px] font-bold text-ink">{{ Format::money(max(0, $sum - (float) $event->discount)) }}</span></div>
        </div>
        @if ($mismatch)
            <p class="flex items-center gap-1.5 rounded-xl bg-gold-500/10 px-3 py-2 text-[13px] font-medium text-gold-800 dark:text-gold-200">
                <x-icon name="alert" class="size-4 shrink-0" />{{ __('finance.items_vs_total', ['sum' => Format::money($sum), 'total' => Format::money($event->total_cost)]) }}
            </p>
        @endif
    </div>

    <div class="sticky bottom-24 z-30 pt-2">
        <button type="submit" class="btn-gold w-full py-4 text-[17px]" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save" class="flex items-center gap-2"><x-icon name="check" class="size-5" stroke="2.6" />{{ $replacing ? __('finance.reissue_invoice') : __('finance.issue_invoice') }}</span>
            <span wire:loading wire:target="save">{{ __('app.loading') }}</span>
        </button>
    </div>
</form>
