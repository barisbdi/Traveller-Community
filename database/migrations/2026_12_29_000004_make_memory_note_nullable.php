<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Fotoğraflı anıda not isteğe bağlıdır. */
    public function up(): void
    {
        Schema::table('memories', fn (Blueprint $table) => $table->text('note')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('memories')->whereNull('note')->update(['note' => '']);
        Schema::table('memories', fn (Blueprint $table) => $table->text('note')->nullable(false)->change());
    }
};
