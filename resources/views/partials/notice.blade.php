{{-- Sol altta kendiliğinden çıkan küçük kart: hızlı işaretleme veya yarım kalan anı --}}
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
    </aside>
</template>
