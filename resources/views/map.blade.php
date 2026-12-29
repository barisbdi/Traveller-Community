<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Gezdiğin illeri ve ülkeleri haritada boya, anılarını not al.">
    @if ($profile)
        <title>{{ '@'.$profile }} · {{ config('app.name') }}</title>
        {{-- Üyenin sayfası bağlantıyla açılır, arama sonuçlarında çıkmaz. --}}
        <meta name="robots" content="noindex">
    @else
        <title>{{ config('app.name') }}: gezdiğin yerleri haritada boya</title>
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    @endif
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <meta name="theme-color" content="#d4d9ec">
    {{-- Bağlantı WhatsApp gibi yerlerde paylaşılınca görünen önizleme --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $profile ? '@'.$profile.' gezi profili' : 'Gezdiğin yerleri haritada boya' }}">
    <meta property="og:description" content="{{ $profile ? 'Gittiği yerleri ve tavsiyelerini gör.' : '81 il ve 198 ülke. Gittiğin yerleri işaretle, anılarını not al.' }}">
    <meta property="og:url" content="{{ rtrim(config('app.url'), '/') }}/{{ $profile ? '@'.$profile : '' }}">
    <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/onizleme.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><path d='M16 2a10 10 0 0 0-10 10c0 7 10 18 10 18s10-11 10-18A10 10 0 0 0 16 2Z' fill='%23e2583e'/><circle cx='16' cy='12' r='4' fill='white'/></svg>">
    {{-- Tema ilk boyamadan önce uygulanır ki sayfa açılışında renk zıplaması olmasın. --}}
    <script>
        (() => {
            let theme = null;
            try { theme = localStorage.getItem('rotam.theme'); } catch {}
            theme ??= matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;

            // Açılış efekti: sayfa her açıldığında; doğrudan giriş veya il bağlantısında oynatılmaz.
            try {
                if (location.pathname === '/' && !location.search
                    && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.dataset.intro = '';
                    // Bir şey ters giderse harita gizli kalmasın.
                    setTimeout(() => document.documentElement.removeAttribute('data-intro'), 9000);
                }
            } catch {}
        })();
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="application/json" id="app-data">
        {!! json_encode([
            'authenticated' => auth()->check(),
            'userId' => auth()->id(),
            'user' => auth()->user()?->only('name', 'email', 'username', 'is_admin'),
            'reviews' => $reviews,
            'newDecisions' => $newDecisions,
            'advised' => $advised->implode(' '),
            'brand' => config('app.name'),
            // Paylaşılan resme yazılacak adres; yerel denemede kimse açamayacağı için boş kalır.
            'site' => Str::contains(config('app.url'), ['localhost', '127.0.0.1', '.test']) ? null : rtrim(config('app.url'), '/'),
            'authMode' => $authMode,
            'profile' => $profile,
            'reset' => $reset,
            'mapColor' => $mapColor,
            'states' => $states,
            'names' => $places->pluck('name', 'plate_code'),
            'palette' => config('rotam.palette'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT) !!}
    </script>
</head>
<body
    x-data="rotam"
    :class="{ 'drawer-open': active }"
    @keydown.escape.window="onEscape()"
>
    <main>
        <h1 class="sr-only">{{ config('app.name') }}: gezi haritası</h1>
        <canvas class="globe" x-ref="globe" aria-hidden="true"></canvas>
        {{-- Kürenin odaklandığı alan: üst çubuğun ve açık panelin dışında kalan yer. --}}
        <div class="map-stage" x-ref="stage"></div>

        {{-- Küre canvas'a çizilir; klavye ve ekran okuyucu il ve ülkelere bu düğmelerle ulaşır. --}}
        <ul class="sr-only" aria-label="İller, ülkeler ve bölgeler">
            @foreach ($places->where('type', '!=', App\Models\Province::REGION) as $place)
                <li><button type="button" data-plate-code="{{ $place->plate_code }}" :aria-pressed="stateOf('{{ $place->plate_code }}').is_visited"
                    @click="select('{{ $place->plate_code }}')" @blur="blurPlace()"
                    @focus="$el.matches(':focus-visible') && focusPlace('{{ $place->plate_code }}')">{{ $place->name }}</button></li>
            @endforeach
            <template x-for="plate in shownRegions" :key="plate">
                <li><button type="button" :data-plate-code="plate" :aria-pressed="stateOf(plate).is_visited" @click="select(plate)"
                    @blur="blurPlace()" @focus="$el.matches(':focus-visible') && focusPlace(plate)" x-text="placeName(plate)"></button></li>
            </template>
        </ul>
    </main>

    @include('partials.hud')

    <div class="tooltip" x-show="tip.show" x-cloak :style="`transform: translate(${tip.x}px, ${tip.y}px)`" aria-hidden="true">
        <strong x-text="tip.name"></strong>
        <span x-show="tip.detail" x-text="tip.detail"></span>
    </div>

    @auth
        @include('partials.memory-list')
        @include('partials.share')
        @if (auth()->user()->is_admin)
            @include('partials.review')
        @endif
    @else
        @include('partials.auth-dialog')
    @endauth

    {{-- Tavsiyeleri herkes okuyabilir; işaretleme, anı ve tavsiye yazma üyelere açıktır. --}}
    @include('partials.drawer')
    @include('partials.advice')
    @include('partials.profile')
    @include('partials.notice')
    @include('partials.search')

    <div class="toast" x-show="toastOpen" x-cloak x-transition.opacity x-text="toast" role="status" aria-live="polite"></div>
</body>
</html>
