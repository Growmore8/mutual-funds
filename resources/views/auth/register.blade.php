<!DOCTYPE html>
<html lang="en" class="h-full dark">
@php $appName = \App\Models\Setting::get('app_name', 'GrowCapital'); $brandV = \App\Models\Setting::get('brand_v', '1'); $hero = \App\Models\Setting::get('login_hero_path'); @endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign up · {{ $appName }}</title>
    <link rel="icon" href="/logo.png?v={{ $brandV }}" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .auth-hero{background:radial-gradient(1200px 500px at 20% -10%,rgba(37,99,235,.35),transparent 55%),radial-gradient(900px 500px at 90% 110%,rgba(16,185,129,.3),transparent 55%),linear-gradient(160deg,#0b1224,#070b16)}
        /* Inputs: dark glass on mobile (over the photo) → light on the desktop card (same as login) */
        .ginput{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#fff}
        .ginput::placeholder{color:#9aa3b2}
        .ginput:focus{border-color:#10b981;box-shadow:0 0 0 2px rgba(16,185,129,.25)}
        select.ginput option{background:#0b1224;color:#e5e7eb}
        @media (min-width:1024px){
            .ginput{background:#f8fafc;border-color:#e5e7eb;color:#111827}
            .ginput::placeholder{color:#9ca3af}
            .ginput:focus{background:#fff}
            select.ginput option{background:#fff;color:#111827}
        }
    </style>
</head>
<body class="h-full bg-[#070b16] text-gray-200">

{{-- MOBILE: full-bleed faded brand photo behind the form --}}
@if($hero)
<div class="lg:hidden fixed inset-0" style="z-index:0;background-image:linear-gradient(to bottom,rgba(7,11,22,.80) 0%,rgba(7,11,22,.62) 32%,rgba(7,11,22,.90) 68%,rgba(7,11,22,1) 100%),url('{{ $hero }}?v={{ $brandV }}');background-size:cover;background-position:68% 26%;background-repeat:no-repeat"></div>
@endif

<div class="relative z-10 flex items-center justify-center lg:p-8 {{ $hero ? '' : 'auth-hero' }}" style="min-height:100vh;min-height:100dvh">
    <div class="w-full lg:max-w-4xl lg:grid lg:grid-cols-2 lg:bg-white lg:rounded-3xl lg:shadow-2xl lg:overflow-hidden">

        {{-- FORM COLUMN --}}
        <div class="flex flex-col justify-end lg:justify-center min-h-screen lg:min-h-0 lg:py-8">
            <div class="w-full max-w-sm mx-auto px-6 lg:px-8 pt-32 lg:pt-0 relative z-10 text-center lg:text-left" style="padding-bottom:max(2rem,env(safe-area-inset-bottom))">
                <div class="flex items-center justify-center lg:justify-start gap-2 mb-5">
                    <img src="/logo.png?v={{ $brandV }}" class="w-9 h-9" onerror="this.style.display='none'">
                    <span class="leading-tight text-left">
                        <span class="block text-2xl lg:text-xl font-extrabold tracking-wide text-white lg:text-[#0a1730]">{{ $appName }}</span>
                        @if (stripos($appName, 'growthcapital') === false)
                            <span class="block text-[11px] text-gray-300 lg:text-gray-500">formerly GrowthCapital</span>
                        @endif
                    </span>
                </div>

                <h1 class="text-3xl lg:text-2xl font-extrabold text-white lg:text-[#0a1730] leading-tight drop-shadow lg:drop-shadow-none">Create your account</h1>
                <p class="text-sm text-gray-200 lg:text-gray-500 mt-2 mb-6 lg:mb-4 drop-shadow lg:drop-shadow-none">It only takes a minute.</p>

                @if ($errors->any())
                    <div class="mb-4 bg-red-500/10 border border-red-500/30 text-red-300 lg:text-red-700 lg:bg-red-50 lg:border-red-200 text-sm rounded-lg p-3 text-left">{{ $errors->first() }}</div>
                @endif

                <a href="{{ route('oauth.redirect', 'google') }}" class="w-full flex items-center justify-center gap-2 py-3 lg:py-2.5 rounded-xl border border-white/15 lg:border-gray-300 hover:bg-white/5 lg:hover:bg-gray-50 text-sm font-medium text-gray-200 lg:text-gray-700">
                    <i class="fa-brands fa-google text-[#ea4335]"></i> Sign up with Google
                </a>
                <div class="relative my-5 lg:my-3 text-center"><span class="text-xs text-gray-400 lg:text-gray-500 bg-transparent lg:bg-white px-2 relative z-10">Or with email</span><div class="absolute inset-x-0 top-1/2 border-t border-white/10 lg:border-gray-200"></div></div>

                <form method="POST" action="{{ route('register') }}" class="space-y-3 text-left">
                    @csrf
                    <input type="hidden" name="ref" value="{{ $ref ?? request('ref') }}">
                    @if (!empty($ref))
                        <div class="text-xs bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 lg:text-emerald-700 lg:bg-emerald-50 lg:border-emerald-200 rounded-lg p-2.5"><i class="fa-solid fa-gift"></i> Joining with referral code <strong>{{ $ref }}</strong>.</div>
                    @endif

                    <input name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Full name (as per ID)" class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none">
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="Email" class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none">

                    <div class="space-y-3 lg:space-y-0 lg:grid lg:grid-cols-2 lg:gap-3">
                        <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="Phone (+44 …)" class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none">
                        <x-country-select name="country" :value="old('country')" :required="true" class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none !mt-0" />
                    </div>

                    <select name="account_type_id" required class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none">
                        <option value="">Select a plan…</option>
                        @foreach ($accountTypes as $t)
                            <option value="{{ $t->id }}" @selected(old('account_type_id') == $t->id)>{{ $t->name }} — min ${{ number_format((float)$t->min_deposit) }}</option>
                        @endforeach
                    </select>

                    <div class="space-y-3 lg:space-y-0 lg:grid lg:grid-cols-2 lg:gap-3">
                        <div class="relative" x-data="{ show:false }">
                            <input :type="show?'text':'password'" name="password" required autocomplete="new-password" placeholder="Password" class="ginput w-full px-4 pr-11 py-3 lg:py-2.5 rounded-xl outline-none">
                            <button type="button" @click="show=!show" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"><i class="fa-solid" :class="show?'fa-eye-slash':'fa-eye'"></i></button>
                        </div>
                        <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm password" class="ginput w-full px-4 py-3 lg:py-2.5 rounded-xl outline-none">
                    </div>

                    <button class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-3 lg:py-2.5 rounded-xl transition mt-2">Create account</button>
                </form>

                <p class="text-center text-sm text-gray-400 lg:text-gray-500 mt-6 lg:mt-4">Already have an account? <a href="{{ route('login') }}" class="text-emerald-400 lg:text-emerald-600 font-semibold">Log in</a></p>
            </div>
        </div>

        {{-- BRAND IMAGE COLUMN (desktop only) — same as login --}}
        <div class="hidden lg:block relative m-3 rounded-2xl overflow-hidden"
             @if($hero) style="background-image:url('{{ $hero }}?v={{ $brandV }}');background-size:cover;background-position:68% center" @else style="background:linear-gradient(150deg,#0b3b32,#0a1730)" @endif>
            <div class="absolute inset-0" style="background:linear-gradient(to top,rgba(7,11,22,.45),rgba(7,11,22,0) 55%)"></div>
            <div class="absolute bottom-8 left-8 right-8 text-white">
                <h2 class="text-2xl font-extrabold leading-tight">Invest together.<br>Earn together.</h2>
                <p class="text-sm text-gray-200/90 mt-2">Professionally managed pool · daily profit share.</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
