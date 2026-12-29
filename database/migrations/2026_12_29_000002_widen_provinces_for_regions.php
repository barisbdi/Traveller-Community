<?php

use App\Models\Province;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ülkelerin il/eyaletleri de bu tabloda durur; kodları ülke koduyla başlar (DE-BY). */
    public function up(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            $table->string('plate_code', 12)->change();
            $table->string('name', 100)->change();
            $table->string('svg_path_id', 12)->change();
        });
    }

    public function down(): void
    {
        DB::table('provinces')->where('type', Province::REGION)->delete();

        Schema::table('provinces', function (Blueprint $table) {
            $table->char('plate_code', 2)->change();
            $table->string('name', 50)->change();
            $table->string('svg_path_id', 10)->change();
        });
    }
};
