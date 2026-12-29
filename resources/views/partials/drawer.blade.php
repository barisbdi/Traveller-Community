<aside class="drawer" x-ref="drawer" :class="{ 'is-open': active }" :inert="!active" aria-labelledby="drawer-title" tabindex="-1">
    <header class="drawer-head sheet-head" @pointerdown="dragSheet($event, $refs.drawer, () => closeAndZoomOut())">
        <span class="plate" x-text="countryOf(shown) ?? shown"></span>
        <div class="min-w-0 flex-1">
            <h2 id="drawer-title" class="truncate text-xl font-semibold md:text-2xl" x-text="names[shown]"></h2>
            <button type="button" class="link text-sm" x-show="countryOf(shown)" @click="select(countryOf(shown))" x-text="names[countryOf(shown)]"></button>
            <p class="text-xs text-muted" x-show="!loadError" x-text="visitorsNote"></p>
        </div>
        <button type="button" class="icon-btn star-btn" :aria-pressed="current.is_starred" @click="togglePlaceStar(shown)" :aria-label="`${names[shown]} yıldızı`" :title="current.is_starred ? 'Yıldızı kaldır' : 'Yıldızla'"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8Z" /></svg></button>
        <button type="button" class="icon-btn share-btn" x-show="current.is_visited" @click="sharePlace(shown)" :aria-label="`${names[shown]} için resim paylaş`" title="Paylaş"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 7.5 12 3.5l4 4M5 13v6.5h14V13" /></svg></button>
        <button type="button" class="icon-btn" @click="closeAndZoomOut($event.detail === 0)" aria-label="Paneli kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
    </header>

    <div class="drawer-scroll" x-ref="drawerScroll">
        <div class="drawer-actions">
            <label class="visit-toggle">
                <input type="checkbox" class="sr-only" :checked="current.is_visited" @change="setVisited($event.target)">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path class="visit-check" d="m8 12.5 2.8 2.8L16.5 9.5" pathLength="1" /></svg>
                <span x-text="isCountry(shown) ? 'Bu ülkeye gittim' : countryOf(shown) ? 'Bu bölgeye gittim' : 'Bu ile gittim'"></span>
            </label>
            <button type="button" class="btn btn-primary" x-show="current.is_visited && !form" @click="openForm()">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                Anı ekle
            </button>
        </div>
        @guest
            <p class="text-sm text-muted">Anı eklemek ve tavsiye vermek için <button type="button" class="link" @click="openAuth('register', active)">üye ol</button> veya <button type="button" class="link" @click="openAuth('login', active)">giriş yap</button>.</p>
        @endguest
        <div class="advice-actions" x-show="!form && current.is_visited">
            <button type="button" class="btn btn-quiet" @click="openAdvice()">Tavsiye ver</button>
        </div>

        <section class="grid gap-3" x-show="current.is_visited && !form" aria-label="Harita rengi ve ziyaret tarihi">
            <div class="swatches" role="group" aria-label="Haritadaki rengi">
                <template x-for="(name, hex) in palette" :key="hex">
                    <button type="button" class="swatch" :style="`--swatch: ${hex}`" :aria-label="name" :title="name"
                        :aria-pressed="colorOf(shown) === hex" @click="updateProvince({ color: hex })"></button>
                </template>
                <label class="swatch swatch-custom" title="Özel renk" :style="`--swatch: ${colorOf(shown)}`" :data-active="!(colorOf(shown) in palette)">
                    <span class="sr-only">Özel renk seç</span>
                    <input type="color" :value="colorOf(shown)" @input="previewColor($event.target.value)" @change="updateProvince({ color: $event.target.value })">
                </label>
            </div>
            <button type="button" class="link justify-self-start text-sm" x-show="current.color" @click="updateProvince({ color: null })">Varsayılan renge döndür</button>

            <div class="flex items-center justify-between gap-4">
                <label class="text-sm font-semibold" for="province-date">İlk ziyaret</label>
                <input id="province-date" type="date" class="input input-inline" min="1900-01-02" :max="today" :value="current.visited_at ?? ''" @input="queueVisitDate($event.target)" @blur="finishVisitDate($event.target)">
            </div>
        </section>

        <div class="text-sm" x-show="loadError" role="alert">
            <span x-text="loadError"></span>
            <button type="button" class="link" @click="load()">Tekrar dene</button>
        </div>

        {{-- Tavsiyeler herkesin, anılar yalnızca üyenindir; ayrı alanlarda dururlar. --}}
        <div class="share-scope" role="group" aria-label="Gösterilen alan" x-show="hasMemoryTab && !form">
            <button type="button" :aria-pressed="!showsMemories" @click="placeTab = 'advice'" x-text="placeAdvice.items.length ? `Tavsiyeler (${placeAdvice.items.length})` : 'Tavsiyeler'"></button>
            <button type="button" :aria-pressed="showsMemories" @click="placeTab = 'memories'" x-text="current.memories_count ? `Anılarım (${current.memories_count})` : 'Anılarım'"></button>
        </div>

        <section class="grid gap-4" aria-label="Anılarım" x-show="showsMemories">
            <template x-if="form && !form.id">
                <div>@include('partials.memory-form')</div>
            </template>

            <p class="text-sm text-muted" x-show="loading && !memories.length">Anılar yükleniyor…</p>
            <p class="text-sm text-muted" x-show="!loading && !loadError && !form && !memories.length">Buraya henüz anı eklemedin.</p>
            <template x-for="memory in memories" :key="memory.id">
                <article class="memory" :id="`memory-${memory.id}`" tabindex="-1">
                    <template x-if="form?.id === memory.id">
                        <div>@include('partials.memory-form')</div>
                    </template>

                    <template x-if="form?.id !== memory.id">
                        <div class="memory-body" x-data="{ whole: false }">
                            <div class="memory-text">
                                <div class="memory-head" x-show="memory.title || memory.visited_at">
                                    <h4 class="font-semibold wrap-anywhere" x-show="memory.title" x-text="memory.title"></h4>
                                    <time class="text-muted" x-show="memory.visited_at" :datetime="memory.visited_at" x-text="formatDate(memory.visited_at)"></time>
                                </div>
                                <p class="memory-note" :class="{ 'is-whole': whole }" x-show="memory.note" x-text="memory.note"></p>
                                <button type="button" class="memory-more" x-show="isLong(memory.note)" :aria-expanded="whole" @click="whole = !whole" x-text="whole ? 'Kısalt' : 'Devamını oku'"></button>
                            </div>
                            <div class="memory-actions" x-show="confirmingDelete !== memory.id">
                                <button type="button" class="icon-btn" @click="openForm(memory)" aria-label="Anıyı düzenle" title="Düzenle"><svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16ZM13 7l4 4" /></svg></button>
                                <button type="button" class="icon-btn is-danger" @click="confirmingDelete = memory.id" aria-label="Anıyı sil" title="Sil"><svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13" /></svg></button>
                            </div>
                            <div class="memory-confirm flex flex-wrap items-center gap-3 text-sm" x-show="confirmingDelete === memory.id">
                                <span>Bu anı kalıcı olarak silinsin mi?</span>
                                <button type="button" class="btn btn-danger btn-sm" :disabled="busy" @click="deleteMemory(memory)">Anıyı sil</button>
                                <button type="button" class="link" @click="confirmingDelete = null">Vazgeç</button>
                            </div>
                        </div>
                    </template>
                </article>
            </template>
        </section>

        <section class="grid gap-3" aria-labelledby="place-advice" x-ref="placeAdvice" x-show="!showsMemories">
            <h3 id="place-advice" class="drawer-heading border-t border-line pt-4" x-show="!hasMemoryTab">Tavsiyeler <span x-show="placeAdvice.items.length" x-text="placeAdvice.items.length"></span></h3>
            <p class="text-sm text-muted" x-show="placeAdvice.loading && !placeAdvice.items.length">Tavsiyeler yükleniyor…</p>
            <div class="text-sm" x-show="placeAdvice.error" role="alert">
                <span x-text="placeAdvice.error"></span>
                <button type="button" class="link" @click="loadPlaceAdvice()">Tekrar dene</button>
            </div>
            <div class="text-sm text-muted" x-show="!placeAdvice.loading && !placeAdvice.error && !placeAdvice.items.length">
                <p>Buraya henüz tavsiye yazılmadı.</p>
                <p x-show="!current.is_visited">Gittiysen işaretle, ilk tavsiyeyi sen ver.</p>
                <button type="button" class="link min-h-11" x-show="current.is_visited" @click="openAdvice()">İlk tavsiyeyi sen ver</button>
            </div>
            <template x-for="item in placeAdvice.items" :key="item.id">
                @include('partials.advice-item', ['mode' => "'place'"])
            </template>
        </section>
    </div>
</aside>
