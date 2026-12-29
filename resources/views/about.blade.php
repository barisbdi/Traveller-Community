@extends('layouts.site', ['title' => 'Hakkımızda', 'description' => config('app.name').' nedir, neden var ve nasıl çalışır?'])

@section('content')
    <div class="site-wide grid gap-10">
        <div class="max-w-3xl">
            <h1 class="page-title">Hakkımızda</h1>
            <p class="body-text mt-3 text-lg text-muted">{{ config('app.name') }}, gezdiği yerleri unutmak istemeyenlerin ve yeni rotasını gerçekten gitmiş birinden dinlemek isteyenlerin buluştuğu bağımsız bir gezgin sitesi.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-3 md:gap-6">
            @foreach ([
                ['Haritanı oluştur', 'Türkiye\'nin 81 ilini ve dünyadaki ülkeleri kürede işaretle. Gittiğin yerler kendi renginle boyanır, haritan gezdikçe dolar.'],
                ['Anılarını sakla', 'Gittiğin yerlere not düş. Anıların yalnızca sana aittir, diğer üyeler göremez.'],
                ['Tavsiye al, tavsiye ver', 'Bir yere gittiysen bildiklerini paylaş, gitmediysen gidenlerin yazdıklarını oku. Okumak için üye olman gerekmez.'],
            ] as [$title, $text])
                <section class="card sky grid content-start gap-2 p-5 md:p-6">
                    <h2 class="text-lg font-semibold">{{ $title }}</h2>
                    <p class="body-text text-sm text-muted">{{ $text }}</p>
                </section>
            @endforeach
        </div>

        <div class="prose-page">
            <h2>Neden {{ config('app.name') }}?</h2>
            <p>Bir şehre gitmeden önce en işe yarayan bilgi çoğu zaman uzun listelerden değil, oradan yeni dönmüş birinin iki cümlesinden gelir: hangi saatte gidilmeli, neye boşuna para verilmemeli, nerede durup manzaraya bakmalı. Biz bu kısa ve gerçek notları haritanın üstünde bir araya getiriyoruz.</p>
            <h2>Tavsiyeler nasıl yayınlanıyor?</h2>
            <p>Bir yere tavsiye yazabilmek için orayı gittiğin yerler arasında işaretlemen gerekir. Yazılan her tavsiye yayına girmeden önce kontrol edilir. Uygunsuz bulduğun bir tavsiyeyi bildirebilirsin.</p>
            <h2>Sırada ne var?</h2>
            <p>Gezginlerin soru sorup birbirine yanıt verebileceği topluluk alanını hazırlıyoruz. Bir fikrin varsa <a class="link" href="{{ route('contact', absolute: false) }}">bize yaz</a>.</p>
        </div>

        <div class="flex flex-wrap gap-3">
            <a class="btn btn-primary" href="/">Haritayı keşfet</a>
            <a class="btn btn-quiet" href="{{ route('turkey', absolute: false) }}">Türkiye'nin illeri</a>
        </div>
    </div>
@endsection
