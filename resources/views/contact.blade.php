@extends('layouts.site', ['title' => 'İletişim', 'description' => config('app.name').' ile iletişime geç: soru, öneri ve geri bildirim.'])

@section('content')
    <div class="site-wide grid gap-8 lg:grid-cols-2 lg:gap-14">
        <div>
            <h1 class="page-title">İletişim</h1>
            <p class="body-text mt-3 max-w-prose text-muted">Bir sorun, önerin ya da düzeltmemizi istediğin bir şey mi var? Yaz, okuyalım. Yanıtımız vereceğin e-posta adresine gelir.</p>
            @if (config('rotam.contact'))
                <p class="mt-4">E-posta: <a class="link" href="mailto:{{ config('rotam.contact') }}">{{ config('rotam.contact') }}</a></p>
            @endif
        </div>

        @if (session('sent'))
            <div class="card sky grid content-start justify-items-start gap-2 p-5 md:p-6" role="status">
                <h2 class="text-xl font-semibold">Mesajın bize ulaştı</h2>
                <p class="body-text text-muted">Yazdığın için teşekkürler.</p>
                <a class="btn btn-primary mt-3" href="/">Haritaya dön</a>
            </div>
        @else
            <form method="POST" action="{{ route('contact.store', absolute: false) }}" class="card grid gap-4 p-5 md:p-6">
                @csrf
                @foreach (['name' => ['Adın', 'text', 80], 'email' => ['E-posta adresin', 'email', 255]] as $field => [$label, $type, $max])
                    <div>
                        <label class="field-label" for="contact-{{ $field }}">{{ $label }}</label>
                        <input id="contact-{{ $field }}" class="input" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, auth()->user()?->$field) }}" maxlength="{{ $max }}" autocomplete="{{ $field }}" required @error($field) aria-invalid="true" aria-describedby="contact-{{ $field }}-error" @enderror>
                        @error($field)<p id="contact-{{ $field }}-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label class="field-label" for="contact-message">Mesajın</label>
                    <textarea id="contact-message" class="input" name="message" rows="6" minlength="10" maxlength="3000" required @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                    @error('message')<p id="contact-message-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div hidden><label>Boş bırak <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <button type="submit" class="btn btn-primary">Gönder</button>
                <p class="text-xs text-muted">Bilgilerini yalnızca sana yanıt vermek için kullanırız. <a class="link" href="{{ route('privacy', absolute: false) }}">Gizlilik</a></p>
            </form>
        @endif
    </div>
@endsection
