<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 20)->nullable()->unique()->after('name');
            $table->boolean('is_admin')->default(false);
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('province_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->string('status', 10)->default('pending');
            $table->timestamps();

            $table->unique(['user_id', 'province_id']);
            $table->index(['province_id', 'status']);
            $table->index('status');
        });

        Schema::create('recommendation_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recommendation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('value'); // 1 beğendi, -1 beğenmedi
            $table->timestamps();

            // Bir üyenin bir tavsiyeye tek oyu olur.
            $table->unique(['recommendation_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_votes');
        Schema::dropIfExists('recommendations');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'is_admin']);
        });
    }
};
