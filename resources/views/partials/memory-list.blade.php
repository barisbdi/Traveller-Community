{{--
    "Anılar" düğmesiyle açılır: mobilde alttan kayan sayfa, geniş ekranda düğmenin altında açılan pencere.
    Önce ülkeler, ülkeye dokununca orada gidilen şehirler, şehre dokununca anıları görünür.
--}}
<div class="sheet-backdrop" :class="{ 'is-open': listOpen }" aria-hidden="true"></div>

<aside id="memory-list" class="memory-list" x-ref="memoryList" tabindex="-1" aria-labelledby="memory-list-title"
    :class="{ 'is-open': listOpen }" :inert="!listOpen"
    @click.outside="$event.target.closest('[data-list-toggle], dialog') || closeList()">
    <header class="memory-list-head sheet-head" @pointerdown="dragSheet($event, $refs.memoryList, () => closeList())">
        <button type="button" class="icon-btn" x-show="detail.plate" x-cloak @click="backToProvinces()" aria-label="Geri dön"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7" /></svg></button>
        <h2 id="memory-list-title" class="min-w-0 flex-1 truncate text-lg font-semibold" x-text="detail.plate ? names[detail.plate] : 'Anılarım'"></h2>
        <button type="button" class="icon-btn share-btn" x-show="detail.plate && stateOf(detail.plate).is_visited" x-cloak @click="sharePlace(detail.plate)" :aria-label="detail.plate && `${names[detail.plate]} için resim paylaş`" title="Paylaş"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 7.5 12 3.5l4 4M5 13v6.5h14V13" /></svg></button>
        <button type="button" class="icon-btn" @click="closeList(true)" aria-label="Listeyi kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
    </header>

    <div class="memory-list-scroll" x-ref="listScroll">
        <div class="p-3" x-show="!detail.plate && !listRows.length">
            <p class="text-muted">Liste boş. Haritadan bir yer seç ve gittiğini işaretle.</p>
            <button type="button" class="link min-h-11" @click="toggleMarking()">Hızlı işaretle</button>
        </div>
        <ul x-show="listRows.length">
            <template x-for="(plate, index) in listRows" :key="plate">
                <li class="flex items-center" :style="`--i: ${Math.min(index, 9)}`">
                    <button type="button" class="province-row" :data-list-plate="plate" @click="openProvinceMemories(plate)">
                        <span class="province-dot" :style="`background: ${colorOf(plate)}`" aria-hidden="true"></span>
                        <span class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2 py-1.5">
                            <span class="max-w-full truncate" x-text="names[plate]"></span>
                            <span class="text-sm font-normal text-muted" x-text="placeSummary(plate)"></span>
                        </span>
                        <svg class="icon size-4 text-muted" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
                    </button>
                    <button type="button" class="icon-btn row-add" x-show="isCountry(plate) && stateOf(plate).is_visited" @click="sharePlace(plate)" :aria-label="`${names[plate]} için resim paylaş`" title="Paylaş"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 7.5 12 3.5l4 4M5 13v6.5h14V13" /></svg></button>
                    <button type="button" class="icon-btn row-add" x-show="stateOf(plate).is_visited" @click="addMemory(plate)" :aria-label="`${names[plate]} için anı ekle`" title="Anı ekle"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg></button>
                </li>
            </template>
        </ul>

        <template x-if="detail.plate">
            <div class="province-detail">
                <button type="button" class="btn btn-primary my-2 w-full" x-show="stateOf(detail.plate).is_visited" @click="addMemory(detail.plate)">
                    <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    <span x-text="isCountry(detail.plate) ? 'Ülkeye anı ekle' : 'Anı ekle'"></span>
                </button>
                <h3 class="border-t border-line pt-4 text-sm font-semibold text-muted" x-show="listRows.length && detail.memories.length">Ülkeye eklenen anılar</h3>
                <p class="py-2 text-muted" x-show="detail.loading && !(listRows.length && !stateOf(detail.plate).memories_count)">Anılar yükleniyor…</p>
                <div class="py-2 text-sm" x-show="detail.error" role="alert">
                    <span x-text="detail.error"></span>
                    <button type="button" class="link" @click="openProvinceMemories(detail.plate)">Tekrar dene</button>
                </div>

                <p class="py-2 text-muted" x-show="!detail.loading && !detail.error && !detail.memories.length && !listRows.length">Buraya henüz anı eklemedin.</p>

                <template x-for="memory in detail.memories" :key="memory.id">
                    <article class="memory memory-body my-2.5" x-data="{ whole: false }">
                        <div class="memory-text">
                            <div class="memory-head" x-show="memory.title || memory.visited_at">
                                <h3 class="font-semibold wrap-anywhere" x-show="memory.title" x-text="memory.title"></h3>
                                <time class="text-muted" x-show="memory.visited_at" :datetime="memory.visited_at" x-text="formatDate(memory.visited_at)"></time>
                            </div>
                            <p class="memory-note" :class="{ 'is-whole': whole }" x-show="memory.note" x-text="memory.note"></p>
                            <button type="button" class="memory-more" x-show="isLong(memory.note)" :aria-expanded="whole" @click="whole = !whole" x-text="whole ? 'Kısalt' : 'Devamını oku'"></button>
                        </div>
                        <div class="memory-actions">
                            <button type="button" class="icon-btn" @click="openMemory(detail.plate, memory.id)" aria-label="Anıyı düzenle" title="Düzenle"><svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h3L19 9l-4-4L4 16ZM13 7l4 4" /></svg></button>
                        </div>
                    </article>
                </template>
            </div>
        </template>
    </div>
</aside>
