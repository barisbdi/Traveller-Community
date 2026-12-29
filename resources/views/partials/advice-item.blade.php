{{-- Tek tavsiye. $mode: tavsiye penceresinin durumu veya sabit 'place' (yer paneli), 'profile' (üye profili). --}}
<article class="advice">
    <div class="flex items-center gap-2">
        <h3 class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 text-sm font-semibold wrap-anywhere">
            <button type="button" class="link" x-show="{{ $mode }} !== 'place'" @click="openFromAdvice(item.plate)" x-text="placeName(item.plate)"></button>
            <template x-if="!['mine', 'profile'].includes({{ $mode }})">@include('partials.author')</template>
            <time class="advice-time" :datetime="item.created_at" x-text="formatMoment(item.created_at)"></time>
            <span class="font-normal text-muted" x-show="item.is_mine && item.status !== 'approved'" x-text="item.status === 'pending' ? '(onay sürecinde)' : '(onaylanmadı)'"></span>
            <span class="badge" x-show="{{ $mode }} === 'mine' && item.is_decision_new" x-text="item.status === 'approved' ? 'Yayınlandı' : 'Yeni'"></span>
        </h3>
        <button type="button" class="advice-delete" x-show="item.is_mine" :disabled="advice.busy" @click="deleteAdvice(item)">Sil</button>
    </div>
    <p class="whitespace-pre-line leading-relaxed wrap-anywhere" x-text="item.body"></p>
    <div class="flex items-center gap-2" role="group" aria-label="Bu tavsiyeyi değerlendir" x-show="{{ $mode }} !== 'mine' && (!item.is_mine || item.status === 'approved')">
        <button type="button" class="chip vote" :aria-pressed="item.my_vote === 1" :disabled="item.is_mine || !!item.busy" @click="vote(item, 1)" :aria-label="`Beğendim, ${item.likes} oy`" title="Beğendim">
            <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11v9H4v-9h3Zm0 0 4-7.5c1.4 0 2.3 1 2 2.5l-.7 3.5H18a2 2 0 0 1 2 2.4l-1.2 6.5A2 2 0 0 1 16.8 20H7" /></svg>
            <span x-text="item.likes"></span>
        </button>
        <button type="button" class="chip vote" :aria-pressed="item.my_vote === -1" :disabled="item.is_mine || !!item.busy" @click="vote(item, -1)" :aria-label="`Beğenmedim, ${item.dislikes} oy`" title="Beğenmedim">
            <svg class="icon size-4 rotate-180" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11v9H4v-9h3Zm0 0 4-7.5c1.4 0 2.3 1 2 2.5l-.7 3.5H18a2 2 0 0 1 2 2.4l-1.2 6.5A2 2 0 0 1 16.8 20H7" /></svg>
            <span x-text="item.dislikes"></span>
        </button>
        <button type="button" class="icon-btn report-btn" x-show="!item.is_mine" :disabled="item.is_reported || !!item.busy" @click="reportAdvice(item)" :aria-label="item.is_reported ? 'Bildirildi' : 'Uygunsuz olarak bildir'" :title="item.is_reported ? 'Bildirildi' : 'Uygunsuz olarak bildir'">
            <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4M5 4.5h12.5l-2.5 4.5 2.5 4.5H5" /></svg>
        </button>
        <button type="button" class="chip vote star ml-auto" :aria-pressed="item.is_saved" :disabled="!!item.busy" @click="toggleStar(item)" :aria-label="item.is_saved ? 'Kaydedilenlerden çıkar' : 'Tavsiyeyi kaydet'" :title="item.is_saved ? 'Kaydedildi' : 'Kaydet'">
            <svg class="icon size-4" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8Z" /></svg>
        </button>
    </div>
    <p class="text-sm text-muted" x-show="{{ $mode }} === 'mine' && item.status === 'approved'" x-text="`${item.likes} beğeni, ${item.dislikes} beğenmeme`"></p>
</article>
