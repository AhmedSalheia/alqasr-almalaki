@php use App\Support\Format; @endphp
<div class="space-y-4"
     x-data="docExporter({ pdfUrl: @js(route('exports.pdf')), xlsxUrl: @js(route('exports.report-xlsx', ['from' => $report->from->toDateString(), 'to' => $report->to->toDateString()])),
                           fontsUrl: @js(route('card.fonts')), logUrl: @js(route('client-log')),
                           docs: { report: @js($pageIds) }, names: { report: @js($fileName) }, xlsxName: @js($fileName),
                           messages: @js(['saved' => __('finance.saved_downloads'), 'share' => __('finance.shared'), 'browser' => __('finance.downloaded'), 'failed' => __('finance.export_failed')]) })">
    <x-docs.styles />
    <div>
        <h1 class="font-display text-[24px] font-bold gold-text">{{ __('finance.reports') }}</h1>
        <p class="text-[13px] text-ink-soft"><span class="font-latin" dir="ltr">{{ $report->from->format('d/m/Y') }} — {{ $report->to->format('d/m/Y') }}</span></p>
    </div>

    {{-- period --}}
    <div class="grid grid-cols-4 gap-1.5">
        @foreach (['week', 'month', 'year', 'custom'] as $p)
            <button wire:click="setPeriod('{{ $p }}')" @class(['rounded-2xl border px-2 py-2.5 text-[13px] font-bold transition', 'border-gold-500 bg-gold-500/10 text-accent' => $period === $p, 'border-line text-ink-soft' => $period !== $p])>{{ __('finance.period_'.$p) }}</button>
        @endforeach
    </div>
    @if ($period === 'custom')
        <div class="panel grid grid-cols-2 gap-3 p-4">
            <div><label class="field-label">{{ __('finance.from') }}</label><input type="date" wire:model.live="from" class="field"></div>
            <div><label class="field-label">{{ __('finance.to') }}</label><input type="date" wire:model.live="to" class="field"></div>
        </div>
    @else
        <div class="panel flex items-center justify-between gap-2 p-2.5">
            <button wire:click="previous" class="grid size-11 place-items-center rounded-full border border-line bg-surface text-ink-soft active:scale-95" aria-label="{{ __('calendar.previous') }}"><x-icon name="chevron-left" class="size-5 rtl:rotate-180" /></button>
            <div class="text-center font-display text-[17px] font-bold text-ink" wire:loading.class="opacity-60">
                @if ($period === 'month') {{ Format::monthName($report->from->month) }} <span class="font-latin">{{ $report->from->year }}</span>
                @elseif ($period === 'year') <span class="font-latin">{{ $report->from->year }}</span>
                @else {{ __('finance.week_of', ['from' => Format::shortDate($report->from), 'to' => Format::shortDate($report->to)]) }}
                @endif
            </div>
            <button wire:click="next" class="grid size-11 place-items-center rounded-full border border-line bg-surface text-ink-soft active:scale-95" aria-label="{{ __('calendar.next') }}"><x-icon name="chevron-right" class="size-5 rtl:rotate-180" /></button>
        </div>
    @endif

    {{-- summary --}}
    <div class="grid grid-cols-2 gap-2.5" wire:loading.class="opacity-60">
        <div class="panel p-4">
            <div class="text-[12px] font-bold text-ink-soft">{{ __('finance.booked_income') }}</div>
            <div class="font-latin text-[20px] font-bold text-ink">{{ Format::money($s['booked']) }}</div>
            <div class="text-[11px] text-ink-soft">{{ __('finance.reservations_count') }}: <span class="font-latin font-bold">{{ $s['reservations'] }}</span></div>
        </div>
        <div class="panel p-4">
            <div class="text-[12px] font-bold text-ink-soft">{{ __('finance.collected_income') }}</div>
            <div class="font-latin text-[20px] font-bold text-emerald-600 dark:text-emerald-400">{{ Format::money($s['collected']) }}</div>
            <div class="text-[11px] text-ink-soft">{{ __('finance.vouchers_count') }}: <span class="font-latin font-bold">{{ $s['vouchers'] }}</span></div>
        </div>
        <div class="panel p-4">
            <div class="text-[12px] font-bold text-ink-soft">{{ __('finance.expenses') }}</div>
            <div class="font-latin text-[20px] font-bold text-rose-600 dark:text-rose-300">{{ Format::money($s['expenses']) }}</div>
        </div>
        <div class="panel gold-fill p-4 text-navy-950">
            <div class="text-[12px] font-bold opacity-80">{{ __('finance.net') }}</div>
            <div class="font-latin text-[20px] font-bold">{{ Format::money($s['net']) }}</div>
            <div class="text-[11px] opacity-75">{{ __('finance.net_hint') }}</div>
        </div>
    </div>
    <section class="panel divide-y divide-line text-[14px]">
        @foreach ([['method_cash', $s['cash']], ['method_bank', $s['bank']], ['opening_in_period', $s['opening']], ['outstanding', $s['outstanding']]] as [$k, $v])
            <div class="flex items-center justify-between px-4 py-2.5"><span class="text-ink-soft">{{ __('finance.'.$k) }}</span><span class="font-latin font-bold text-ink">{{ Format::money($v) }}</span></div>
        @endforeach
        @foreach ($s['by_type'] as $type => $row)
            <div class="flex items-center justify-between px-4 py-2.5"><span class="text-ink-soft">{{ __('event.type_'.$type) }} <span class="font-latin">({{ $row['count'] }})</span></span><span class="font-latin font-bold text-ink">{{ Format::money($row['booked']) }}</span></div>
        @endforeach
    </section>

    <section class="panel p-4">
        <h2 class="field-label">{{ __('finance.expenses_by_category') }}</h2>
        @php $max = max(array_merge([1], array_values($s['by_category']))); @endphp
        <div class="space-y-2">
            @forelse ($s['by_category'] as $cat => $sum)
                <div>
                    <div class="flex justify-between text-[13px]"><span class="text-ink">{{ __('finance.categories.'.$cat) }}</span><span class="font-latin font-bold">{{ Format::money($sum) }}</span></div>
                    <div class="mt-1 h-2 rounded-full bg-surface-2"><div class="h-2 rounded-full gold-fill" style="width: {{ max(2, round($sum / $max * 100)) }}%"></div></div>
                </div>
            @empty
                <p class="text-[13px] text-ink-soft">{{ __('finance.none_in_period') }}</p>
            @endforelse
        </div>
    </section>

    {{-- export --}}
    <div class="grid grid-cols-2 gap-3">
        <button class="btn-gold py-3.5" :disabled="busy" @click="exportPdf('report', 'save')"><x-icon name="download" class="size-5" />{{ __('finance.export_pdf') }}</button>
        <button class="btn-outline py-3.5" :disabled="busy" @click="exportXlsx('save')"><x-icon name="grid" class="size-5" />{{ __('finance.export_excel') }}</button>
        <button class="btn-outline col-span-2 py-2.5 text-[13px]" :disabled="busy" @click="exportPdf('report', 'share')"><x-icon name="share" class="size-4" />{{ __('finance.share_pdf') }}</button>
    </div>
    <p x-show="busy" x-cloak class="text-center text-[13px] font-bold text-accent">{{ __('finance.exporting') }}</p>

    {{-- The exact A4 pages drawn into the PDF (kept off screen). --}}
    <div aria-hidden="true" style="position:fixed;top:0;left:-20000px;width:794px;pointer-events:none" dir="ltr">
        <x-docs.report :s="$s" :pages="$pages" />
    </div>
</div>
