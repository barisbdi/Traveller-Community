{{-- Üstte açılır ki telefonda klavye sonuçları örtmesin. --}}
<dialog class="search" x-ref="search" aria-label="Yer ara" @close="search.open = false" @click.self="closeSearch()">
    <form class="search-box" @submit.prevent="pickPlace(search.results[search.cursor])">
        <svg class="icon text-muted" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
        <input type="text" class="search-input" x-model="search.query" @input="runSearch()" autofocus placeholder="İl, ülke veya şehir ara" aria-label="Yer adı"
            role="combobox" aria-controls="search-results" :aria-expanded="search.results.length > 0" :aria-activedescendant="search.results.length ? `search-${search.cursor}` : null"
            autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search"
            @keydown.arrow-down.prevent="moveCursor(1)" @keydown.arrow-up.prevent="moveCursor(-1)">
        <button type="button" class="icon-btn" @click="closeSearch()" aria-label="Aramayı kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
    </form>

    <p class="search-note" :hidden="!search.results[0]?.similar" role="status">Bunu mu aradın?</p>
    <ul id="search-results" class="search-results" role="listbox" aria-label="Sonuçlar" x-ref="searchResults" :hidden="!search.results.length">
        <template x-for="(result, index) in search.results" :key="result.plate">
            <li class="search-row" role="option" :id="`search-${index}`" :aria-selected="index === search.cursor" @click="pickPlace(result)">
                <span class="province-dot" :style="`background: ${stateOf(result.plate).is_visited ? colorOf(result.plate) : 'var(--line)'}`" aria-hidden="true"></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium" x-text="result.text"></span>
                    <span class="block truncate text-sm text-muted" x-text="placeNote(result)"></span>
                </span>
            </li>
        </template>
    </ul>
    <p class="search-note" :hidden="!search.error" x-text="search.error" role="alert"></p>
    <p class="search-note" :hidden="!search.ready || !search.query.trim() || search.results.length > 0" role="status">Böyle bir yer bulunamadı.</p>
</dialog>
