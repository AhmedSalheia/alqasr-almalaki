<div class="space-y-4"
     x-data="docExporter({ pdfUrl: @js(route('exports.pdf')), xlsxUrl: @js(route('exports.sample-xlsx')), pingUrl: @js(route('exports.ping')), fontsUrl: @js(route('card.fonts')), logUrl: @js(route('client-log')) })">
    <x-docs.styles />
    <div>
        <h1 class="font-display text-[24px] font-bold gold-text">تجربة التصدير</h1>
        <p class="text-[13px] text-ink-soft">نسخة تجريبية: سند قبض وفاتورة PDF وتقرير Excel ببيانات مثال. لا يُحفظ شيء في الحجوزات.</p>
    </div>

    {{-- What this phone's PHP can do --}}
    <section class="panel p-5">
        <h2 class="field-label"><x-icon name="smartphone" class="size-4 text-accent" />إمكانيات الجهاز</h2>
        <div @class(['mb-2 rounded-xl px-3 py-2 text-[13px] font-bold', 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' => $diag['runtime'] === 'phone', 'bg-gold-500/15 text-gold-800 dark:text-gold-200' => $diag['runtime'] !== 'phone'])>
            @if ($diag['runtime'] === 'phone')
                يعمل داخل التطبيق على الهاتف — هذه إمكانيات الهاتف نفسه.
            @elseif ($diag['runtime'] === 'jump')
                وضع Jump: PHP يعمل على الكمبيوتر ({{ $diag['os'] }})، لذلك هذه إمكانيات الكمبيوتر. الحفظ في التنزيلات يحتاج نسخة التطبيق المبنية (Jump لا يحتوي إضافات التطبيق)، وسيُستخدم زر المشاركة بدلاً منه.
            @else
                متصفح عادي ({{ $diag['os'] }}).
            @endif
        </div>
        <div class="text-[13px] text-ink-soft">PHP <span class="font-latin font-bold text-ink">{{ $diag['php'] }}</span> · memory {{ $diag['memory_limit'] }} · post {{ $diag['post_max_size'] }} · upload {{ $diag['upload_max_filesize'] }} · {{ $diag['writable'] ? 'التخزين متاح' : 'التخزين غير متاح!' }}</div>
        <div class="mt-3 flex flex-wrap gap-1.5" dir="ltr">
            @foreach ($diag['extensions'] as $ext => $on)
                <span @class(['chip', 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' => $on, 'bg-rose-500/10 text-rose-700 dark:text-rose-300' => ! $on])>{{ $on ? '✓' : '✗' }} {{ $ext }}</span>
            @endforeach
        </div>
    </section>

    {{-- Actions --}}
    <section class="panel space-y-3 p-5">
        <h2 class="field-label"><x-icon name="download" class="size-4 text-accent" />التصدير</h2>
        @foreach ([['voucher', 'سند قبض (PDF نصف A4)'], ['invoice', 'فاتورة (PDF A4)'], ['both', 'الاثنان في ملف PDF واحد (صفحتان)']] as [$key, $label])
            <div class="flex items-center gap-2">
                <div class="min-w-0 flex-1 text-[14px] font-bold text-ink">{{ $label }}</div>
                <button class="btn-gold px-3 py-2 text-[13px]" :disabled="busy" @click="exportPdf('{{ $key }}', 'save')"><x-icon name="download" class="size-4" />حفظ</button>
                <button class="btn-outline px-3 py-2 text-[13px]" :disabled="busy" @click="exportPdf('{{ $key }}', 'share')"><x-icon name="share" class="size-4" />مشاركة</button>
            </div>
        @endforeach
        <div class="flex items-center gap-2">
            <div class="min-w-0 flex-1 text-[14px] font-bold text-ink">تقرير مالي (Excel)</div>
            <button class="btn-gold px-3 py-2 text-[13px]" :disabled="busy" @click="exportXlsx('save')"><x-icon name="download" class="size-4" />حفظ</button>
            <button class="btn-outline px-3 py-2 text-[13px]" :disabled="busy" @click="exportXlsx('share')"><x-icon name="share" class="size-4" />مشاركة</button>
        </div>
        <button class="btn-outline w-full py-2 text-[13px]" :disabled="busy" @click="ping()"><x-icon name="refresh" class="size-4" />فحص الاتصال</button>
        <div x-show="busy" class="text-[13px] font-bold text-accent">جارٍ التصدير…</div>
        <ol class="space-y-1 font-latin text-[12px] text-ink-soft" dir="ltr" x-show="log.length">
            <template x-for="(line, i) in log" :key="i"><li x-text="line" :class="line.startsWith('✗') ? 'text-rose-600' : ''"></li></template>
        </ol>
    </section>

    {{-- Previews (these exact pages are drawn into the PDF) --}}
    <section class="space-y-3">
        <h2 class="font-display text-[18px] font-bold text-ink">المعاينة</h2>
        <div x-data="fitScale(1123)" class="w-full overflow-hidden rounded-2xl border border-line" dir="ltr">
            <div :style="`height:${794 * scale}px`"><div class="origin-top-left" :style="`transform:scale(${scale});width:1123px`">
                <x-docs.voucher id="doc-voucher" :v="$voucher" />
            </div></div>
        </div>
        <div x-data="fitScale(794)" class="w-full overflow-hidden rounded-2xl border border-line" dir="ltr">
            <div :style="`height:${1123 * scale}px`"><div class="origin-top-left" :style="`transform:scale(${scale});width:794px`">
                <x-docs.invoice id="doc-invoice" :inv="$invoice" />
            </div></div>
        </div>
    </section>

    <section class="panel p-5">
        <h2 class="field-label">المبلغ كتابةً (فحص)</h2>
        <dl class="space-y-1 text-[13px]">
            @foreach ($words as $n => $w)
                <div class="flex gap-3"><dt class="w-20 shrink-0 font-latin font-bold" dir="ltr">{{ $n }}</dt><dd>{{ $w }}</dd></div>
            @endforeach
        </dl>
    </section>
</div>
