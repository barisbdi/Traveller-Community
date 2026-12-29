{{-- Kürenin üstünde yüzen düğmeler: üstte üyenin sayacı ve anıları, sol altta arama ve yakınlaştırma --}}
@auth
<div class="hud">
    @php
        $visited = $places->filter(fn ($place) => $states[$place->plate_code]['is_visited']);
        $provinceCount = $visited->where('type', App\Models\Province::PROVINCE)->count();
        $countries = $visited->where('type', App\Models\Province::COUNTRY)->pluck('plate_code')
            ->when($provinceCount, fn ($codes) => $codes->push(App\Models\Province::HOME))->unique();
        $regionCount = $visited->where('type', App\Models\Province::REGION)
            ->filter(fn ($place) => $countries->contains(Str::before($place->plate_code, '-')))->count();
    @endphp
    <div class="flex min-w-0 items-center gap-2">
        <p class="counter" aria-live="polite" :aria-label="`Gittiğin yerler: ${counterText}`">
        <span class="counter-text" x-ref="count"><span class="counter-value" x-text="visitedCountries">{{ $countries->count() }}</span> ülke <span class="counter-value" x-text="visitedCities">{{ $provinceCount + $regionCount }}</span> şehir</span>
    </p>
        <button type="button" class="btn btn-quiet flex-none" data-list-toggle x-ref="listToggle" @click="listOpen ? closeList() : openList()" :aria-expanded="listOpen" aria-controls="memory-list">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h.01M4 12h.01M4 18h.01M9 6h11M9 12h11M9 18h11" /></svg>
            Anılar
        </button>
    </div>
</div>
@endauth

<div class="zoom">
    <button type="button" class="zoom-group" @click="openSearch()" aria-label="Yer ara" title="Yer ara"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg></button>
    <div class="zoom-group" role="group" aria-label="Harita yakınlaştırma">
        <button type="button" @click="map?.zoomBy(1.8)" aria-label="Yakınlaştır"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg></button>
        <button type="button" @click="map?.zoomBy(1 / 1.8)" :disabled="farthest" aria-label="Uzaklaştır"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14" /></svg></button>
        <button type="button" @click="map?.home()" x-show="away" x-cloak aria-label="Türkiye'ye yakınlaş" title="Türkiye'ye yakınlaş"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7" /><path d="M12 2v3M12 19v3M2 12h3M19 12h3" /></svg></button>
    </div>
</div>
