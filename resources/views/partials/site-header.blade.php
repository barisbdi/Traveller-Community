{{-- Üst menü. $interactive: ana sayfada giriş ve hesap pencereleri açılır, diğer sayfalarda bağlantı olur. --}}
@php
    $links = [
        ['/', 'Ana Sayfa', request()->is('/')],
        [route('about', absolute: false), 'Hakkımızda', request()->routeIs('about')],
        [route('blog', absolute: false), 'Blog', request()->routeIs('blog*')],
        [route('contact', absolute: false), 'İletişim', request()->routeIs('contact')],
    ];
@endphp
<header class="site-header">
    <div class="site-bar"><div class="site-wide flex h-full items-center justify-between gap-3">
        <div class="flex items-center gap-8">
            @include('partials.brand')
            <nav class="site-nav" aria-label="Ana menü">
                @foreach ($links as [$url, $label, $current])
                    <a href="{{ $url }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        <div class="flex min-w-0 items-center gap-1 sm:gap-2">
            {{-- Topluluk alanı açılana kadar ana sayfadaki tanıtımına götürür. --}}
            <a @class(['btn btn-join', 'max-lg:hidden' => auth()->check(), 'md:max-lg:hidden' => auth()->guest()]) href="/#topluluk">Topluluğa Katıl</a>
            @auth
                @if ($interactive)
                    @include('partials.user-menu')
                @else
                    <a class="btn btn-quiet" href="/">Haritam</a>
                @endif
            @elseif ($interactive)
                <button type="button" class="btn btn-quiet max-md:hidden" @click="openAuth('login')">Giriş Yap</button>
                <button type="button" class="btn btn-primary max-sm:hidden" @click="openAuth('register')">Kayıt Ol</button>
            @else
                <a class="btn btn-quiet max-md:hidden" href="{{ route('login', absolute: false) }}">Giriş Yap</a>
                <a class="btn btn-primary max-sm:hidden" href="{{ route('register', absolute: false) }}">Kayıt Ol</a>
            @endauth

            <button type="button" class="btn btn-quiet theme-btn" aria-label="Açık veya koyu temaya geç" title="Açık / koyu tema"
                @if ($interactive) @click="dark = !dark" @else onclick="switchTheme()" @endif>
                <svg class="icon theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" /></svg>
                <svg class="icon theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2.5v2m0 15v2M2.5 12h2m15 0h2M5.3 5.3l1.4 1.4m10.6 10.6 1.4 1.4m0-13.4-1.4 1.4M6.7 17.3l-1.4 1.4" /></svg>
            </button>

            <details class="site-menu" @if ($interactive) @click.outside="$el.open = false" @endif>
                <summary aria-label="Menü"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg></summary>
                <nav class="menu" aria-label="Menü" onclick="if (event.target.closest('a, button')) this.parentElement.open = false">
                    @foreach ($links as [$url, $label, $current])
                        <a class="menu-row" href="{{ $url }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @auth
                        <a class="btn btn-join mt-2 w-full" href="/#topluluk">Topluluğa Katıl</a>
                    @else
                        @if ($interactive)
                            <button type="button" class="btn btn-quiet mt-2 w-full" @click="openAuth('login')">Giriş Yap</button>
                            <button type="button" class="btn btn-primary mt-2 w-full sm:hidden" @click="openAuth('register')">Kayıt Ol</button>
                        @else
                            <a class="btn btn-quiet mt-2 w-full" href="{{ route('login', absolute: false) }}">Giriş Yap</a>
                            <a class="btn btn-primary mt-2 w-full sm:hidden" href="{{ route('register', absolute: false) }}">Kayıt Ol</a>
                        @endif
                    @endauth
                </nav>
            </details>
        </div>
    </div></div>
</header>
{{-- Sayfa aşağı kayınca menü kenarlardan ayrılıp yüzen bir çubuğa dönüşür. --}}
<script>
    (() => {
        const header = document.querySelector('.site-header');
        const update = () => header.classList.toggle('is-floating', scrollY > 16);
        addEventListener('scroll', update, { passive: true });
        update();
    })();
    @unless ($interactive)
        function switchTheme() {
            const root = document.documentElement;
            root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem('rotam.theme', root.dataset.theme); } catch {}
        }
    @endunless
</script>
