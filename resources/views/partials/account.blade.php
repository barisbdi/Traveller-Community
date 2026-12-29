{{-- Üyenin hesap ayarları; kendi profilini düzenlerken görünür. --}}
<section class="account-settings" aria-labelledby="account-title">
    <h3 id="account-title" class="text-sm font-semibold">Hesap ayarları <span class="font-normal text-muted">(yalnızca sen görürsün)</span></h3>
    <p class="text-sm" x-show="account.saved" role="status">Bilgilerin kaydedildi.</p>
    <div>
        @foreach ([
            'profile' => ['Ad, kullanıcı adı, e-posta', 'Bilgilerimi kaydet'],
            'password' => ['Şifre değiştir', 'Şifreyi değiştir'],
            'delete' => ['Hesabı sil', 'Hesabımı kalıcı olarak sil'],
        ] as $section => [$title, $submit])
            <section class="account-section">
                <h4><button type="button" class="menu-row w-full text-left font-semibold" @click="toggleAccount('{{ $section }}')" :aria-expanded="account.section === '{{ $section }}'" aria-controls="account-{{ $section }}">
                    {{ $title }}
                    <svg class="icon size-4 text-muted" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button></h4>

                <form id="account-{{ $section }}" class="grid gap-3 pb-4" :hidden="account.section !== '{{ $section }}'" @submit.prevent="submitAccount()" novalidate>
                    @if ($section === 'profile')
                        @include('partials.account-field', ['field' => 'name', 'label' => 'Ad', 'type' => 'text', 'autocomplete' => 'name'])
                        @include('partials.account-field', ['field' => 'username', 'label' => 'Kullanıcı adı', 'type' => 'text', 'autocomplete' => 'off'])
                        @include('partials.account-field', ['field' => 'email', 'label' => 'E-posta', 'type' => 'email', 'autocomplete' => 'email'])
                        <div :hidden="account.email.trim().toLowerCase() === user.email">
                            @include('partials.account-field', ['field' => 'current_password', 'label' => 'Mevcut şifre', 'type' => 'password', 'autocomplete' => 'current-password'])
                        </div>
                    @else
                        @if ($section === 'delete')
                            <p class="text-sm">Haritan, anıların ve tavsiyelerin silinir. <strong>Bu işlem geri alınamaz.</strong></p>
                        @endif
                        @include('partials.account-field', ['field' => 'current_password', 'label' => 'Mevcut şifre', 'type' => 'password', 'autocomplete' => 'current-password'])
                        @if ($section === 'password')
                            @include('partials.account-field', ['field' => 'password', 'label' => 'Yeni şifre', 'type' => 'password', 'autocomplete' => 'new-password'])
                            @include('partials.account-field', ['field' => 'password_confirmation', 'label' => 'Yeni şifre tekrar', 'type' => 'password', 'autocomplete' => 'new-password'])
                        @endif
                    @endif

                    <p class="field-error" :hidden="!account.errors.form" x-text="account.errors.form" role="alert"></p>
                    <button type="submit" @class(['btn', 'btn-danger' => $section === 'delete', 'btn-primary' => $section !== 'delete']) :disabled="account.busy">{{ $submit }}</button>
                </form>
            </section>
        @endforeach
    </div>
</section>
