@php use App\Support\CardAssets; use App\Support\Venue; $venue = Venue::get(); $address = str_contains($venue['location'], 'فلسطين') ? $venue['location'] : 'فلسطين - '.$venue['location']; @endphp
<div class="frame"></div><div class="frame2"></div><div class="lattice"></div>
<img class="wm" src="{{ CardAssets::logo() }}" alt="">
<div class="head">
    <img class="logo" src="{{ CardAssets::logo() }}" alt="">
    <div class="brand"><div class="ar">صالة القصر الملكي</div><div class="en">AL QASR AL MALAKI</div></div>
    <div class="contact">
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ $address }}</div>
        <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg><span class="num" style="font-size:16px">{{ $venue['phone'] }}</span></div>
    </div>
</div>
<div class="rule"><i></i><svg width="12" height="12" viewBox="0 0 12 12"><path d="M6 0l2 4 4 2-4 2-2 4-2-4-4-2 4-2z" fill="#e09a15"/></svg><i></i></div>
