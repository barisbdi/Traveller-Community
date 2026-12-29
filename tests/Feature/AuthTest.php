<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_register_logs_in(): void
    {
        $this->postJson('/kayit', [
            'name' => 'Deniz', 'username' => 'Deniz_Yolda', 'email' => 'Deniz@Example.com',
            'password' => 'gizli-sifre', 'password_confirmation' => 'gizli-sifre',
        ])->assertCreated();

        $this->assertAuthenticatedAs($user = User::firstWhere('email', 'deniz@example.com'));
        $this->assertSame('deniz_yolda', $user->username);
    }

    public function test_register_errors_are_turkish(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'username' => 'gezgin']);

        $this->postJson('/kayit', ['name' => '', 'username' => 'gezgin', 'email' => 'a@example.com', 'password' => 'kisa', 'password_confirmation' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Ad gerekli.')
            ->assertJsonValidationErrors('username')
            ->assertJsonPath('errors.email.0', 'Bu e-posta ile zaten bir hesap var.')
            ->assertJsonValidationErrors(['password' => 'Şifreler birbiriyle eşleşmiyor.']);
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->postJson('/giris', ['email' => $user->email, 'password' => 'yanlis'])
            ->assertJsonValidationErrors(['email' => 'E-posta veya şifre hatalı.']);
        $this->assertGuest();

        $this->postJson('/giris', ['email' => $user->email, 'password' => 'password'])->assertNoContent();
        $this->assertAuthenticatedAs($user);

        $this->post('/cikis')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $_) {
            $this->postJson('/giris', ['email' => $user->email, 'password' => 'yanlis']);
        }

        $this->postJson('/giris', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/tavsiyelerim')->assertRedirect('/giris');
        $this->getJson('/tavsiyelerim')->assertUnauthorized();
        $this->patchJson('/iller/34', ['is_visited' => true])->assertUnauthorized();
        $this->postJson('/iller/34/anilar', ['note' => 'x'])->assertUnauthorized();
        $this->get('/giris')->assertOk();
    }
}
