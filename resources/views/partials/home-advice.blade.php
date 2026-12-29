{{-- Ana sayfadaki tavsiyeler: iki fotoğraflı kart ve en beğenilenler. Kart, yeri kürede açar. --}}
<section id="tavsiyeler" class="site-wide grid gap-8 py-14" aria-labelledby="advice-heading">
    <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div>
            <h2 id="advice-heading" class="section-title">Türkiye ve Dünya Gezgin Tavsiyeleri</h2>
            <p class="body-text mt-1 text-muted">Oraya gerçekten gidenlerin yazdığı kısa notlar ve yerel öneriler.</p>
        </div>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Tavsiyeleri süz">
            @foreach (['all' => 'Tümü', 'tr' => 'Türkiye', 'world' => 'Dünya'] as $zone => $label)
                <button type="button" class="tag-btn" :aria-pressed="adviceZone === '{{ $zone }}'" @click="adviceZone = '{{ $zone }}'">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <div class="photo-cards" :class="{ 'is-single': adviceZone !== 'all' }">
        @foreach ($home['photos'] as $photo)
            <article class="card sky photo-card" x-show="['all', '{{ $photo['zone'] }}'].includes(adviceZone)">
                <img src="/images/{{ $photo['image'] }}.webp" alt="{{ $photo['alt'] }}" width="1200" height="670" loading="lazy" decoding="async">
                <div class="flex flex-1 flex-col gap-3 p-5 md:p-6">
                    <span class="tag self-start">{{ $photo['tag'] }}</span>
                    <h3 class="text-xl font-semibold md:text-2xl">{{ $photo['title'] }}</h3>
                    <p class="body-text line-clamp-4 text-sm text-muted">{{ $photo['item']?->body ?? 'Buraya gittiysen haritada işaretle, ilk tavsiyeyi sen ver.' }}</p>
                    <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-3">
                        @if ($photo['item'])
                            @include('partials.home-author', ['member' => $photo['item']->user])
                        @endif
                        <button type="button" class="link min-h-11 text-sm" @click="openPlace('{{ $photo['item']?->province->plate_code ?? $photo['plate'] }}')">{{ $photo['item'] ? 'Yerini aç' : 'Haritada aç' }} <span aria-hidden="true">→</span></button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="grid gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
        @foreach ($home['cards'] as ['item' => $item, 'zones' => $zones, 'phone' => $phone, 'country' => $country])
            <article @class(['card sky flex flex-col gap-2 p-5 md:p-6', 'max-md:hidden' => ! in_array('all', $phone, true)]) :class="{ 'max-md:hidden': !{{ Js::from($phone) }}.includes(adviceZone) }" x-show="{{ Js::from($zones) }}.includes(adviceZone)" @if (! in_array('all', $zones, true)) x-cloak @endif>
                @if ($country)
                    <span class="text-xs font-semibold text-(--accent)">{{ $country }}</span>
                @endif
                <h3 class="text-lg font-semibold"><button type="button" class="text-left hover:underline" @click="openPlace('{{ $item->province->plate_code }}')">{{ $item->province->name }}</button></h3>
                <p class="body-text line-clamp-4 text-sm text-muted">{{ $item->body }}</p>
                <div class="mt-auto flex items-center justify-between gap-3 pt-2">
                    @include('partials.home-author', ['member' => $item->user])
                    @if ($item->likes)
                        <span class="flex-none text-xs text-muted">{{ $item->likes }} beğeni</span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    @if ($home['total'])
        <button type="button" class="btn btn-quiet justify-self-center" @click="openMyAdvice('all')">Bütün tavsiyeleri gör</button>
    @endif
</section>
