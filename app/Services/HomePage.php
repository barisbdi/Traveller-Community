<?php

namespace App\Services;

use App\Models\Province;
use App\Models\Recommendation;
use App\Models\UserProvince;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Ana sayfada kürenin çevresinde gösterilen, herkese açık tavsiyeler */
class HomePage
{
    private const POOL = 60; // en beğenilenler; kartlar bunların arasından seçilir

    private const CARDS = 6;

    private const PHONE_CARDS = 3; // telefonda kalanlar "Bütün tavsiyeleri gör" ile açılır

    private const COUNTRIES = 4;

    /** Yeterince kayıt yokken gösterilen ülkeler */
    private const DEFAULT_COUNTRIES = [Province::HOME, 'IT', 'FR', 'DE'];

    /**
     * @param  Collection<int, Province>  $places  haritadaki iller ve ülkeler
     * @return array{total: int, turkey: int, countries: Collection, preview: Collection, photos: list<array<string, mixed>>, cards: Collection}
     */
    public function data(Collection $places): array
    {
        $counts = Recommendation::query()->approved()
            ->join('provinces', 'provinces.id', '=', 'recommendations.province_id')
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when provinces.type = ? or provinces.plate_code = ? then 1 else 0 end) as turkey', [Province::PROVINCE, Province::HOME])
            ->toBase()->first();

        $pool = Recommendation::query()->approved()->forReader(null)
            ->orderByRaw('likes - dislikes desc')->latest('id')->limit(self::POOL)->get();

        $photos = [
            ['zone' => 'tr', 'plate' => '50', 'tag' => 'Türkiye', 'title' => 'Kapadokya, Nevşehir', 'image' => 'kapadokya', 'alt' => 'Gün doğumunda Kapadokya vadileri ve balonlar'],
            ['zone' => 'world', 'plate' => 'IT', 'tag' => 'İtalya', 'title' => 'İtalya', 'image' => 'italya', 'alt' => 'İtalya kıyısında renkli evleri olan bir kasaba'],
        ];
        foreach ($photos as &$photo) {
            $photo['item'] = $pool->first(fn (Recommendation $item) => Str::before($item->province->plate_code, '-') === $photo['plate']);
        }
        unset($photo);

        $rest = $pool->whereNotIn('id', array_filter(array_map(fn (array $photo) => $photo['item']?->id, $photos)))
            ->unique('province_id'); // her yerden en beğenilen bir tavsiye
        [$turkey, $world] = $rest->partition(fn (Recommendation $item) => $this->isHome($item->province->plate_code));
        $zones = ['all' => $rest, 'tr' => $turkey, 'world' => $world];
        $phone = array_map(fn (Collection $items) => $items->take(self::PHONE_CARDS)->modelKeys(), $zones);
        $shown = array_map(fn (Collection $items) => $items->take(self::CARDS)->modelKeys(), $zones);

        return [
            'total' => (int) $counts->total,
            'turkey' => (int) $counts->turkey,
            'countries' => $this->popularCountries($places),
            'preview' => $turkey->take(2),
            'photos' => $photos,
            'cards' => $rest->whereIn('id', array_merge(...array_values($shown)))->map(fn (Recommendation $item) => [
                'item' => $item,
                'zones' => $this->zonesOf($item, $shown),
                'phone' => $this->zonesOf($item, $phone),
                'country' => $this->countryName($item->province->plate_code, $places),
            ]),
        ];
    }

    /**
     * En çok gidilen ve tavsiye alan ülkeler: gidenlerin ve yayındaki tavsiyelerin sayısı toplanır.
     *
     * @param  Collection<int, Province>  $places
     * @return Collection<int, Province>
     */
    private function popularCountries(Collection $places): Collection
    {
        $code = 'case when provinces.type = ? then ? else substr(provinces.plate_code, 1, 2) end as country';
        $home = [Province::PROVINCE, Province::HOME];

        // Ülkesinin işareti kaldırılan bölge sayılmadığı için yalnızca ülke ve il işaretlerine bakılır.
        $visitors = UserProvince::query()->where('is_visited', true)
            ->join('provinces', 'provinces.id', '=', 'user_provinces.province_id')
            ->where('provinces.type', '!=', Province::REGION)
            ->selectRaw($code, $home)->selectRaw('count(distinct user_provinces.user_id) as total')
            ->groupBy('country')->toBase()->pluck('total', 'country');
        $advice = Recommendation::query()->approved()
            ->join('provinces', 'provinces.id', '=', 'recommendations.province_id')
            ->selectRaw($code, $home)->selectRaw('count(*) as total')
            ->groupBy('country')->toBase()->pluck('total', 'country');

        return $visitors->keys()->merge($advice->keys())->unique()
            ->sortBy(fn (string $country) => [-($visitors->get($country, 0) + $advice->get($country, 0)), $country])
            ->merge(self::DEFAULT_COUNTRIES)->unique()->take(self::COUNTRIES)
            ->map(fn (string $country) => $places->firstWhere('plate_code', $country))->filter()->values();
    }

    /**
     * @param  array<string, list<int>>  $shown  süzgeç başına gösterilen tavsiyeler
     * @return list<string>
     */
    private function zonesOf(Recommendation $item, array $shown): array
    {
        return array_keys(array_filter($shown, fn (array $ids) => in_array($item->id, $ids, true)));
    }

    private function isHome(string $code): bool
    {
        return $code === Province::HOME || ctype_digit($code);
    }

    /** İl veya bölge adının üstünde yazan ülke; yer zaten ülkeyse null */
    private function countryName(string $code, Collection $places): ?string
    {
        $country = ctype_digit($code) ? Province::HOME : Str::before($code, '-');

        return $country === $code ? null : $places->firstWhere('plate_code', $country)?->name;
    }
}
