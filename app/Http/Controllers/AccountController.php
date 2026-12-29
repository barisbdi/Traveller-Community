<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Üyenin kendi hesabı. E-posta, şifre ve silme için mevcut şifre istenir. */
class AccountController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower($request->email)]);
        }

        if (is_string($request->username)) {
            $request->merge(['username' => Str::lower($request->username)]);
        }

        $data = $request->validate([
            'username' => ['required', ...User::usernameRules($user)],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'current_password' => $request->email === $user->email ? ['exclude'] : ['required', 'current_password'],
        ]);

        if ($data['email'] !== $user->email) {
            Password::deleteToken($user); // eski adrese giden bağlantı geçersiz kalır
        }

        $user->update(['name' => $data['name'], 'username' => $data['username'], 'email' => $data['email']]);

        return response()->json($user->only('name', 'username', 'email'));
    }

    public function updatePassword(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        $user = $request->user();
        $user->changePassword($data['password']);
        Auth::login($user, remember: true);

        return response()->noContent();
    }

    /** Hesabı ve anıları (eski fotoğraf dosyalarıyla) kalıcı olarak siler. */
    public function destroy(Request $request, PhotoStorage $storage): Response
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::guard('web')->logout();

        DB::transaction(function () use ($user, $storage) {
            Password::deleteToken($user);
            $user->endSessions();
            $user->delete(); // işaretler ve anılar da birlikte silinir

            DB::afterCommit(fn () => $storage->deleteFor($user));
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
