<article class="card sky grid content-start gap-2 p-5 md:p-6">
    <p class="text-xs text-muted"><time datetime="{{ $post['date']->toDateString() }}">{{ $post['date']->translatedFormat('j F Y') }}</time> · {{ $post['minutes'] }} dk okuma</p>
    <h2 class="text-xl font-semibold"><a class="hover:underline" href="{{ route('blog.show', $post['slug'], false) }}">{{ $post['title'] }}</a></h2>
    <p class="body-text text-sm text-muted">{{ $post['summary'] }}</p>
</article>
