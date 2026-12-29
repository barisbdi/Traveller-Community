{{-- Kürenin yanında, telefonda altında: slogan, en popüler ülkeler ve Türkiye kartı. Geniş ekranda yer seçilince yerini yer paneli alır. --}}
<div class="side" :class="{ 'is-near': near }">
    <div class="slogan" x-ref="slogan">
        <p class="slogan-title">Her rota <span class="slogan-shine">bir iz bırakır.</span></p>
        <p class="body-text">Gittiğin yerleri işaretle, gezginlerin tavsiyeleriyle yeni rotanı bul.</p>
    </div>
    <div class="flex flex-wrap gap-1.5" role="group" aria-label="En çok gidilen ve tavsiye alan ülkeler">
        @foreach ($home['countries'] as $country)
            <button type="button" class="tag-btn" @click="openPlace('{{ $country->plate_code }}')">{{ $country->name }}</button>
        @endforeach
    </div>
    <aside class="preview" aria-labelledby="preview-title">
        <div>
            <span class="tag">Öne çıkan ülke</span>
            <h2 id="preview-title" class="mt-1.5 text-2xl font-semibold">Türkiye</h2>
            <p class="text-sm text-muted">81 il · {{ $home['turkey'] }} gezgin tavsiyesi</p>
        </div>
        @if ($home['preview']->isNotEmpty())
            <ul class="grid gap-3 border-t border-line pt-3">
                @foreach ($home['preview'] as $item)
                    <li>
                        <button type="button" class="preview-item" @click="openPlace('{{ $item->province->plate_code }}')">
                            <span class="flex items-baseline justify-between gap-3">
                                <strong class="font-semibold">{{ $item->province->name }}</strong>
                                @if ($item->likes)
                                    <span class="flex-none text-xs font-medium text-(--accent)">{{ $item->likes }} beğeni</span>
                                @endif
                            </span>
                            <span class="body-text line-clamp-2 text-sm text-muted">{{ $item->body }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
        <a class="btn btn-primary w-full" href="{{ route('turkey', absolute: false) }}">Türkiye'nin illerini gör <span aria-hidden="true">→</span></a>
    </aside>
</div>
