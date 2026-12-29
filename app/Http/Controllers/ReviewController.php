<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Yöneticinin tavsiye onayı ve bildirilen tavsiyeler. Rotalar `can:admin` ile korunur. */
class ReviewController extends Controller
{
    private const REPORTED = 'reported';

    public function index(Request $request): JsonResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::in([Recommendation::PENDING, Recommendation::APPROVED, self::REPORTED])],
        ])['status'];

        $recommendations = Recommendation::query()
            ->when($status === self::REPORTED, fn ($query) => $query->reported(), fn ($query) => $query->where('status', $status))
            ->with(['user:id,username,photo', 'province:id,plate_code,name'])
            ->withScores()
            ->withCount('openReports')
            ->when($status === Recommendation::PENDING, fn ($query) => $query->oldest('updated_at'), fn ($query) => $query->latest('updated_at'))
            ->limit(100)
            ->get();

        return response()->json([
            ...Recommendation::reviewCounts(),
            'items' => $recommendations->map(fn (Recommendation $recommendation) => [
                'id' => $recommendation->id,
                'username' => $recommendation->user->username,
                'photo' => $recommendation->user->photoUrl(),
                'body' => $recommendation->body,
                'created_at' => $recommendation->created_at->toIso8601String(),
                'plate' => $recommendation->province->plate_code,
                'place' => $recommendation->province->name,
                'likes' => $recommendation->likes,
                'dislikes' => $recommendation->dislikes,
                'reports' => $recommendation->open_reports_count,
            ]),
        ]);
    }

    /** Onaylar, reddeder veya yayından kaldırır. Bildirilen tavsiyeyi yeniden onaylamak, bildirimleri kapatır. */
    public function update(Request $request, Recommendation $recommendation): JsonResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::in([Recommendation::APPROVED, Recommendation::REJECTED])],
        ])['status'];

        DB::transaction(function () use ($recommendation, $status) {
            if ($recommendation->status !== $status) {
                $recommendation->forceFill(['status' => $status, 'is_decision_new' => true])->save();
            }
            $recommendation->openReports()->update(['resolved_at' => now()]);
        });

        return response()->json(Recommendation::reviewCounts());
    }
}
