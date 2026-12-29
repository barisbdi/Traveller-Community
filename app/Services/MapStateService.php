<?php

namespace App\Services;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use App\Models\UserProvince;
use Illuminate\Support\Collection;

/**
 * Haritanın ihtiyaç duyduğu özet veriyi sabit sayıda sorguyla üretir
 * (il ve ülke sayısından bağımsız olarak 4 sorgu).
 */
class MapStateService
{
    /**
     * @param  Collection<int, Province>  $provinces
     * @return array<string, array{is_visited: bool, is_starred: bool, color: ?string, visited_at: ?string, memories_count: int, advice_count: int, saved_count: int}>
     */
    public function forUser(?User $user, Collection $provinces): array
    {
        $marks = collect();
        $memories = collect();
        $advice = collect();
        $saved = collect();

        if ($user) {
            $ids = $provinces->modelKeys();

            $marks = $user->userProvinces()->whereIn('province_id', $ids)->get()->keyBy('province_id');

            $memories = Memory::query()
                ->where('user_id', $user->id)
                ->whereIn('province_id', $ids)
                ->groupBy('province_id')
                ->selectRaw('province_id, count(*) as total')
                ->pluck('total', 'province_id');

            $advice = $user->recommendations()->whereIn('province_id', $ids)->pluck('province_id')->countBy();

            $saved = $user->savedRecommendations()->whereIn('recommendations.province_id', $ids)
                ->pluck('recommendations.province_id')->countBy();
        }

        return $provinces->mapWithKeys(function (Province $province) use ($marks, $memories, $advice, $saved) {
            /** @var UserProvince|null $mark */
            $mark = $marks->get($province->id);

            return [$province->plate_code => [
                'is_visited' => (bool) $mark?->is_visited,
                'is_starred' => (bool) $mark?->is_starred,
                'color' => $mark?->color,
                'visited_at' => $mark?->visited_at?->format('Y-m-d'),
                'memories_count' => (int) $memories->get($province->id, 0),
                'advice_count' => (int) $advice->get($province->id, 0),   // üyenin yazdığı tavsiye
                'saved_count' => (int) $saved->get($province->id, 0),     // yıldızladığı tavsiyeler
            ]];
        })->all();
    }

    /** @return array{is_visited: bool, is_starred: bool, color: ?string, visited_at: ?string, memories_count: int, advice_count: int, saved_count: int} */
    public function forProvince(?User $user, Province $province): array
    {
        return $this->forUser($user, $province->newCollection([$province]))[$province->plate_code];
    }
}
