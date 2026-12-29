<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecommendationRequest;
use App\Http\Resources\RecommendationResource;
use App\Models\Province;
use App\Models\Recommendation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecommendationController extends Controller
{
    private const PER_PAGE = 20;

    /** Yayındaki bütün tavsiyeler, en yeniden başlayarak. Üye olmayanlara da açıktır. */
    public function all(Request $request): JsonResponse
    {
        $before = $request->validate(['before' => ['sometimes', 'integer', 'min:1']])['before'] ?? null;

        $items = Recommendation::query()->approved()->forReader($request->user())
            ->when($before, fn ($query) => $query->where('id', '<', $before))
            ->latest('id')
            ->limit(self::PER_PAGE + 1)
            ->get();

        return response()->json([
            'items' => RecommendationResource::collection($items->take(self::PER_PAGE)),
            'more' => $items->count() > self::PER_PAGE,
        ]);
    }

    /** Yerin onaylı tavsiyeleri, en beğenilenden başlayarak. Üye, onay bekleyen kendi tavsiyelerini en üstte görür. */
    public function index(Request $request, Province $province): AnonymousResourceCollection
    {
        return RecommendationResource::collection($province->recommendations()
            ->visibleTo($request->user())
            ->forReader($request->user())
            ->orderByRaw('status = ? desc', [Recommendation::PENDING])
            ->orderByRaw('likes - dislikes desc')
            ->latest('id')
            ->limit(100)
            ->get());
    }

    /** Üyenin yazdığı bütün tavsiyeler, durumlarıyla */
    public function mine(Request $request): AnonymousResourceCollection
    {
        return RecommendationResource::collection($request->user()->recommendations()
            ->forReader($request->user())->latest('updated_at')->get());
    }

    /** Üye onay sonuçlarını Tavsiyelerim'de gördü. */
    public function seen(Request $request): Response
    {
        $request->user()->recommendations()->where('is_decision_new', true)->toBase()->update(['is_decision_new' => false]);

        return response()->noContent();
    }

    /** Üyenin yıldızladığı tavsiyeler, son kaydedilenden başlayarak */
    public function saved(Request $request): AnonymousResourceCollection
    {
        return RecommendationResource::collection($request->user()->savedRecommendations()
            ->forReader($request->user())->orderByPivot('created_at', 'desc')->get());
    }

    public function star(Request $request, Recommendation $recommendation): Response
    {
        Gate::authorize('save', $recommendation);
        $recommendation->savers()->syncWithoutDetaching([$request->user()->id]);

        return response()->noContent();
    }

    public function unstar(Request $request, Recommendation $recommendation): Response
    {
        $recommendation->savers()->detach($request->user()->id);

        return response()->noContent();
    }

    /** Üye bir yere birden fazla tavsiye verebilir. Gönderilen tavsiye değiştirilemez, yalnızca silinir. */
    public function store(StoreRecommendationRequest $request, Province $province): JsonResponse
    {
        $user = $request->user();

        if (! $user->visitsTo($province)->exists()) {
            throw ValidationException::withMessages(['form' => 'Tavsiye vermek için önce buraya gittiğini işaretle.']);
        }

        $recommendation = $user->recommendations()->make($request->validated());
        $recommendation->province()->associate($province)->save();

        return response()->json(['id' => $recommendation->id], 201);
    }

    public function destroy(Recommendation $recommendation): Response
    {
        Gate::authorize('delete', $recommendation);
        $recommendation->delete();

        return response()->noContent();
    }

    /** Uygunsuz tavsiyeyi yöneticiye bildirir; tavsiye yönetici bakana kadar yayında kalır. */
    public function report(Request $request, Recommendation $recommendation): Response
    {
        Gate::authorize('report', $recommendation);
        $recommendation->reports()->firstOrCreate(['user_id' => $request->user()->id]);

        return response()->noContent();
    }

    /** 1 beğendi, -1 beğenmedi, 0 oyunu geri aldı. Yeni oy eskisinin yerine geçer. */
    public function vote(Request $request, Recommendation $recommendation): JsonResponse
    {
        Gate::authorize('vote', $recommendation);
        $value = (int) $request->validate(['value' => ['required', 'integer', 'in:-1,0,1']])['value'];
        $userId = $request->user()->id;

        if ($value === 0) {
            $recommendation->votes()->where('user_id', $userId)->delete();
        } else {
            $recommendation->votes()->updateOrCreate(['user_id' => $userId], ['value' => $value]);
        }

        $scores = Recommendation::query()->withScores()->findOrFail($recommendation->id);

        return response()->json(['likes' => $scores->likes, 'dislikes' => $scores->dislikes, 'my_vote' => $value]);
    }
}
