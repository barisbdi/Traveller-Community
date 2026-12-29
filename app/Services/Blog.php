<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** `resources/blog` içindeki yazılar: `yıl-ay-gün-adres.md`, başta `title:` ve `summary:`, boş satırdan sonra metin */
class Blog
{
    private const WORDS_PER_MINUTE = 200;

    /** @return Collection<int, array{slug: string, date: Carbon, title: string, summary: string, minutes: int, html: string}> yeniden eskiye */
    public function posts(): Collection
    {
        return collect(File::glob(resource_path('blog/*.md')))->reverse()->values()->map($this->read(...));
    }

    /** @return array{slug: string, date: Carbon, title: string, summary: string, minutes: int, html: string} */
    private function read(string $path): array
    {
        $name = basename($path, '.md');
        [$head, $body] = explode("\n\n", str_replace("\r\n", "\n", File::get($path)), 2);
        preg_match_all('/^(title|summary):\s*(.+)$/m', $head, $found);
        $fields = array_combine($found[1], $found[2]);

        return [
            'slug' => substr($name, 11),
            'date' => Carbon::createFromFormat('!Y-m-d', substr($name, 0, 10)),
            'title' => $fields['title'],
            'summary' => $fields['summary'],
            'minutes' => max(1, (int) round(count(preg_split('/\s+/u', trim($body))) / self::WORDS_PER_MINUTE)),
            'html' => Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
        ];
    }
}
