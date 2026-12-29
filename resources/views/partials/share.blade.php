<dialog class="dialog" x-ref="share" aria-labelledby="share-title" @close="share.open = false" @click.self="$el.close()">
    <div class="dialog-body">
        <div class="flex items-center justify-between gap-4">
            <h2 id="share-title" class="text-xl font-semibold" x-text="share.whole ? 'Haritamı paylaş' : 'Bu yeri paylaş'">Haritamı paylaş</h2>
            <button type="button" class="icon-btn" @click="$refs.share.close()" aria-label="Kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
        </div>

        {{-- Yalnızca hem il hem başka ülke gezildiyse seçim gerekir. --}}
        <div class="share-scope" role="group" aria-label="Resimde görünecek yer" :hidden="!share.whole || !(stateOf('TR').is_visited && visitedAbroad)">
            <button type="button" :aria-pressed="share.scope === 'TR'" @click="setShareScope('TR')">Türkiye</button>
            <button type="button" :aria-pressed="share.scope === 'world'" @click="setShareScope('world')">Dünya</button>
        </div>

        <div class="share-preview" :class="{ 'is-busy': share.busy }" :aria-busy="share.busy">
            <img :src="share.url || null" :hidden="!share.url" alt="Paylaşılacak resmin önizlemesi">
        </div>

        <p class="field-error" :hidden="!share.error" x-text="share.error" role="alert"></p>

        <div class="flex gap-3">
            <button type="button" class="btn btn-primary flex-1" :hidden="!share.native" :disabled="!share.url || share.busy" @click="sendShare()">Paylaş</button>
            <a class="btn flex-1" :class="share.native ? 'btn-quiet' : 'btn-primary'" :hidden="!share.url" :href="share.url || null" :download="`${share.scope === 'world' ? 'dünya haritam' : names[share.scope]}.png`">İndir</a>
        </div>
        <p class="text-sm text-muted">Notların görünmez.</p>
    </div>
</dialog>
