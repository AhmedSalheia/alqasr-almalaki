@php use App\Support\Format; @endphp
<div class="space-y-4">
    <div>
        <h1 class="font-display text-[24px] font-bold gold-text">{{ __('finance.finance') }}</h1>
        <p class="text-[13px] text-ink-soft">{{ __('finance.finance_sub') }}</p>
    </div>

    {{-- this month --}}
    <a href="{{ route('admin.reports') }}" wire:navigate class="panel block p-4 active:scale-[.99] transition">
        <div class="mb-2 flex items-center justify-between">
            <span class="text-[13px] font-bold text-ink-soft">{{ __('finance.this_month') }} · {{ Format::monthName(today()->month) }}</span>
            <x-icon name="chevron-right" class="size-5 text-ink-soft/60 rtl:rotate-180" />
        </div>
        <div class="grid grid-cols-3 gap-2 text-center">
            <div><div class="text-[11px] font-bold text-ink-soft">{{ __('finance.collected_income') }}</div><div class="font-latin text-[16px] font-bold text-emerald-600 dark:text-emerald-400">{{ Format::money($s['collected']) }}</div></div>
            <div><div class="text-[11px] font-bold text-ink-soft">{{ __('finance.expenses') }}</div><div class="font-latin text-[16px] font-bold text-rose-600 dark:text-rose-300">{{ Format::money($s['expenses']) }}</div></div>
            <div><div class="text-[11px] font-bold text-ink-soft">{{ __('finance.net') }}</div><div class="font-latin text-[16px] font-bold text-ink">{{ Format::money($s['net']) }}</div></div>
        </div>
    </a>

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('admin.reports') }}" wire:navigate class="panel flex flex-col gap-2 p-4 active:scale-[.98] transition">
            <span class="grid size-10 place-items-center rounded-2xl bg-gold-500/12 text-accent"><x-icon name="grid" class="size-5" /></span>
            <span class="text-[15px] font-bold text-ink">{{ __('finance.reports') }}</span>
        </a>
        <a href="{{ route('admin.expenses') }}" wire:navigate class="panel flex flex-col gap-2 p-4 active:scale-[.98] transition">
            <span class="grid size-10 place-items-center rounded-2xl bg-gold-500/12 text-accent"><x-icon name="wallet" class="size-5" /></span>
            <span class="text-[15px] font-bold text-ink">{{ __('finance.weekly_expenses') }}</span>
        </a>
    </div>

    <section class="panel overflow-hidden">
        <h2 class="px-4 py-3.5 text-[15px] font-bold text-ink">{{ __('finance.recent_invoices') }}</h2>
        <div class="divide-y divide-line border-t border-line">
            @forelse ($invoices as $inv)
                <a href="{{ route('invoices.show', $inv) }}" wire:navigate wire:key="inv-{{ $inv->id }}" @class(['flex items-center gap-3 px-4 py-3 active:bg-surface-2', 'opacity-60' => $inv->cancelled])>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 text-[13px]"><span class="font-latin font-bold text-ink" dir="ltr">{{ $inv->number ?? __('finance.number_pending') }}</span><span class="font-latin text-ink-soft" dir="ltr">{{ $inv->date->format('d/m/Y') }}</span>
                            @if ($inv->cancelled)<span class="font-bold text-rose-600 dark:text-rose-300">{{ __('finance.cancelled_f') }}</span>@endif</div>
                        <div class="truncate text-[12px] text-ink-soft">{{ $inv->to_name }}</div>
                    </div>
                    <span class="font-latin text-[15px] font-bold text-ink">{{ Format::money($inv->total) }}</span>
                </a>
            @empty
                <div class="px-4 py-4 text-center text-[13px] text-ink-soft">{{ __('finance.none_in_period') }}</div>
            @endforelse
        </div>
    </section>
</div>
