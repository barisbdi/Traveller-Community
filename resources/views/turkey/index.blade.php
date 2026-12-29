@extends('layouts.site', ['title' => 'Türkiye', 'description' => "Türkiye'nin 81 ili: gezginlerin tavsiyeleri ve illere gidenlerin sayısı."])

@section('content')
    <div class="site-wide grid gap-8">
        <div>
            <h1 class="page-title">Türkiye</h1>
            <p class="mt-2 max-w-prose text-muted">81 ilden birini seç, oraya gidenlerin tavsiyelerini oku.</p>
        </div>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($provinces as $province)
                <li>
                    <a class="card city-card" href="{{ route('turkey.city', $province->slug, false) }}">
                        <strong class="font-semibold wrap-anywhere">{{ $province->name }}</strong>
                        <span class="text-xs text-muted">{{ $province->advice_count ? $province->advice_count.' tavsiye' : 'Henüz tavsiye yok' }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
