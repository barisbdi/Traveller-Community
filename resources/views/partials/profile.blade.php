{{-- Üye profili: fotoğraf, kullanıcı adı, biyografi, beğeni, gittiği yerler, yayındaki tavsiyeleri. Anılar burada hiçbir zaman yer almaz. --}}
<dialog class="dialog" x-ref="profile" aria-labelledby="profile-title" @close="onProfileClosed()" @click.self="$el.close()">
    <div class="dialog-body">
        <button type="button" class="icon-btn share-btn profile-share" x-show="profile.ready && !profile.edit" @click="shareProfile()" aria-label="Profil bağlantısını paylaş" title="Profili paylaş"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 7.5 12 3.5l4 4M5 13v6.5h14V13" /></svg></button>
        <button type="button" class="icon-btn profile-close" @click="$refs.profile.close()" aria-label="Kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>

        <div class="profile-head">
            <span class="avatar">
                <img :src="profilePhoto || null" :hidden="!profilePhoto" alt="Profil fotoğrafı">
                <span :hidden="!!profilePhoto" aria-hidden="true" x-text="profile.username.charAt(0).toUpperCase()"></span>
            </span>
            <h2 id="profile-title" class="text-xl font-semibold wrap-anywhere" x-text="`@${profile.username}`"></h2>
            <p class="text-sm" x-show="profile.copied" role="status">Profil bağlantısı kopyalandı</p>
            <template x-if="profile.ready && !profile.edit">
                <div class="grid gap-2">
                    <p class="text-sm text-muted" x-text="profileSummary"></p>
                    <p class="whitespace-pre-line wrap-anywhere" x-show="profile.bio" x-text="profile.bio"></p>
                    <p class="text-sm text-muted" x-text="profile.likes ? `${profile.likes} kişi bu profili beğendi` : 'Bu profili henüz kimse beğenmedi'"></p>
                    <div class="profile-links" x-show="Object.keys(profile.links).length">
                        @foreach (App\Services\SocialLinks::NETWORKS as $network => $label)
                            <template x-if="profile.links.{{ $network }}">
                                <a :href="profile.links.{{ $network }}" target="_blank" rel="noopener noreferrer nofollow ugc" aria-label="{{ $label }}" title="{{ $label }}">@include('partials.social-icon')</a>
                            </template>
                        @endforeach
                    </div>
                </div>
            </template>
        </div>

        <template x-if="profile.edit">
            <div class="grid gap-5">
                <form class="grid gap-3" @submit.prevent="saveProfile()" novalidate>
                    <div class="flex flex-wrap justify-center gap-2">
                        <label class="btn btn-quiet btn-sm cursor-pointer">
                            <span x-text="profilePhoto ? 'Fotoğrafı değiştir' : 'Fotoğraf ekle'"></span>
                            <input type="file" accept="image/*" class="sr-only" @change="pickPhoto($event.target)">
                        </label>
                        <button type="button" class="link link-danger text-sm" x-show="profilePhoto" @click="profile.edit.photo = null">Kaldır</button>
                    </div>
                    <p class="field-error text-center" x-show="profile.edit.errors.photo" x-text="profile.edit.errors.photo" role="alert"></p>
                    <div>
                        <label class="text-sm font-semibold" for="profile-bio">Biyografi</label>
                        <textarea id="profile-bio" class="input mt-1 min-h-20 resize-y" maxlength="160" x-model="profile.edit.bio" :aria-invalid="!!profile.edit.errors.bio"></textarea>
                        <p class="field-error" x-show="profile.edit.errors.bio" x-text="profile.edit.errors.bio"></p>
                    </div>
                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-semibold">Sosyal medya</legend>
                        @foreach (App\Services\SocialLinks::NETWORKS as $network => $label)
                            <div>
                                <label class="social-field">
                                    @include('partials.social-icon')
                                    <span class="sr-only">{{ $label }}</span>
                                    <input type="text" class="input" maxlength="200" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="{{ $network === 'website' ? 'Web sitesi adresi' : $label.' kullanıcı adı' }}"
                                        x-model="profile.edit.links.{{ $network }}" :aria-invalid="!!profile.edit.errors['links.{{ $network }}']">
                                </label>
                                <p class="field-error" x-show="profile.edit.errors['links.{{ $network }}']" x-text="profile.edit.errors['links.{{ $network }}']"></p>
                            </div>
                        @endforeach
                    </fieldset>
                    <p class="field-error" x-show="profile.edit.errors.form" x-text="profile.edit.errors.form" role="alert"></p>
                    <div class="advice-actions">
                        <button type="button" class="btn btn-quiet" :disabled="profile.busy" @click="profile.edit = null">Vazgeç</button>
                        <button type="submit" class="btn btn-primary" :disabled="profile.busy" x-text="profile.busy ? 'Kaydediliyor…' : 'Kaydet'"></button>
                    </div>
                </form>
                @auth
                    @include('partials.account')
                @endauth
            </div>
        </template>

        <p class="text-muted" x-show="profile.loading">Yükleniyor…</p>
        <div class="text-sm" x-show="profile.error" role="alert">
            <span x-text="profile.error"></span>
            <button type="button" class="link" x-show="!profile.ready" @click="loadProfile()">Tekrar dene</button>
        </div>

        <template x-if="profile.ready && !profile.edit">
            <div class="grid gap-3">
                <button type="button" class="btn w-full" x-show="!profile.is_mine" :class="profile.is_liked ? 'btn-quiet' : 'btn-primary'" :aria-pressed="profile.is_liked" :disabled="profile.busy" @click="toggleProfileLike()">
                    <svg class="icon size-4 like-heart" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20S4 15 4 9.2A4.2 4.2 0 0 1 12 7.4 4.2 4.2 0 0 1 20 9.2C20 15 12 20 12 20Z" /></svg>
                    <span x-text="profile.is_liked ? 'Beğendin' : 'Profili beğen'"></span>
                </button>
                <button type="button" class="btn btn-primary w-full" x-show="profile.is_mine" @click="editProfile()">Profili düzenle</button>
                <div class="advice-actions">
                    <button type="button" class="btn btn-quiet profile-tab" :aria-expanded="profile.tab === 'places'" @click="toggleProfileTab('places')">Gittiği yerler</button>
                    <button type="button" class="btn btn-quiet profile-tab" :aria-expanded="profile.tab === 'advice'" @click="toggleProfileTab('advice')" x-text="profile.items.length ? `Tavsiyeler (${profile.items.length})` : 'Tavsiyeler'"></button>
                </div>

                <div x-show="profile.tab === 'places'">
                    <p class="text-sm text-muted" x-show="!profile.countries.length">Henüz bir yer işaretlememiş.</p>
                    <template x-for="country in profile.countries" :key="country.plate">
                        <section class="profile-country">
                            <h3 class="flex items-baseline gap-2">
                                <button type="button" class="font-semibold hover:underline" @click="openFromProfile(country.plate)" x-text="names[country.plate]"></button>
                                <span class="text-sm text-muted" x-show="country.cities.length" x-text="`${country.cities.length} şehir`"></span>
                            </h3>
                            <ul class="profile-cities" x-show="country.cities.length">
                                <template x-for="city in country.cities" :key="city.plate">
                                    <li><button type="button" @click="openFromProfile(city.plate)" x-text="city.name"></button></li>
                                </template>
                            </ul>
                        </section>
                    </template>
                </div>

                <div x-show="profile.tab === 'advice'">
                    <p class="text-sm text-muted" x-show="!profile.items.length">Yayında tavsiyesi yok.</p>
                    <template x-for="item in profile.items" :key="item.id">
                        @include('partials.advice-item', ['mode' => "'profile'"])
                    </template>
                </div>

                @can('admin')
                    <div class="flex flex-wrap justify-center gap-x-4" x-show="!profile.is_mine && (profile.photo || profile.bio || Object.keys(profile.links).length > 0)" role="group" aria-label="Yönetici">
                        <button type="button" class="link link-danger min-h-11 text-sm" x-show="profile.photo" :disabled="profile.busy" @click="removeFromProfile('foto')">Fotoğrafı kaldır</button>
                        <button type="button" class="link link-danger min-h-11 text-sm" x-show="profile.bio" :disabled="profile.busy" @click="removeFromProfile('biyografi')">Biyografiyi kaldır</button>
                        <button type="button" class="link link-danger min-h-11 text-sm" x-show="Object.keys(profile.links).length" :disabled="profile.busy" @click="removeFromProfile('baglantilar')">Bağlantıları kaldır</button>
                    </div>
                @endcan
                <p class="text-sm text-muted" x-show="profile.is_mine">Profilini herkes görebilir; anıların ve ziyaret tarihlerin burada yer almaz.</p>
            </div>
        </template>
    </div>
</dialog>
