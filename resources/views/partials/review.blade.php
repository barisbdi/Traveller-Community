{{-- Yalnızca yöneticiye gönderilir; sunucu her istekte yetkiyi ayrıca denetler. --}}
<dialog class="dialog" x-ref="review" aria-labelledby="review-title" @close="review.open = false" @click.self="$el.close()">
    <div class="dialog-body">
        <div class="flex items-center justify-between gap-4">
            <h2 id="review-title" class="text-xl font-semibold">Tavsiye onayı</h2>
            <button type="button" class="icon-btn" @click="$refs.review.close()" aria-label="Kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
        </div>

        <div class="share-scope" role="group" aria-label="Gösterilen tavsiyeler">
            <button type="button" :aria-pressed="review.status === 'pending'" @click="loadReview('pending')" x-text="review.pending ? `Bekleyen (${review.pending})` : 'Bekleyen'"></button>
            <button type="button" :aria-pressed="review.status === 'approved'" @click="loadReview('approved')">Yayında</button>
            <button type="button" :aria-pressed="review.status === 'reported'" @click="loadReview('reported')" x-text="review.reported ? `Bildirilen (${review.reported})` : 'Bildirilen'"></button>
        </div>

        <p class="field-error" :hidden="!review.error" x-text="review.error" role="alert"></p>
        <p class="text-muted" :hidden="!review.loading">Yükleniyor…</p>
        <p class="text-muted" :hidden="review.loading || !!review.error || review.items.length > 0" x-text="{ pending: 'Onay bekleyen tavsiye yok.', approved: 'Yayında tavsiye yok.', reported: 'Bildirilen tavsiye yok.' }[review.status]"></p>

        <div :hidden="!review.items.length">
            <template x-for="item in review.items" :key="item.id">
                <article class="advice">
                    <div>
                        <h3><button type="button" class="review-place" @click="openFromReview(item)" :aria-label="`${reviewPlace(item)}, haritada aç`">
                            <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                            <span class="min-w-0 wrap-anywhere" x-text="reviewPlace(item)"></span>
                            <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
                        </button></h3>
                        <div class="flex flex-wrap items-center gap-x-2">
                            @include('partials.author')
                            <time class="advice-time" :datetime="item.created_at" x-text="formatMoment(item.created_at)"></time>
                        </div>
                    </div>
                    <p class="whitespace-pre-line leading-relaxed wrap-anywhere" x-text="item.body"></p>
                    <div class="flex items-center gap-4">
                        <button type="button" class="btn btn-primary btn-sm" x-show="review.status !== 'approved'" :disabled="review.busy" @click="decide(item, 'approved')" x-text="review.status === 'pending' ? 'Onayla' : 'Yayında kalsın'"></button>
                        <button type="button" class="link link-danger min-h-11" :disabled="review.busy" @click="decide(item, 'rejected')" x-text="review.status === 'pending' ? 'Reddet' : 'Yayından kaldır'"></button>
                        <span class="text-sm text-muted" x-show="review.status === 'approved'" x-text="`${item.likes} beğeni, ${item.dislikes} beğenmeme`"></span>
                        <span class="text-sm text-muted" x-show="review.status === 'reported'" x-text="`${item.reports} bildirim`"></span>
                    </div>
                </article>
            </template>
        </div>
    </div>
</dialog>
