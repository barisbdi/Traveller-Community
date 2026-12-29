<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CountrySeeder extends Seeder
{
    /** Ülkeler; Türkiye yalnızca anı eklenebilsin diye buradadır, illeriyle işaretlenir. Tekrar çalıştırılabilir: ülke koduna göre ekler veya günceller. */
    public function run(): void
    {
        $countries = array_map(
            fn (array $country) => [...$country, 'type' => Province::COUNTRY],
            File::json(database_path('data/countries.json')),
        );

        Province::upsert($countries, uniqueBy: ['plate_code'], update: ['name', 'slug', 'svg_path_id', 'type']);
    }
}
