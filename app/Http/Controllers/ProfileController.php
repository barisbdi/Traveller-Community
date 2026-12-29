<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecommendationResource;
use App\Models\Province;
use App\Models\User;
use App\Services\PhotoStorage;
use App\Services\SocialLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Herkese açık üye profili: fotoğraf, kullanıcı adı, biyografi, sosyal medya adresleri, gittiği yerler ve yayındaki tavsiyeleri.
 * Ad, e-posta, ziyaret tarihi ve anılar hiçbir zaman gönderilmez.
 */
class ProfileController extends Controller
{
    public function show(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('profiles.page', $user); // adres tarayıcıya yazıldıysa ham veri yerine sayfası açılır
        }

        $places = Province::query()
            ->whereIn('id', $user->userProvinces()->where('is_visited', true)->select('province_id'))
            ->get(['plate_code', 'name']);

        return response()->json([
            'username' => $user->username,
            ...$this->details($user),
            'is_mine' => $user->is($request->user()),
            ...$this->likes($request, $user),
            'places' => $places->map(fn (Province $place) => ['plate' => $place->plate_code, 'name' => $place->name]),
            'items' => RecommendationResource::collection($user->recommendations()
                ->approved()->forReader($request->user())->latest('id')->limit(100)->get()),
        ]);
    }

    public function photo(string $name, PhotoStorage $storage): StreamedResponse
    {
        return $storage->avatarResponse($name);
    }

    /** Üye kendi biyografisini, bağlantılarını ve fotoğrafını değiştirir. `photo` gönderilmezse fotoğraf aynı kalır, null ise kaldırılır. */
    public function update(Request $request, PhotoStorage $storage): JsonResponse
    {
        $data = $request->validate([
            'bio' => ['present', 'nullable', 'string', 'max:160'],
            'photo' => ['sometimes', 'nullable', 'string', 'max:700000', 'starts_with:data:image/'],
            'links' => ['sometimes', 'array:'.implode(',', array_keys(SocialLinks::NETWORKS))],
            'links.*' => ['nullable', 'string', 'max:200'],
        ]);

        $user = $request->user();
        $old = $user->photo;
        $user->fill(['bio' => $data['bio']]);

        if (array_key_exists('links', $data)) {
            $user->forceFill(['links' => SocialLinks::normalize($data['links']) ?: null]);
        }

        if (array_key_exists('photo', $data)) {
            $user->forceFill(['photo' => $data['photo'] === null ? null : $storage->storeAvatar($data['photo'])]);
        }

        $user->save();

        if ($user->photo !== $old) {
            $storage->deleteAvatar($old);
        }

        return response()->json($this->details($user));
    }

    /** Yönetici uygunsuz fotoğrafı, biyografiyi veya bağlantıları kaldırır. Rota `can:admin` ile korunur. */
    public function remove(User $user, string $part, PhotoStorage $storage): JsonResponse
    {
        $old = $user->photo;
        $user->forceFill([['foto' => 'photo', 'biyografi' => 'bio', 'baglantilar' => 'links'][$part] => null])->save();

        if ($user->photo !== $old) {
            $storage->deleteAvatar($old);
        }

        return response()->json($this->details($user));
    }

    /** @return array{bio: ?string, photo: ?string, links: object} */
    private function details(User $user): array
    {
        return [
            'bio' => $user->bio,
            'photo' => $user->photoUrl(),
            'links' => (object) ($user->links ?? []),
        ];
    }

    public function like(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 403);
        $user->likers()->syncWithoutDetaching([$request->user()->id]);

        return response()->json($this->likes($request, $user));
    }

    public function unlike(Request $request, User $user): JsonResponse
    {
        $user->likers()->detach($request->user()->id);

        return response()->json($this->likes($request, $user));
    }

    /** @return array{likes: int, is_liked: bool} Kimlerin beğendiği gösterilmez. */
    private function likes(Request $request, User $user): array
    {
        return [
            'likes' => $user->likers()->count(),
            'is_liked' => $request->user() !== null && $user->likers()->whereKey($request->user()->id)->exists(),
        ];
    }
}
