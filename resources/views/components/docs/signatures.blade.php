@props(['recorder' => null, 'stampSize' => 150])
@php use App\Support\CardAssets; @endphp
<div class="sign">
    <div><div class="who">إدارة الصالة</div><img class="sig" src="{{ CardAssets::image('doc-signature.png') }}" alt=""></div>
    @if ($recorder)
        <div style="text-align:center"><div class="who">سجّله</div><div class="name">{{ $recorder }}</div></div>
    @endif
    <div style="text-align:center"><div class="who" style="margin-bottom:4px">الختم</div><img class="stamp" src="{{ CardAssets::image('doc-stamp.png') }}" style="width:{{ $stampSize }}px;height:{{ $stampSize }}px" alt=""></div>
</div>
