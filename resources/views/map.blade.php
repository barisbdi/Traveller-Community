<!DOCTYPE html>
<html lang="tr">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Türkiye'yi ve dünyayı gezenlerin harita üzerinde buluştuğu gezgin sitesi. Gittiğin yerleri işaretle, tavsiyeleri oku.">
    @if ($profile)
        <title>{{ '@'.$profile }} · {{ config('app.name') }}</title>
        {{-- Üyenin sayfası bağlantıyla açılır, arama sonuçlarında çıkmaz. --}}
        <meta name="robots" content="noindex">
    @else
        <title>{{ config('app.name') }}: gezginlerin haritası ve tavsiyeleri</title>
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    @endif
    {{-- Bağlantı WhatsApp gibi yerlerde paylaşılınca görünen önizleme --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $profile ? '@'.$profile.' gezi profili' : 'Gezginlerin haritası ve tavsiyeleri' }}">
    <meta property="og:description" content="{{ $profile ? 'Gittiği yerleri ve tavsiyelerini gör.' : '81 il ve 198 ülke. Gittiğin yerleri işaretle, gezginlerin tavsiyelerini oku.' }}">
    <meta property="og:url" content="{{ rtrim(config('app.url'), '/') }}/{{ $profile ? '@'.$profile : '' }}">
    <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/onizleme.png">
    <meta name="twitter:card" content="summary_large_image">
    @include('partials.head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="application/json" id="app-data">
        {!! json_encode([
            'authenticated' => auth()->check(),
            'userId' => auth()->id(),
            'user' => auth()->check() ? [...auth()->user()->only('name', 'email', 'username', 'is_admin'), 'photo' => auth()->user()->photoUrl()] : null,
            'unreadMessages' => $unreadMessages,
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
    @include('partials.site-header', ['interactive' => true])

    <main>
        <h1 class="sr-only">{{ config('app.name') }}: gezginlerin haritası</h1>
        <section id="dunya" class="globe-section" aria-label="Etkileşimli dünya haritası">
            <div class="hero" x-ref="hero">
                <span class="meteor" aria-hidden="true"></span><span class="meteor" aria-hidden="true"></span><span class="meteor" aria-hidden="true"></span>
                <canvas class="globe" x-ref="globe" aria-hidden="true"></canvas>
                {{-- Kürenin odaklandığı alan: düğmelerin ve panelin dışında kalan yer --}}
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

                @include('partials.hud')
                @auth
                    @include('partials.memory-list')
                @endauth
                @include('partials.drawer')
                @include('partials.notice')
            </div>
            @include('partials.home-preview')
        </section>

        @include('partials.home-advice')
        @include('partials.home-community')
    </main>

    @include('partials.site-footer', ['interactive' => true])

    <div class="tooltip" x-show="tip.show" x-cloak :style="`transform: translate(${tip.x}px, ${tip.y}px)`" aria-hidden="true">
        <strong x-text="tip.name"></strong>
        <span x-show="tip.detail" x-text="tip.detail"></span>
    </div>

    @auth
        @include('partials.share')
        @if (auth()->user()->is_admin)
            @include('partials.review')
        @endif
    @else
        @include('partials.auth-dialog')
    @endauth

    {{-- Tavsiyeleri herkes okuyabilir; işaretleme, anı ve tavsiye yazma üyelere açıktır. --}}
    @include('partials.advice')
    @include('partials.profile')
    @include('partials.search')

    <div class="toast" x-show="toastOpen" x-cloak x-transition.opacity x-text="toast" role="status" aria-live="polite"></div>
</body>
</html>
