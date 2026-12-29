<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yazanın henüz görmediği onay veya ret
        Schema::table('recommendations', fn (Blueprint $table) => $table->boolean('is_decision_new')->default(false)->after('status'));

        Schema::create('recommendation_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recommendation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('resolved_at')->nullable(); // yönetici baktı
            $table->timestamps();

            // Bir üye bir tavsiyeyi bir kez bildirir; bakılan bildirim yinelenemez.
            $table->unique(['recommendation_id', 'user_id']);
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_reports');
        Schema::table('recommendations', fn (Blueprint $table) => $table->dropColumn('is_decision_new'));
    }
};
