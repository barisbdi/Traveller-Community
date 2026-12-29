<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private const NEW = ['password' => 'yeni-sifre', 'password_confirmation' => 'yeni-sifre'];

    public function test_link_is_mailed_in_turkish_and_opens_the_reset_dialog(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'deniz@example.com']);

        // Sahte Host başlığı bağlantının adresini değiştiremez.
        $this->withHeader('Host', 'kotu.example')->postJson('/sifremi-unuttum', ['email' => 'Deniz@Example.com'])->assertNoContent();

        Notification::assertSentTo($user, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);
            $html = (string) $mail->render();

            $this->assertStringStartsWith(config('app.url').'/sifre-yenile/', $mail->actionUrl);
            $this->assertStringContainsString('60 dakika', $html);
            $this->assertStringNotContainsString('having trouble', $html);
            $this->assertStringNotContainsString('rights reserved', $html);
            $this->get(substr($mail->actionUrl, strlen(config('app.url'))))
                ->assertOk()->assertSee($notification->token)->assertSee('deniz@example.com');

            return true;
        });
    }

    public function test_unknown_address_gets_the_same_answer(): void
    {
        Notification::fake();

        $this->postJson('/sifremi-unuttum', ['email' => 'yok@example.com'])->assertNoContent();
        $this->postJson('/sifremi-unuttum', ['email' => 'bozuk'])->assertJsonValidationErrors('email');

        Notification::assertNothingSent();
    }

    public function test_reset_changes_password_logs_in_and_ends_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        [$user, $other] = User::factory(2)->create();
        foreach ([$user, $other] as $member) {
            DB::table('sessions')->insert(['id' => "s{$member->id}", 'user_id' => $member->id, 'payload' => '', 'last_activity' => time()]);
        }
        $body = ['token' => Password::createToken($user), 'email' => $user->email, ...self::NEW];

        $this->postJson('/sifre-yenile', $body)->assertNoContent();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('sessions', ['id' => "s{$user->id}"]);
        $this->assertDatabaseHas('sessions', ['id' => "s{$other->id}"]);

        $this->post('/cikis');
        $this->postJson('/sifre-yenile', $body)->assertJsonValidationErrors('token'); // tek kullanımlık
        $this->postJson('/giris', ['email' => $user->email, 'password' => 'yeni-sifre'])->assertNoContent();
    }

    public function test_token_works_only_for_its_owner_and_only_for_an_hour(): void
    {
        [$user, $other] = User::factory(2)->create();
        $token = Password::createToken($user);

        $wrong = $this->postJson('/sifre-yenile', ['token' => $token, 'email' => $other->email, ...self::NEW])->assertUnprocessable();
        $unknown = $this->postJson('/sifre-yenile', ['token' => $token, 'email' => 'yok@example.com', ...self::NEW])->assertUnprocessable();
        $this->assertSame($wrong->json(), $unknown->json());

        $this->travel(61)->minutes();
        $this->postJson('/sifre-yenile', ['token' => $token, 'email' => $user->email, ...self::NEW])->assertJsonValidationErrors('token');
        $this->assertGuest();
    }
}
