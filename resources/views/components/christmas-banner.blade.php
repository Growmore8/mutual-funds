{{-- Christmas season banner on the client home (auto 1 Dec – 6 Jan). Self-styled: no Tailwind rebuild needed. --}}
@php
    $m = now()->month; $d = now()->day;
    $active = $m === 12 || ($m === 1 && $d <= 6);
    $year = $m === 1 ? now()->year : now()->year + 1;
    // The bonus line is only relevant before a client's first approved deposit.
    $firstDeposit = $active && auth()->check()
        && ! \App\Models\Deposit::where('user_id', auth()->id())->where('status', 'approved')->exists();
@endphp
@if ($active)
<style>
.xmb{position:relative;overflow:hidden;border-radius:1.25rem;margin:0 .25rem 1rem;color:#fff;
  background:radial-gradient(70% 130% at 85% 25%,#1f9a60 0%,#0f6340 42%,#06301d 100%);box-shadow:0 12px 30px rgba(6,48,29,.35)}
.xmb::before{content:'';position:absolute;inset:0;pointer-events:none;background:
  radial-gradient(circle at 8% 25%,rgba(255,214,107,.45) 0 2px,transparent 3px),radial-gradient(circle at 40% 80%,rgba(255,255,255,.35) 0 2px,transparent 3px),
  radial-gradient(circle at 62% 18%,rgba(255,214,107,.4) 0 2px,transparent 3px),radial-gradient(circle at 92% 70%,rgba(255,255,255,.3) 0 2px,transparent 3px)}
.xmb__in{position:relative;display:flex;align-items:center;gap:1rem;padding:1rem 1.1rem}
.xmb__icon{flex:0 0 auto;width:3.4rem;height:3.4rem;border-radius:1rem;display:grid;place-items:center;font-size:1.7rem;
  background:linear-gradient(180deg,#ec3a47,#b3141f);box-shadow:inset 0 0 0 2px rgba(246,210,122,.75),0 6px 14px rgba(0,0,0,.25)}
.xmb__icon i{color:#fff3c4;filter:drop-shadow(0 0 8px rgba(255,215,106,.6))}
.xmb__orn{position:absolute;top:0;width:2px;background:#f6d27a;pointer-events:none}
.xmb__orn::after{content:"";position:absolute;left:50%;bottom:-9px;width:14px;height:14px;margin-left:-7px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#fff 0 18%,var(--c) 40%,rgba(0,0,0,.35) 100%)}
@media(max-width:640px){.xmb__orn{display:none}}
.xmb__txt{flex:1;min-width:0}
.xmb__eyebrow{font-size:.68rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#ffd76a}
.xmb__title{font-size:1.05rem;font-weight:800;line-height:1.25;margin-top:.15rem}
.xmb__title b{color:#f6d27a}
.xmb__sub{font-size:.78rem;color:#d7f0e2;margin-top:.2rem}
.xmb__cta{flex:0 0 auto;padding:.6rem 1rem;border-radius:.8rem;font-weight:800;font-size:.85rem;color:#5a0710;white-space:nowrap;
  background:linear-gradient(180deg,#ffe08a,#f2b82f);box-shadow:0 6px 16px rgba(0,0,0,.25)}
.xmb__cta:hover{filter:brightness(1.06)}
.xmb__x{position:absolute;top:.45rem;right:.55rem;width:1.7rem;height:1.7rem;border-radius:999px;color:rgba(255,255,255,.75);font-size:.85rem;z-index:2}
.xmb__x:hover{background:rgba(255,255,255,.15);color:#fff}
.xmb,.xmb *{box-sizing:border-box}
.xmb__snow{position:absolute;left:0;right:0;bottom:0;height:9px;pointer-events:none;opacity:.92;
  background:radial-gradient(circle at 9px 11px,#fff 8px,transparent 8.6px) repeat-x 0 0/18px 11px}
.xmb__in{padding-bottom:1.25rem}
@media(max-width:640px){
  .xmb__in{flex-wrap:wrap;gap:.8rem;padding:.95rem 1rem 1.3rem}
  .xmb__icon{width:2.8rem;height:2.8rem;font-size:1.35rem}
  .xmb__txt{flex:1 1 0;padding-right:1.4rem}
  .xmb__cta{flex:1 1 100%;text-align:center}
}
</style>
<div class="xmb" x-data="{ show: localStorage.getItem('xmas_hide') !== new Date().toDateString() }" x-show="show" x-cloak>
    <span class="xmb__orn" style="left:58%;height:16px;--c:#e8b84a" aria-hidden="true"></span>
    <span class="xmb__orn" style="left:66%;height:26px;--c:#d61f2c" aria-hidden="true"></span>
    <span class="xmb__orn" style="left:73%;height:12px;--c:#cfd8e3" aria-hidden="true"></span>
    <button type="button" class="xmb__x" aria-label="Dismiss" @click="show=false; localStorage.setItem('xmas_hide', new Date().toDateString())">✕</button>
    <div class="xmb__in">
        <div class="xmb__icon" aria-hidden="true"><i class="fa-solid {{ $firstDeposit ? 'fa-gift' : 'fa-tree' }}"></i></div>
        <div class="xmb__txt">
            <div class="xmb__eyebrow"><i class="fa-regular fa-snowflake"></i> Merry Christmas &amp; Happy New Year {{ $year }}</div>
            @if ($firstDeposit)
                <div class="xmb__title">Get a <b>10% Bonus</b> on your first deposit</div>
                <div class="xmb__sub">Our Christmas gift to you — make your first deposit this season. Terms apply.</div>
            @else
                <div class="xmb__title">Season's greetings from <b>GrowCapital</b></div>
                <div class="xmb__sub">Thank you for growing with us this year. Wishing you a joyful season and a prosperous {{ $year }}.</div>
            @endif
        </div>
        @if ($firstDeposit)
            <a href="{{ route('client.deposit.create') }}" class="xmb__cta">Deposit now <i class="fa-solid fa-arrow-right"></i></a>
        @endif
    </div>
    <span class="xmb__snow" aria-hidden="true"></span>
</div>
@endif
