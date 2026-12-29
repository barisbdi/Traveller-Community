@extends('layouts.site', ['title' => $province->name, 'description' => $province->name.' gezi tavsiyeleri: oraya gidenlerin kısa notları ve yerel önerileri.'])

@section('content')
    <div class="site-wide grid gap-8">
        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
            <div>
                <a class="link text-sm" href="{{ route('turkey', absolute: false) }}">← Türkiye</a>
                <h1 class="page-title mt-2 flex items-center gap-3"><span class="plate text-lg">{{ $province->plate_code }}</span> {{ $province->name }}</h1>
                <p class="body-text mt-2 text-muted">{{ $visitors ? "Bu şehre {$visitors} kişi gitti" : 'Bu şehre henüz kimse gitmedi' }}</p>
            </div>
            <a class="btn btn-primary" href="/?il={{ $province->plate_code }}">Haritada aç</a>
        </div>

        <section class="grid gap-4" aria-labelledby="city-advice">
            <h2 id="city-advice" class="text-xl font-semibold">Tavsiyeler</h2>
            @forelse ($items as $item)
                @if ($loop->first)<div class="grid gap-4 md:grid-cols-2">@endif
                <article class="card flex flex-col gap-3 p-5">
                    <div class="flex flex-wrap items-center gap-x-2">
                        <a class="author" href="{{ route('profiles.page', $item->user, false) }}">@include('partials.avatar', ['member' => $item->user])<span class="wrap-anywhere">{{ '@'.$item->user->username }}</span></a>
                        <time class="advice-time" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->translatedFormat('j M Y') }}</time>
                    </div>
                    <p class="body-text whitespace-pre-line wrap-anywhere">{{ $item->body }}</p>
                    @if ($item->likes)
                        <p class="mt-auto text-xs text-muted">{{ $item->likes }} beğeni</p>
                    @endif
                </article>
                @if ($loop->last)</div>@endif
            @empty
                <p class="body-text text-muted">Buraya henüz tavsiye yazılmadı. Gittiysen haritada işaretle, ilk tavsiyeyi sen ver.</p>
            @endforelse
        </section>
    </div>
@endsection
