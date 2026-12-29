{{-- Üst menüdeki hesap düğmesi ve menüsü (ana sayfa) --}}
<div class="min-w-0 md:relative" @click.outside="menuOpen = false">
    <button type="button" class="btn btn-quiet user-btn sm:max-w-48" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-controls="user-menu" :aria-label="`Hesap: ${user.name}`">
        <span class="avatar avatar-sm" aria-hidden="true">
            <img :src="user.photo || null" :hidden="!user.photo" alt="">
            <span :hidden="!!user.photo" x-text="user.username.charAt(0).toUpperCase()"></span>
        </span>
        <span class="badge-dot" x-show="hasNews" x-cloak><span class="sr-only">Yeni bildirim var</span></span>
        <span class="user-name truncate" x-text="user.name">{{ auth()->user()->name }}</span>
        <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </button>

    <div id="user-menu" class="menu" x-show="menuOpen" x-cloak x-transition.opacity.duration.120ms>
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

        @can('admin')
            <a class="menu-row" href="{{ route('messages.index', absolute: false) }}">
                <span>Gelen mesajlar</span>
                @if ($unreadMessages)
                    <span class="badge">{{ $unreadMessages }}</span>
                @endif
            </a>
        @endcan

        <form method="POST" action="{{ route('logout') }}" class="menu-section" @submit="onLogout($event)">
            @csrf
            <button type="submit" class="btn btn-quiet w-full">Çıkış Yap</button>
            <a class="mt-3 block text-center text-sm text-muted hover:underline" href="{{ route('privacy') }}">Gizlilik</a>
        </form>
    </div>
</div>
