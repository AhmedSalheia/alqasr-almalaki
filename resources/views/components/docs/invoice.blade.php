{{-- Invoice (فاتورة), A4. $inv: number, date, to, booking?, items [[desc, amount]], discount, paid, vouchers [], cancelled? --}}
@props(['inv'])
@php
    use App\Support\Tafqeet;
    $fmt = fn ($x) => number_format((float) $x, 2);
    $sub = array_sum(array_map(fn ($i) => (float) $i[1], $inv['items']));
    $total = max(0, $sub - (float) ($inv['discount'] ?? 0));
    $paid = (float) ($inv['paid'] ?? 0);
@endphp
<div {{ $attributes->merge(['class' => 'qdoc a4']) }} lang="ar">
    <div class="in">
        @include('components.docs.header')
        <div class="titlebar">
            <div class="meta"><div class="k">رقم الفاتورة</div><div class="v num">{{ $inv['number'] }}</div></div>
            <div class="title"><div class="ar">فاتورة</div><div class="en">INVOICE</div></div>
            <div class="meta"><div class="k">التاريخ</div><div class="v num">{{ $inv['date'] }}</div></div>
        </div>
        <div style="margin-top:18px">
            <div class="qf"><div class="k">إلى السادة</div><div class="v">{{ $inv['to'] }}</div></div>
            @if (! empty($inv['booking']))<div class="qf"><div class="k">الحجز</div><div class="v">{{ $inv['booking'] }}</div></div>@endif
        </div>
        <table>
            <tr><th class="n">م</th><th>البيان / الوصف</th><th class="amt">المبلغ (₪)</th></tr>
            @foreach ($inv['items'] as $i => [$desc, $amount])
                <tr><td class="n num">{{ $i + 1 }}</td><td>{{ $desc }}</td><td class="amt"><span class="num">{{ $fmt($amount) }}</span></td></tr>
            @endforeach
        </table>
        <div class="totals">
            <div class="words"><small>الإجمالي كتابةً</small><div>{{ Tafqeet::shekels($total) }}</div>
                <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
                    @if ($paid >= $total && $total > 0)
                        <span class="pill" style="background:#d1fae5;color:#047857">مدفوعة بالكامل</span>
                    @elseif ($paid > 0)
                        <span class="pill" style="background:#fbf3e0;color:#9a5f0d">المدفوع <span class="num">{{ $fmt($paid) }}</span> · المتبقي <span class="num">{{ $fmt($total - $paid) }}</span></span>
                    @else
                        <span class="pill" style="background:#ffe4e6;color:#be123c">غير مدفوعة</span>
                    @endif
                    @if (! empty($inv['vouchers']))<span class="pill" style="background:#fbf3e0;color:#9a5f0d">سندات القبض: <span class="num">{{ implode('، ', $inv['vouchers']) }}</span></span>@endif
                </div>
            </div>
            <div class="sum">
                <div><span>المجموع</span><b class="num">{{ $fmt($sub) }}</b></div>
                <div><span>الخصم</span><b class="num">{{ $fmt($inv['discount'] ?? 0) }}</b></div>
                <div class="grand"><span>الإجمالي المستحق</span><b class="num">{{ $fmt($total) }} ₪</b></div>
            </div>
        </div>
        <x-docs.signatures />
        <div class="foot"><span>صادر إلكترونياً من نظام تقويم القصر الملكي</span><span class="num" style="font-size:12px">INV · {{ $inv['number'] }}</span></div>
    </div>
    @if ($inv['cancelled'] ?? false)<div class="cancelled">ملغاة</div>@endif
</div>
