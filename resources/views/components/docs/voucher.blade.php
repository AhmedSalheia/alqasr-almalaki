{{-- Receipt voucher (سند قبض), half A4 landscape. $v: number, date, from, amount, method (cash|bank), for,
     booking?, total?, paidBefore?, recorder?, cancelled? --}}
@props(['v'])
@php
    use App\Support\Format; use App\Support\Tafqeet;
    $money = fn ($x) => number_format((float) $x, fmod((float) $x, 1) ? 2 : 0).' ₪';
    $after = isset($v['total']) ? max(0, (float) $v['total'] - (float) ($v['paidBefore'] ?? 0) - (float) $v['amount']) : null;
@endphp
<div {{ $attributes->merge(['class' => 'qdoc a5l']) }} lang="ar">
    <div class="in">
        @include('components.docs.header')
        <div class="titlebar">
            <div class="meta"><div class="k">رقم السند</div><div class="v num">{{ $v['number'] }}</div></div>
            <div class="title"><div class="ar">سند قبض</div><div class="en">RECEIPT VOUCHER</div></div>
            <div class="meta"><div class="k">التاريخ</div><div class="v num">{{ $v['date'] }}</div></div>
        </div>
        <div style="margin-top:14px" class="qf"><div class="k">استلمنا من السيد/ة</div><div class="v">{{ $v['from'] }}</div></div>
        <div class="amount">
            <div class="big"><small>المبلغ</small><b class="num">{{ $money($v['amount']) }}</b></div>
            <div class="words"><small>المبلغ كتابةً</small><div>{{ Tafqeet::shekels($v['amount']) }}</div></div>
        </div>
        <div class="two">
            <div class="qf"><div class="k" style="width:110px">طريقة الدفع</div><div class="v checks">
                <span class="check"><span @class(['box', 'on' => ($v['method'] ?? 'cash') === 'cash'])></span>نقداً</span>
                <span class="check"><span @class(['box', 'on' => ($v['method'] ?? '') === 'bank'])></span>حوالة بنكية</span>
            </div></div>
            <div class="qf"><div class="k" style="width:70px">الحجز</div><div class="v">{{ $v['booking'] ?? '—' }}</div></div>
        </div>
        <div class="qf"><div class="k">وذلك عن</div><div class="v">{{ $v['for'] }}</div></div>
        @isset($v['total'])
            <div class="mini">
                <div><small>إجمالي الحجز</small><b class="num">{{ $money($v['total']) }}</b></div>
                <div><small>المدفوع سابقاً</small><b class="num">{{ $money($v['paidBefore'] ?? 0) }}</b></div>
                <div><small>هذه الدفعة</small><b class="num" style="color:#047857">{{ $money($v['amount']) }}</b></div>
                <div><small>المتبقي</small><b class="num" style="color:{{ $after > 0 ? '#be123c' : '#047857' }}">{{ $money($after) }}</b></div>
            </div>
        @endisset
        <x-docs.signatures :recorder="$v['recorder'] ?? null" :stamp-size="118" />
        <div class="foot"><span>صادر إلكترونياً من نظام تقويم القصر الملكي</span><span class="num" style="font-size:12px">RV · {{ $v['number'] }}</span></div>
    </div>
    @if ($v['cancelled'] ?? false)<div class="cancelled">ملغى</div>@endif
</div>
