<?php

namespace App\Http\Controllers;

use App\Models\Province;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Türkiye'nin sayfaları: il listesi ve tek kalıptan üretilen 81 il sayfası. */
class TurkeyController extends Controller
{
    public function index(): View
    {
        $provinces = Province::query()
            ->where('type', Province::PROVINCE)
            ->withCount(['recommendations as advice_count' => fn ($advice) => $advice->where('status', Recommendation::APPROVED)])
            ->get();

        $collator = class_exists(\Collator::class) ? new \Collator('tr_TR') : null;

        return view('turkey.index', [
            'provinces' => $provinces->sort(fn ($a, $b) => $collator ? $collator->compare($a->name, $b->name) : strcmp($a->slug, $b->slug)),
        ]);
    }

    public function city(Request $request, string $slug): View
    {
        $province = Province::query()->where('type', Province::PROVINCE)->where('slug', $slug)->firstOrFail();

        return view('turkey.city', [
            'province' => $province,
            'visitors' => $province->visitorsCount(),
            'items' => $province->recommendations()->approved()->forReader($request->user())
                ->orderByRaw('likes - dislikes desc')->latest('id')->limit(100)->get(),
        ]);
    }
}
