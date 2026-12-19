{{-- Financial report as A4 pages (ids: report-page-1, -2, …). $s = FinanceReport::summary(), $pages = ReportWorkbook::pages(). --}}
@props(['s', 'pages'])
@php
    $fmt = fn ($v) => number_format((float) $v, 2);
    $total = 1 + count(array_filter($pages));
    $maxCat = max(array_merge([1], array_values($s['by_category'])));
    $period = \Carbon\Carbon::parse($s['from'])->format('d/m/Y').' — '.\Carbon\Carbon::parse($s['to'])->format('d/m/Y');
@endphp
<div {{ $attributes }}>
    {{-- page 1: summary --}}
    <div id="report-page-1" class="qdoc a4" lang="ar" style="margin-bottom:24px">
        <div class="in">
            @include('components.docs.header')
            <div class="titlebar">
                <div class="meta"><div class="k">{{ __('finance.period') }}</div><div class="v num" style="font-size:15px">{{ $period }}</div></div>
                <div class="title"><div class="ar">{{ __('finance.report') }}</div><div class="en">FINANCIAL REPORT</div></div>
                <div class="meta"><div class="k">{{ __('finance.reservations_count') }}</div><div class="v num">{{ $s['reservations'] }}</div></div>
            </div>
            <div class="tiles">
                <div class="tile"><small>{{ __('finance.booked_income') }}</small><b class="num">{{ $fmt($s['booked']) }} ₪</b><i>{{ __('finance.booked_hint') }}</i></div>
                <div class="tile"><small>{{ __('finance.collected_income') }}</small><b class="num" style="color:#047857">{{ $fmt($s['collected']) }} ₪</b>
                    <i>{{ __('finance.method_cash') }} <span class="num">{{ $fmt($s['cash']) }}</span> · {{ __('finance.method_bank') }} <span class="num">{{ $fmt($s['bank']) }}</span> · {{ __('finance.opening_in_period') }} <span class="num">{{ $fmt($s['opening']) }}</span></i></div>
                <div class="tile"><small>{{ __('finance.expenses') }}</small><b class="num" style="color:#be123c">{{ $fmt($s['expenses']) }} ₪</b><i>{{ __('finance.vouchers_count') }}: <span class="num">{{ $s['vouchers'] }}</span></i></div>
                <div class="tile dark"><small>{{ __('finance.net') }}</small><b class="num">{{ $fmt($s['net']) }} ₪</b><i>{{ __('finance.net_hint') }}</i></div>
            </div>
            <div class="tile" style="margin-top:12px"><small>{{ __('finance.outstanding') }}</small><b class="num" style="font-size:20px">{{ $fmt($s['outstanding']) }} ₪</b>
                <i>@foreach ($s['by_type'] as $type => $row){{ __('event.type_'.$type) }} (<span class="num">{{ $row['count'] }}</span>): <span class="num">{{ $fmt($row['booked']) }}</span> ₪@if (! $loop->last) · @endif @endforeach</i></div>

            <div class="sec">{{ __('finance.expenses_by_category') }}</div>
            <div class="bars">
                @forelse ($s['by_category'] as $cat => $sum)
                    <div><span>{{ __('finance.categories.'.$cat) }}</span><span class="b" style="width:{{ max(2, round($sum / $maxCat * 100)) }}%"></span><span class="num" style="text-align:left">{{ $fmt($sum) }} ₪</span></div>
                @empty
                    <div style="display:block;color:#4a5a72">{{ __('finance.none_in_period') }}</div>
                @endforelse
            </div>

            <div class="sign" style="margin-top:auto"><div class="pageno">{{ __('finance.generated_at', ['date' => now()->format('d/m/Y H:i')]) }}</div><div></div></div>
            <div class="foot"><span>صادر إلكترونياً من نظام تقويم القصر الملكي</span><span class="pageno">{{ __('finance.page_of', ['page' => 1, 'pages' => $total]) }}</span></div>
        </div>
    </div>

    {{-- next pages: the lists --}}
    @foreach (array_values(array_filter($pages)) as $i => $blocks)
        <div id="report-page-{{ $i + 2 }}" class="qdoc a4" lang="ar" style="margin-bottom:24px">
            <div class="in">
                @include('components.docs.header')
                @foreach ($blocks as $block)
                    <div class="sec">{{ $block['title'] }}</div>
                    <table class="rep">
                        <tr>@foreach ($block['cols'] as $c)<th @class(['amt' => $loop->last])>{{ $c }}</th>@endforeach</tr>
                        @forelse ($block['rows'] as $row)
                            <tr>@foreach ($row as $j => $cell)<td @class(['amt' => $loop->last])>@if ($j === 0 || $loop->last || is_numeric(str_replace([',', '.'], '', $cell)))<span class="num">{{ $cell }}</span>@else{{ $cell }}@endif</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($block['cols']) }}" style="color:#4a5a72">{{ __('finance.none_in_period') }}</td></tr>
                        @endforelse
                    </table>
                @endforeach
                <div class="foot" style="margin-top:auto"><span>{{ __('finance.report') }} · {{ $period }}</span><span class="pageno">{{ __('finance.page_of', ['page' => $i + 2, 'pages' => $total]) }}</span></div>
            </div>
        </div>
    @endforeach
</div>
