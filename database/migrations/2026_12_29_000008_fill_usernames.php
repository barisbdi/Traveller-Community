<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Kullanıcı adı artık kayıtta kendiliğinden oluşur; önceki üyelerinki burada tamamlanır. */
    public function up(): void
    {
        User::query()->whereNull('username')->eachById(
            fn (User $user) => $user->forceFill(['username' => User::freeUsername($user->name)])->save(),
        );
    }

    public function down(): void {}
};
