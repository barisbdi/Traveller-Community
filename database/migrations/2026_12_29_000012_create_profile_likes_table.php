<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Üyelerin birbirlerinin profiline verdiği beğeniler */
    public function up(): void
    {
        Schema::create('profile_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // beğenilen
            $table->foreignId('liker_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'liker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_likes');
    }
};
