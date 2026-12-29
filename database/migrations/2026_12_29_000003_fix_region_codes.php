<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Kaynak veriden gelen "AU-XAUS+00?" gibi birkaç kod adreste kullanılamıyordu; eki atılır. */
    public function up(): void
    {
        DB::table('provinces')->where('plate_code', 'like', '%+00?')->get()->each(function ($region) {
            $code = str_replace('+00?', '', $region->plate_code);

            DB::table('provinces')->where('id', $region->id)->update([
                'plate_code' => $code,
                'slug' => strtolower($code),
                'svg_path_id' => $code,
            ]);
        });
    }
};
