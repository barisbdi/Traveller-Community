<?php

use App\Models\User;
use Database\Seeders\ExampleSeeder;
use Illuminate\Support\Facades\Artisan;

Artisan::command('rotam:admin {email} {--kaldir : Yöneticiliği geri alır}', function (string $email) {
    $user = User::firstWhere('email', $email);

    if (! $user) {
        $this->error('Bu e-postayla kayıtlı üye yok.');

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('kaldir')])->save();
    $this->info($user->is_admin ? "{$user->name} artık yönetici." : "{$user->name} artık yönetici değil.");
})->purpose('Üyeye tavsiyeleri onaylama yetkisi verir');

Artisan::command('rotam:ornekler {--kaldir : Örnek üyeleri ve tavsiyelerini siler}', function () {
    if ($this->option('kaldir')) {
        $this->info(ExampleSeeder::remove().' örnek üye silindi.');

        return 0;
    }

    if (app()->isProduction()) {
        $this->error('Örnek tavsiyeler gerçek ziyaretçilere gösterilmez; yayındaki sitede eklenmez.');

        return 1;
    }

    (new ExampleSeeder)->run();
    $this->info('Örnek üyeler ve tavsiyeler eklendi. Silmek için: php artisan rotam:ornekler --kaldir');
})->purpose('Denemek için örnek üye ve tavsiye ekler');
