@extends('layouts.site', ['title' => 'Blog', 'description' => 'Yola çıkmadan önce işine yarayacak gezi yazıları.'])

@section('content')
    <div class="site-wide grid gap-8">
        <div>
            <h1 class="page-title">Blog</h1>
            <p class="body-text mt-2 text-muted">Yola çıkmadan önce işine yarayacak kısa yazılar.</p>
        </div>
        <div class="grid gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('blog.card')
            @endforeach
        </div>
    </div>
@endsection
