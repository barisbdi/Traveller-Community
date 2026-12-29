<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Profil fotoğrafları. Anılara artık fotoğraf eklenmez; eskiden eklenenlerin dosyaları da buradan silinir. */
class PhotoStorage
{
    private const DISK = 'public';

    private const AVATAR_DISK = 'local';

    private const AVATAR_SIZE = 400;

    /**
     * Tarayıcının küçülttüğü kare resmi (data URL) saklar. Resim yeniden çizilir; konum gibi ek bilgiler ve
     * resim olmayan içerik dosyaya geçmez.
     */
    public function storeAvatar(string $dataUrl): string
    {
        $binary = base64_decode(Str::after($dataUrl, ','), true) ?: '';
        $info = $binary === '' ? false : @getimagesizefromstring($binary);
        $valid = $info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) && max($info[0], $info[1]) <= 1200;
        $source = $valid ? @imagecreatefromstring($binary) : false;

        if (! $source) {
            throw ValidationException::withMessages(['photo' => 'Bu resim açılamadı. Başka bir fotoğraf dene.']);
        }

        $side = min($info[0], $info[1]);
        $image = imagecreatetruecolor(self::AVATAR_SIZE, self::AVATAR_SIZE);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, intdiv($info[0] - $side, 2), intdiv($info[1] - $side, 2),
            self::AVATAR_SIZE, self::AVATAR_SIZE, $side, $side);

        ob_start();
        imagejpeg($image, null, 85);
        $name = Str::random(40).'.jpg';
        Storage::disk(self::AVATAR_DISK)->put("avatars/{$name}", (string) ob_get_clean());

        return $name;
    }

    public function deleteAvatar(?string $name): void
    {
        if ($name !== null) {
            Storage::disk(self::AVATAR_DISK)->delete("avatars/{$name}");
        }
    }

    /** Her yeni fotoğrafın adı değiştiği için tarayıcı bunu süresiz saklayabilir. */
    public function avatarResponse(string $name): StreamedResponse
    {
        abort_unless(Storage::disk(self::AVATAR_DISK)->exists("avatars/{$name}"), 404);

        return Storage::disk(self::AVATAR_DISK)->response("avatars/{$name}", null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param list<string> $paths */
    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    /** Silinen üyenin tüm fotoğraf dosyaları */
    public function deleteFor(User $user): void
    {
        Storage::disk(self::DISK)->deleteDirectory("memories/{$user->id}");
        $this->deleteAvatar($user->photo);
    }
}
