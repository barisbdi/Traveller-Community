@extends('layouts.site', ['title' => $post['title'], 'description' => $post['summary']])

@section('content')
    <div class="site-wide grid gap-12">
        <article class="prose-page mx-auto w-full">
            <a class="link text-sm" href="{{ route('blog', absolute: false) }}">← Blog</a>
            <h1 class="page-title mt-3">{{ $post['title'] }}</h1>
            <p class="text-sm text-muted"><time datetime="{{ $post['date']->toDateString() }}">{{ $post['date']->translatedFormat('j F Y') }}</time> · {{ $post['minutes'] }} dk okuma</p>
            {!! $post['html'] !!}
        </article>
        @if ($others->isNotEmpty())
            <section class="mx-auto grid w-full max-w-3xl gap-4" aria-labelledby="other-posts">
                <h2 id="other-posts" class="text-xl font-semibold">Diğer yazılar</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($others as $other)
                        @include('blog.card', ['post' => $other])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
