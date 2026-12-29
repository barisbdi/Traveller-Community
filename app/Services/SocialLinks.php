<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Profildeki sosyal medya adresleri. Üye kullanıcı adını veya profil adresini yazar; ikisi de tam adrese çevrilir.
 * Her ağda yalnızca o ağın adresi, web sitesinde yalnızca http(s) kabul edilir.
 */
class SocialLinks
{
    /** Ağ => görünen ad */
    public const NETWORKS = [
        'x' => 'X',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'website' => 'Web sitesi',
    ];

    /** Ağ => [adresin başı, alan adları, kullanıcı adı kalıbı] */
    private const RULES = [
        'x' => ['https://x.com/', '(?:x|twitter)\.com', '[A-Za-z0-9_]{1,15}'],
        'instagram' => ['https://www.instagram.com/', 'instagram\.com', '[A-Za-z0-9._]{1,30}'],
        'facebook' => ['https://www.facebook.com/', '(?:facebook|fb)\.com', 'profile\.php\?id=\d{1,20}|[A-Za-z0-9.]{3,60}'],
        'linkedin' => ['https://www.linkedin.com/', 'linkedin\.com', '(?:in|company)\/[\p{L}\p{N}%_-]{2,100}'],
    ];

    /**
     * @param  array<string, ?string>  $links
     * @return array<string, string>
     */
    public static function normalize(array $links): array
    {
        $result = [];
        $errors = [];

        foreach (array_intersect_key(self::NETWORKS, $links) as $network => $label) {
            $value = trim((string) $links[$network]);

            if ($value === '') {
                continue;
            }

            $url = $network === 'website' ? self::website($value) : self::profile($network, $value);

            if ($url === null) {
                $errors["links.{$network}"] = $network === 'website'
                    ? 'Geçerli bir web adresi yaz.'
                    : "{$label} kullanıcı adını veya profil adresini yaz.";
            } else {
                $result[$network] = $url;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $result;
    }

    private static function profile(string $network, string $value): ?string
    {
        [$base, $hosts, $name] = self::RULES[$network];

        if (preg_match("~^(?:https?://)?(?:[a-z]{1,6}\.)?{$hosts}/@?({$name})(?:[/?#&].*)?$~iu", $value, $match)) {
            return $base.$match[1];
        }

        $handle = ltrim($value, '@');

        if ($network === 'linkedin' && ! str_contains($handle, '/')) {
            $handle = "in/{$handle}";
        }

        return preg_match("~^(?:{$name})$~Du", $handle) ? $base.$handle : null;
    }

    private static function website(string $value): ?string
    {
        $url = preg_match('~^[a-z][a-z0-9+.-]*:~i', $value) && ! preg_match('~^[^/]+:\d+(/|$)~', $value) ? $value : "https://{$value}";
        $host = parse_url($url, PHP_URL_HOST);

        return preg_match('~^https?://[^\s<>"\'\\\\@]+$~iu', $url) && is_string($host) && preg_match('~^[\p{L}\p{N}-]+(\.[\p{L}\p{N}-]+)+$~u', $host)
            ? $url
            : null;
    }
}
