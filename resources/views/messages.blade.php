{{-- Yöneticinin gelen mesajları --}}
@extends('layouts.site', ['title' => 'Gelen mesajlar', 'description' => 'İletişim sayfasından gelen mesajlar'])

@section('content')
    <div class="site-wide grid max-w-3xl gap-6">
        <h1 class="page-title">Gelen mesajlar</h1>
        @forelse ($messages as $item)
            <article class="card grid gap-3 p-5">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="font-semibold wrap-anywhere">{{ $item->name }}</h2>
                    @unless ($item->read_at)<span class="tag">Yeni</span>@endunless
                    <time class="text-xs text-muted" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->translatedFormat('j M Y H:i') }}</time>
                </div>
                <p class="body-text whitespace-pre-line wrap-anywhere">{{ $item->message }}</p>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                    <a class="link text-sm wrap-anywhere" href="mailto:{{ $item->email }}">{{ $item->email }}</a>
                    <form method="POST" action="{{ route('messages.destroy', $item, false) }}" onsubmit="return confirm('Bu mesaj silinsin mi?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="link link-danger min-h-11 text-sm">Sil</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="text-muted">Henüz mesaj yok.</p>
        @endforelse
    </div>
@endsection
