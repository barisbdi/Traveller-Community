{{-- Sol alttaki bilgi düğmesi ve üstünde açılan küçük kart: hızlı işaretleme, sitenin kullanımı veya yarım kalan anı. --}}
<button type="button" class="info-btn" @click="toggleInfo()" :aria-expanded="infoOpen" aria-label="Nasıl kullanılır?" title="Nasıl kullanılır?"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 11v5.5M12 7.5h.01" /></svg></button>
<template x-if="notice">
    <aside class="notice" aria-label="Bilgi">
        <template x-if="notice === 'marking'">
            <div>
                <p><strong>Gittiğin yerlere dokun,</strong> hemen boyansın. Yanlış olursa bir daha dokun.</p>
                <button type="button" class="link mt-1" @click="marking = false">Bitti</button>
            </div>
        </template>
        <template x-if="notice === 'draft'">
            <div>
                <p><strong x-text="pendingDraft?.name"></strong> için yarım kalan bir anın var.</p>
                <div class="mt-1 flex gap-5">
                    <button type="button" class="link" @click="resumeDraft(pendingDraft.key)">Devam et</button>
                    <button type="button" class="link link-danger" @click="confirm('Yarım kalan anı silinsin mi?') && dropDraft(pendingDraft.key)">Sil</button>
                </div>
            </div>
        </template>
        <template x-if="notice === 'info'">
            <div>
                @auth
                    <p><strong>Gittiğin bir ile dokun</strong> ve işaretle. Dünyayı çevirip ülkeleri de seçebilirsin.</p>
                    <p class="mt-2"><strong>Balon</strong> olan yerlerde tavsiye var. Beğendiğin yeri veya tavsiyeyi <strong>yıldızla</strong>, adındaki menüden Kaydettiklerim'de bul.</p>
                @else
                    <p><strong>Gezdiğin yerleri boya,</strong> anılarını not al. Tavsiyeleri okumak için adının yanında balon olan bir yere dokun.</p>
                    {{-- Üyelerde aynı düğme hesap menüsündedir. --}}
                    <label class="menu-row mt-1">
                        <span>Koyu tema</span>
                        <input type="checkbox" class="switch" role="switch" x-model="dark">
                    </label>
                @endauth
                <div class="mt-1 flex gap-5">
                    @auth
                        <button type="button" class="link" @click="toggleMarking()">Hızlı işaretle</button>
                    @else
                        <a class="link flex items-center" href="{{ route('privacy') }}">Gizlilik</a>
                    @endauth
                </div>
            </div>
        </template>
    </aside>
</template>
