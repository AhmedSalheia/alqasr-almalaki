@php use App\Support\Format; @endphp
<div class="space-y-4"
     x-data="docExporter({ pdfUrl: @js(route('exports.pdf')), fontsUrl: @js(route('card.fonts')), logUrl: @js(route('client-log')),
                           docs: { voucher: [['doc-voucher', 'A5-landscape']] }, names: { voucher: @js($fileName) },
                           messages: @js(['saved' => __('finance.saved_downloads'), 'share' => __('finance.shared'), 'browser' => __('finance.downloaded'), 'failed' => __('finance.export_failed')]) })">
    <x-docs.styles />
    <div class="text-center">
        <div class="text-[12px] font-bold tracking-wide text-accent">{{ __('finance.voucher') }}</div>
        <h1 class="mt-1 font-latin text-[30px] font-bold leading-tight text-ink" dir="ltr">{{ $payment->number ?? '—' }}</h1>
        <div class="font-latin text-[20px] font-bold text-emerald-600 dark:text-emerald-400">{{ Format::money($payment->amount) }}</div>
        <div class="mt-2 flex flex-wrap justify-center gap-2">
            @if ($payment->cancelled)
                <span class="chip bg-rose-500/12 text-rose-700 dark:text-rose-300">{{ __('finance.cancelled') }} · {{ __('finance.cancelled_by', ['name' => $payment->cancelled_by_name]) }}</span>
            @endif
            @if (! $payment->number)
                <span class="chip bg-gold-500/15 text-gold-700 dark:text-gold-300"><x-icon name="hourglass" class="size-3.5" />{{ __('finance.number_pending') }}</span>
            @endif
            @if ($payment->sync_status === 'pending')
                <span class="chip bg-gold-500/15 text-gold-700 dark:text-gold-300"><x-icon name="cloud-up" class="size-3.5" />{{ __('event.pending_sync') }}</span>
            @endif
        </div>
        @if ($payment->cancelled && $payment->cancel_reason)
            <p class="mt-2 text-[13px] text-ink-soft">{{ __('finance.cancel_reason') }}: {{ $payment->cancel_reason }}</p>
        @endif
    </div>

    <div x-data="fitScale(1123)" class="w-full overflow-hidden rounded-2xl border border-line shadow-sm" dir="ltr">
        <div :style="`height:${794 * scale}px`"><div class="origin-top-left" :style="`transform:scale(${scale});width:1123px`">
            <x-docs.voucher id="doc-voucher" :v="$v" />
        </div></div>
    </div>

    @if ($payment->number)
        <div class="grid grid-cols-2 gap-3">
            <button class="btn-gold py-3.5" :disabled="busy" @click="exportPdf('voucher', 'save')"><x-icon name="download" class="size-5" />{{ __('finance.save_pdf') }}</button>
            <button class="btn-outline py-3.5" :disabled="busy" @click="exportPdf('voucher', 'share')"><x-icon name="share" class="size-5" />{{ __('finance.share_pdf') }}</button>
        </div>
        <p x-show="busy" x-cloak class="text-center text-[13px] font-bold text-accent">{{ __('finance.exporting') }}</p>
    @else
        <p class="panel p-4 text-center text-[13px] text-ink-soft">{{ __('finance.number_pending_hint') }}</p>
    @endif

    @if ($isAdmin && ! $payment->cancelled)
        @if (! $confirmingCancel)
            <button wire:click="$set('confirmingCancel', true)" class="btn-danger w-full py-3"><x-icon name="x" class="size-5" />{{ __('finance.cancel_voucher') }}</button>
        @else
            <form wire:submit="cancel" class="panel space-y-3 p-5 animate-rise">
                <p class="text-[14px] text-ink">{{ __('finance.cancel_confirm') }}</p>
                <input type="text" wire:model="cancelReason" class="field" placeholder="{{ __('finance.cancel_reason') }}">
                @error('cancelReason') <p class="field-error">{{ $message }}</p> @enderror
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('confirmingCancel', false)" class="btn-outline py-2.5">{{ __('app.cancel') }}</button>
                    <button class="btn-danger py-2.5">{{ __('finance.cancel_voucher') }}</button>
                </div>
            </form>
        @endif
    @endif
</div>
