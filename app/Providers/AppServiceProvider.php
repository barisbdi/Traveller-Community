<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Yerelde ve testte N+1 sorgular ile yanlış alan adları hata fırlatır.
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        Gate::define('admin', fn (User $user) => $user->is_admin);

        // Adres istekten değil ayardan alınır; sahte Host başlığıyla başka siteye bağlantı ürettirilemez.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->email], absolute: false));

        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)
            ->subject('Şifreni yenile')
            ->greeting('Merhaba,')
            ->line(config('app.name').' hesabın için şifre yenileme isteği aldık.')
            ->action('Yeni şifre belirle', (ResetPassword::$createUrlCallback)($user, $token))
            ->line('Bağlantı '.config('auth.passwords.users.expire').' dakika geçerli ve bir kez kullanılabilir.')
            ->line('Bu isteği sen yapmadıysan bir şey yapmana gerek yok, şifren değişmez.')
            ->salutation('İyi yolculuklar!'));
    }
}
