<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserProvinceRequest;
use App\Http\Resources\MemoryResource;
use App\Models\Province;
use App\Services\MapStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProvinceController extends Controller
{
    public function __construct(private readonly MapStateService $mapState) {}

    /** Üye olmayan yalnızca sayıları görür; anı her zaman yalnızca sahibine gönderilir. */
    public function show(Request $request, Province $province): JsonResponse
    {
        $memories = $request->user()?->memories()
            ->whereBelongsTo($province)
            ->latestVisit()
            ->get() ?? [];

        return response()->json([
            'state' => $this->mapState->forProvince($request->user(), $province),
            'memories' => MemoryResource::collection($memories),
            'visitors_count' => $province->visitorsCount(),
        ]);
    }

    /**
     * İşaretleme, yıldız, renk ve ziyaret tarihi. Kayıt her zaman oturum sahibine aittir.
     * Gidildi işareti kalkan yerdeki tavsiyeler de silinir; üye bunu onaylamadıysa işaret kaldırılmaz.
     */
    public function update(UpdateUserProvinceRequest $request, Province $province): JsonResponse
    {
        $user = $request->user();
        $changes = Arr::except($request->validated(), 'delete_advice');

        DB::transaction(function () use ($request, $user, $province, $changes) {
            if ($request->has('is_visited') && ! $request->boolean('is_visited')) {
                $advice = $user->recommendations()->whereBelongsTo($province);

                if (! $request->boolean('delete_advice') && $advice->exists()) {
                    throw ValidationException::withMessages(['is_visited' => 'Burada tavsiyen var. Sayfayı yenileyip tekrar dene.']);
                }

                $advice->delete();
            }

            $user->userProvinces()->updateOrCreate(['province_id' => $province->id], $changes);
        });

        return response()->json([
            'state' => $this->mapState->forProvince($request->user(), $province),
            'visitors_count' => $province->visitorsCount(),
        ]);
    }
}
