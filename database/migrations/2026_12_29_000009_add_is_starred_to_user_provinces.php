<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Yıldız, gidildi işaretinden bağımsızdır: gitmek istenen yer de yıldızlanabilir. */
    public function up(): void
    {
        Schema::table('user_provinces', fn (Blueprint $table) => $table->boolean('is_starred')->default(false)->after('is_visited'));
    }

    public function down(): void
    {
        Schema::table('user_provinces', fn (Blueprint $table) => $table->dropColumn('is_starred'));
    }
};
