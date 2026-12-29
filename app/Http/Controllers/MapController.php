<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Province;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\HomePage;
use App\Services\MapStateService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    /** `/` dışındaki adresler (`/giris`, `/kayit`, `/sifre-yenile/…`, `/@kullanici`) aynı haritayı ilgili pencere açık olarak açar. */
    public function __invoke(Request $request, MapStateService $mapState, HomePage $home, ?User $member = null): View
    {
        $user = $request->user();
        $places = Province::query()->forMap($user)->orderBy('plate_code')->get();

        return view('map', [
            'home' => $home->data($places),
            'places' => $places,
            'states' => $mapState->forUser($user, $places),
            'mapColor' => $user?->mapColor() ?? config('rotam.default_color'),
            'reviews' => $user?->is_admin ? Recommendation::reviewCounts() : ['pending' => 0, 'reported' => 0],
            'unreadMessages' => $user?->is_admin ? ContactMessage::query()->whereNull('read_at')->count() : 0,
            'newDecisions' => $user?->recommendations()->where('is_decision_new', true)->count() ?? 0,
            // Haritada adının yanında tavsiye işareti duracak yerler
            'advised' => Province::query()->whereIn('id', Recommendation::query()->approved()->select('province_id'))->pluck('plate_code'),
            'authMode' => match (true) {
                $request->routeIs('login') => 'login',
                $request->routeIs('register') => 'register',
                $request->routeIs('password.reset') => 'reset',
                default => null,
            },
            // Paylaşılan profil bağlantısıyla gelindiyse açılacak üye
            'profile' => $member?->username,
            'reset' => [
                'token' => $request->route('token'),
                'email' => is_string($request->query('email')) ? $request->query('email') : '',
            ],
        ]);
    }
}
