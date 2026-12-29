{{-- Tavsiye penceresi: yazma (write), Tüm tavsiyeler (all), Tavsiyelerim (mine), Kaydettiklerim (saved). --}}
<dialog class="dialog" x-ref="advice" aria-labelledby="advice-title" @close="onAdviceClosed()" @click.self="$el.close()">
    <div class="dialog-body">
        <div class="flex items-center justify-between gap-4">
            <h2 id="advice-title" class="min-w-0 wrap-anywhere text-xl font-semibold" x-text="adviceTitle"></h2>
            <button type="button" class="icon-btn" @click="$refs.advice.close()" aria-label="Kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
        </div>

        <template x-if="advice.mode === 'write'">
            <form class="grid gap-3" @submit.prevent="saveAdvice()" novalidate>
                <div>
                    <textarea id="advice-body" class="input min-h-24 resize-y" aria-labelledby="advice-title" x-model="advice.text" maxlength="1000" @input="advice.errors.body = ''" :aria-invalid="!!advice.errors.body"></textarea>
                    <p class="field-error" x-show="advice.errors.body" x-text="advice.errors.body"></p>
                </div>
                <p class="field-error" x-show="advice.errors.form" x-text="advice.errors.form" role="alert"></p>
                <button type="submit" class="btn btn-primary justify-self-start" :disabled="advice.busy" x-text="advice.busy ? 'Gönderiliyor…' : 'Gönder'"></button>
            </form>
        </template>

        <template x-if="advice.mode !== 'write'">
            <div>
                <p class="text-muted" x-show="advice.loading && !advice.items.length">Tavsiyeler yükleniyor…</p>
                <div class="text-sm" x-show="advice.error" role="alert">
                    <span x-text="advice.error"></span>
                    <button type="button" class="link" @click="loadAdvice()">Tekrar dene</button>
                </div>
                <p class="text-muted" x-show="!advice.loading && !advice.error && !advice.items.length && !advice.places.length" x-text="{ mine: 'Henüz tavsiye vermedin. Gittiğin bir yere dokunup “Tavsiye ver”i seç.', saved: 'Henüz bir şey kaydetmedin. Beğendiğin yerin veya tavsiyenin yıldızına dokun.', all: 'Henüz yayında tavsiye yok.' }[advice.mode]"></p>

                <section x-show="advice.places.length" aria-labelledby="saved-places">
                    <h3 id="saved-places" class="text-sm font-semibold text-muted">Yerler</h3>
                    <ul>
                        <template x-for="plate in advice.places" :key="plate">
                            <li class="flex items-center gap-2">
                                <button type="button" class="flex min-h-11 min-w-0 flex-1 flex-wrap items-baseline content-center gap-x-2 text-left" @click="openFromAdvice(plate)">
                                    <span class="link wrap-anywhere" x-text="placeName(plate)"></span>
                                    <span class="text-sm text-muted" x-show="stateOf(plate).is_visited">gittim</span>
                                </button>
                                <button type="button" class="icon-btn star-btn" :aria-pressed="stateOf(plate).is_starred" @click="togglePlaceStar(plate)" :aria-label="`${names[plate]} yıldızı`"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8Z" /></svg></button>
                            </li>
                        </template>
                    </ul>
                </section>
                <h3 class="mt-4 text-sm font-semibold text-muted" x-show="advice.mode === 'saved' && advice.items.length">Tavsiyeler</h3>

                <template x-for="item in advice.items" :key="item.id">
                    @include('partials.advice-item', ['mode' => 'advice.mode'])
                </template>
                <button type="button" class="btn btn-quiet mt-4 w-full" x-show="advice.more" :disabled="advice.loading" @click="loadAdvice()">Daha fazla göster</button>
            </div>
        </template>
    </div>
</dialog>
