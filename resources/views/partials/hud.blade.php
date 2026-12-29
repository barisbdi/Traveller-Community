<header class="hud">
    @php
        $visited = $places->filter(fn ($place) => $states[$place->plate_code]['is_visited']);
        $provinceCount = $visited->where('type', App\Models\Province::PROVINCE)->count();
        $countries = $visited->where('type', App\Models\Province::COUNTRY)->pluck('plate_code')
            ->when($provinceCount, fn ($codes) => $codes->push(App\Models\Province::HOME))->unique();
        $regionCount = $visited->where('type', App\Models\Province::REGION)
            ->filter(fn ($place) => $countries->contains(Str::before($place->plate_code, '-')))->count();
    @endphp
    @guest
        <button type="button" class="btn btn-quiet" @click="openMyAdvice('all')"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H10l-4 3.5V16H4Z" /></svg> Tavsiyeler</button>
        <nav class="hud-actions">
            <button type="button" class="btn btn-quiet" @click="openAuth('login')">Giriş Yap</button>
            <button type="button" class="btn btn-primary" @click="openAuth('register')">Kayıt Ol</button>
        </nav>
    @else
    <p class="counter" aria-live="polite" :aria-label="`Gittiğin yerler: ${counterText}`">
        <span class="counter-text" x-ref="count"><span class="counter-value" x-text="visitedCountries">{{ $countries->count() }}</span> ülke <span class="counter-value" x-text="visitedCities">{{ $provinceCount + $regionCount }}</span> şehir</span>
    </p>
        <div class="flex min-w-0 gap-2">
        <button type="button" class="btn btn-quiet flex-none" data-list-toggle x-ref="listToggle" @click="listOpen ? closeList() : openList()" :aria-expanded="listOpen" aria-controls="memory-list">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h.01M4 12h.01M4 18h.01M9 6h11M9 12h11M9 18h11" /></svg>
            Anılar
        </button>
        <div class="relative min-w-0" @click.outside="menuOpen = false">
            <button type="button" class="btn btn-quiet w-full max-w-28 sm:max-w-48" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-controls="user-menu" :aria-label="`Hesap: ${user.name}`">
                <svg class="icon user-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" /></svg>
                <span class="badge-dot" x-show="hasNews" x-cloak><span class="sr-only">Yeni bildirim var</span></span>
                <span class="user-name truncate" x-text="user.name">{{ auth()->user()->name }}</span>
                <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
            </button>

            <div id="user-menu" class="menu" x-show="menuOpen" x-cloak x-transition.opacity.duration.120ms>
                <label class="menu-row">
                    <span>Koyu tema</span>
                    <input type="checkbox" class="switch" role="switch" x-model="dark">
                </label>

                <button type="button" class="menu-row w-full text-left" @click="openProfile(user.username)">
                    <span>Profilim</span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 5h17v14h-17ZM14 10h3.5M14 14h3.5M6 16a3 3 0 0 1 6 0" /><circle cx="9" cy="10" r="2" /></svg>
                </button>
                <button type="button" class="menu-row w-full text-left" :hidden="!visitedCountries" @click="openShare()">
                    <span>Haritamı paylaş</span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4m0 0L8 8m4-4 4 4M5 13v6h14v-6" /></svg>
                </button>

                <button type="button" class="menu-row w-full text-left" @click="openMyAdvice('all')">
                    <span>Tüm tavsiyeler</span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h13v9H8l-3.5 3V13H3ZM19 9h2v9h-1.5v3L16 18h-5v-2" /></svg>
                </button>
                <button type="button" class="menu-row w-full text-left" @click="openMyAdvice('mine')">
                    <span>Tavsiyelerim</span>
                    <span class="badge" x-show="newDecisions" x-text="`${newDecisions} yeni`"></span>
                    <span x-show="!newDecisions"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H10l-4 3.5V16H4Z" /></svg></span>
                </button>
                <button type="button" class="menu-row w-full text-left" @click="openMyAdvice('saved')">
                    <span>Kaydettiklerim</span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8Z" /></svg>
                </button>

                @if (auth()->user()->is_admin)
                    <button type="button" class="menu-row w-full text-left" @click="openReview()">
                        <span>Tavsiye onayı</span>
                        <span class="badge" x-show="review.pending + review.reported > 0" x-text="review.pending + review.reported"></span>
                    </button>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="menu-section" @submit="onLogout($event)">
                    @csrf
                    <button type="submit" class="btn btn-quiet w-full">Çıkış Yap</button>
                    <a class="mt-3 block text-center text-sm text-muted hover:underline" href="{{ route('privacy') }}">Gizlilik</a>
                </form>
            </div>
        </div>
        </div>
    @endguest
</header>

<div class="zoom">
    <button type="button" class="zoom-group" @click="openSearch()" aria-label="Yer ara" title="Yer ara"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg></button>
    <div class="zoom-group" role="group" aria-label="Harita yakınlaştırma">
        <button type="button" @click="map?.zoomBy(1.8)" aria-label="Yakınlaştır"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg></button>
        <button type="button" @click="map?.zoomBy(1 / 1.8)" :disabled="farthest" aria-label="Uzaklaştır"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14" /></svg></button>
        <button type="button" @click="map?.home()" x-show="away" x-cloak aria-label="Türkiye'ye dön" title="Türkiye'ye dön"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7" /><path d="M12 2v3M12 19v3M2 12h3M19 12h3" /></svg></button>
    </div>
</div>
