@php use App\Support\Format; @endphp
<div class="space-y-4">
    <div class="flex items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-[24px] font-bold gold-text">{{ __('finance.weekly_expenses') }}</h1>
            <p class="text-[13px] text-ink-soft">{{ __('finance.week_of', ['from' => Format::shortDate($start), 'to' => Format::shortDate($end)]) }} <span class="font-latin">{{ $end->year }}</span></p>
        </div>
        @unless ($isThisWeek)
            <button wire:click="thisWeek" class="chip border border-gold-500/40 text-accent">{{ __('finance.this_week') }}</button>
        @endunless
    </div>

    {{-- week switcher + total --}}
    <div class="panel flex items-center justify-between gap-2 p-2.5">
        <button wire:click="previous" class="grid size-11 place-items-center rounded-full border border-line bg-surface text-ink-soft active:scale-95" aria-label="{{ __('calendar.previous') }}"><x-icon name="chevron-left" class="size-5 rtl:rotate-180" /></button>
        <div class="text-center" wire:loading.class="opacity-60" wire:target="previous,next,thisWeek">
            <div class="text-[11px] font-bold text-ink-soft">{{ __('finance.week_total') }}</div>
            <div class="font-latin text-[24px] font-bold leading-tight text-rose-600 dark:text-rose-300">{{ Format::money($total) }}</div>
        </div>
        <button wire:click="next" class="grid size-11 place-items-center rounded-full border border-line bg-surface text-ink-soft active:scale-95" aria-label="{{ __('calendar.next') }}"><x-icon name="chevron-right" class="size-5 rtl:rotate-180" /></button>
    </div>

    {{-- add --}}
    @if (! $adding)
        <button wire:click="startAdding" class="btn-gold w-full py-3.5"><x-icon name="plus" class="size-5" stroke="2.4" />{{ __('finance.add_expense') }}</button>
    @else
        <form wire:submit="save" class="panel space-y-4 p-5 animate-rise">
            <div>
                <div class="field-label">{{ __('finance.category') }}</div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (\App\Models\Expense::CATEGORIES as $c)
                        <button type="button" wire:click="setCategory('{{ $c }}')" @class(['rounded-2xl border px-2 py-2.5 text-[13px] font-bold transition', 'border-gold-500 bg-gold-500/10 text-accent' => $category === $c, 'border-line text-ink-soft' => $category !== $c])>{{ __('finance.categories.'.$c) }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="field-label" for="amount"><x-icon name="wallet" class="size-4 text-accent" />{{ __('finance.amount') }}</label>
                    <div class="relative">
                        <input id="amount" type="text" inputmode="decimal" wire:model="amount" class="field pe-9 font-latin text-[18px] font-bold" placeholder="0" required>
                        <span class="pointer-events-none absolute inset-y-0 end-3 grid place-items-center text-ink-soft">{{ config('alqasr.currency.symbol') }}</span>
                    </div>
                    @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="date"><x-icon name="calendar" class="size-4 text-accent" />{{ __('finance.date') }}</label>
                    <input id="date" type="date" wire:model="date" class="field" required>
                    @error('date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="field-label" for="note"><x-icon name="notes" class="size-4 text-accent" />{{ __('finance.note') }} <span class="font-normal opacity-70">({{ __('event.optional') }})</span></label>
                <input id="note" type="text" wire:model="note" class="field" placeholder="{{ __('finance.note_placeholder') }}">
                @error('note') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" wire:click="$set('adding', false)" class="btn-outline py-3">{{ __('app.cancel') }}</button>
                <button class="btn-gold py-3" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="size-5" stroke="2.6" />{{ __('app.save') }}</button>
            </div>
        </form>
    @endif

    {{-- lines by category --}}
    @forelse ($groups as $cat => $lines)
        <section class="panel overflow-hidden" wire:key="cat-{{ $cat }}">
            <div class="flex items-center justify-between bg-surface-2 px-4 py-2.5">
                <h2 class="text-[14px] font-bold text-ink">{{ __('finance.categories.'.$cat) }}</h2>
                <span class="font-latin text-[15px] font-bold text-ink">{{ Format::money($byCategory[$cat] ?? 0) }}</span>
            </div>
            <div class="divide-y divide-line">
                @foreach ($lines as $e)
                    <div wire:key="exp-{{ $e->id }}" @class(['px-4 py-3', 'opacity-60' => $e->cancelled])>
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-[14px] font-medium text-ink">{{ $e->note ?: __('finance.categories.'.$e->category) }}</div>
                                <div class="flex flex-wrap items-center gap-x-2 text-[12px] text-ink-soft">
                                    <span>{{ Format::weekday($e->date, short: true) }} <span class="font-latin" dir="ltr">{{ $e->date->format('d/m') }}</span></span>
                                    <span class="font-latin" dir="ltr">{{ $e->number ?? __('finance.number_pending') }}</span>
                                    @if ($e->sync_status === 'pending')<x-icon name="cloud-up" class="size-3.5 text-gold-500" />@endif
                                    @if ($e->cancelled)<span class="font-bold text-rose-600 dark:text-rose-300">{{ __('finance.cancelled') }}</span>@endif
                                </div>
                            </div>
                            <span @class(['font-latin text-[16px] font-bold', 'text-ink' => ! $e->cancelled, 'text-ink-soft line-through' => $e->cancelled])>{{ Format::money($e->amount) }}</span>
                            @unless ($e->cancelled)
                                <button wire:click="$set('cancelling', '{{ $e->id }}')" class="grid size-8 place-items-center rounded-full text-ink-soft active:bg-surface-2" aria-label="{{ __('finance.cancel') }}"><x-icon name="x" class="size-4" /></button>
                            @endunless
                        </div>
                        @if ($cancelling === $e->id)
                            <div class="mt-2 rounded-xl bg-rose-500/8 p-3 animate-rise">
                                <p class="text-[13px] text-ink">{{ __('finance.cancel_expense_confirm') }}</p>
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <button wire:click="$set('cancelling', null)" class="btn-outline py-2 text-[13px]">{{ __('app.cancel') }}</button>
                                    <button wire:click="cancel('{{ $e->id }}')" class="btn-danger py-2 text-[13px]">{{ __('finance.cancel') }}</button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="panel p-8 text-center text-[14px] text-ink-soft">{{ __('finance.no_expenses') }}</div>
    @endforelse
</div>
