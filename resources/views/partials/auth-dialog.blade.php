<dialog class="dialog" x-ref="auth" aria-labelledby="auth-title" @close="auth.open = false" @click.self="$el.close()">
    <form class="dialog-body" @submit.prevent="submitAuth()" novalidate>
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="auth-title" class="text-xl font-semibold" x-text="authText.title"></h2>
                <p class="mt-1 text-sm text-muted" x-show="(auth.plate || auth.profile) && ['login', 'register'].includes(auth.mode)" x-text="`${auth.mode === 'login' ? 'Girişten' : 'Kayıttan'} sonra ${auth.plate ? names[auth.plate] : `@${auth.profile}`} açılacak.`"></p>
                <p class="mt-1 text-sm text-muted" x-show="auth.mode === 'forgot' && !auth.sent">E-posta adresini yaz, sana yeni şifre belirleyeceğin bir bağlantı gönderelim.</p>
            </div>
            <button type="button" class="icon-btn" @click="$refs.auth.close()" aria-label="Kapat"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
        </div>

        <template x-if="auth.mode === 'register'">
            <div>
                <label class="field-label" for="auth-name">Ad</label>
                <input id="auth-name" class="input" type="text" x-model="auth.name" autocomplete="name" maxlength="100" @input="auth.errors.name = ''; suggestUsername()" :aria-invalid="!!auth.errors.name">
                <p class="field-error" x-show="auth.errors.name" x-text="auth.errors.name"></p>
            </div>
        </template>

        <template x-if="auth.mode === 'register'">
            <div>
                <label class="field-label" for="auth-username">Kullanıcı adı</label>
                <input id="auth-username" class="input" type="text" x-model="auth.username" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="20" aria-describedby="auth-username-hint" @input="auth.errors.username = ''" :aria-invalid="!!auth.errors.username">
                <p id="auth-username-hint" class="mt-1 text-xs text-muted" x-show="!auth.errors.username">Diğer üyeler seni bu adla görür.</p>
                <p class="field-error" x-show="auth.errors.username" x-text="auth.errors.username"></p>
            </div>
        </template>

        <p x-show="auth.sent" role="status"><strong x-text="auth.email"></strong> adresiyle bir hesap varsa bağlantıyı gönderdik. Birkaç dakikada gelmezse gereksiz (spam) klasörüne bak.</p>

        <div x-show="!auth.sent">
            <label class="field-label" for="auth-email">E-posta</label>
            <input id="auth-email" class="input" type="email" x-model="auth.email" autocomplete="email" :readonly="auth.mode === 'reset'" @input="auth.errors.email = ''" :aria-invalid="!!auth.errors.email">
            <p class="field-error" x-show="auth.errors.email" x-text="auth.errors.email"></p>
        </div>

        <div x-show="auth.mode !== 'forgot'">
            <div class="flex items-baseline justify-between gap-4">
                <label class="field-label" for="auth-password" x-text="auth.mode === 'reset' ? 'Yeni şifre' : 'Şifre'"></label>
                <button type="button" class="link text-sm" x-show="auth.mode === 'login'" @click="openAuth('forgot', auth.plate, auth.profile)">Şifremi unuttum</button>
            </div>
            <input id="auth-password" class="input" type="password" x-model="auth.password" :autocomplete="auth.mode === 'login' ? 'current-password' : 'new-password'" @input="auth.errors.password = ''" :aria-invalid="!!auth.errors.password">
            <p class="field-error" x-show="auth.errors.password" x-text="auth.errors.password"></p>
        </div>

        <template x-if="['register', 'reset'].includes(auth.mode)">
            <div>
                <label class="field-label" for="auth-confirm">Şifre tekrar</label>
                <input id="auth-confirm" class="input" type="password" x-model="auth.password_confirmation" autocomplete="new-password">
            </div>
        </template>

        <label class="flex items-center gap-2 text-sm" x-show="auth.mode === 'login'">
            <input type="checkbox" class="size-4 accent-(--accent)" x-model="auth.remember"> Beni hatırla
        </label>

        <p class="field-error" x-show="auth.errors.form || auth.errors.token" x-text="auth.errors.form || auth.errors.token" role="alert"></p>

        <button type="submit" class="btn btn-primary w-full" x-show="!auth.sent" :disabled="auth.busy" x-text="authText.submit"></button>

        <p class="text-sm text-muted" x-show="auth.mode === 'register'">Gittiğin yerler ve tavsiyelerin profilinde herkese görünür; anılarını yalnızca sen görürsün. Bilgilerini nasıl sakladığımızı <a class="link" href="{{ route('privacy') }}" target="_blank">Gizlilik</a> sayfasında okuyabilirsin.</p>

        <p class="text-center text-sm text-muted">
            <span x-text="authText.hint"></span>
            <button type="button" class="link" @click="openAuth(authText.other, auth.plate, auth.profile)" x-text="authText.link"></button>
        </p>
    </form>
</dialog>
