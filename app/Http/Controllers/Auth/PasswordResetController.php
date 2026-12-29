<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    /** Bağlantıyı gönderir. Hesap olmasa da aynı yanıt döner; kimin üye olduğu buradan anlaşılmaz. */
    public function store(Request $request): Response
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'email']]);
        $credentials['email'] = Str::lower($credentials['email']);

        try {
            Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            // Gitmeyen bağlantı, hemen yeniden denemeyi engellemesin.
            if ($user = Password::getUser($credentials)) {
                Password::deleteToken($user);
            }

            throw ValidationException::withMessages(['email' => __('passwords.unsent')]);
        }

        return response()->noContent();
    }

    /** Şifreyi değiştirir, açık kalan diğer oturumları kapatır ve üyeyi içeri alır. */
    public function update(ResetPasswordRequest $request): Response
    {
        $status = Password::reset($request->validated(), function (User $user, string $password) {
            $user->changePassword($password);

            event(new PasswordReset($user));
            Auth::login($user, remember: true);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => __('passwords.token')]);
        }

        $request->session()->regenerate();

        return response()->noContent();
    }
}
