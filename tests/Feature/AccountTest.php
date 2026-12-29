<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_name_and_email_can_be_changed(): void
    {
        $user = User::factory()->create(['email' => 'eski@example.com']);
        User::factory()->create(['email' => 'dolu@example.com']);
        $this->actingAs($user);

        $this->patchJson('/hesap', ['name' => 'Yeni Ad', 'username' => 'yeni', 'email' => 'eski@example.com'])->assertOk()->assertJsonPath('name', 'Yeni Ad');

        // E-posta değişimi şifre ister.
        $this->patchJson('/hesap', ['name' => 'Yeni Ad', 'username' => 'yeni', 'email' => 'yeni@example.com'])->assertJsonValidationErrors('current_password');
        $this->patchJson('/hesap', ['name' => 'Yeni Ad', 'username' => 'yeni', 'email' => 'yeni@example.com', 'current_password' => 'yanlis'])
            ->assertJsonValidationErrors(['current_password' => 'Şifre hatalı.']);
        $this->patchJson('/hesap', ['name' => 'Yeni Ad', 'username' => 'yeni', 'email' => 'dolu@example.com', 'current_password' => 'password'])
            ->assertJsonValidationErrors('email');
        $this->assertSame('eski@example.com', $user->fresh()->email);

        $this->patchJson('/hesap', ['name' => 'Yeni Ad', 'username' => 'yeni', 'email' => 'Yeni@example.com', 'current_password' => 'password'])->assertOk();
        $this->assertSame('yeni@example.com', $user->fresh()->email);
    }

    public function test_password_change_ends_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'diger', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($user);
        $new = ['password' => 'yeni-sifre', 'password_confirmation' => 'yeni-sifre'];

        $this->putJson('/hesap/sifre', ['current_password' => 'yanlis', ...$new])->assertJsonValidationErrors('current_password');
        $this->assertDatabaseHas('sessions', ['id' => 'diger']);

        $this->putJson('/hesap/sifre', ['current_password' => 'password', ...$new])->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'diger']);
        $this->assertAuthenticatedAs($user);

        $this->post('/cikis');
        $this->postJson('/giris', ['email' => $user->email, 'password' => 'yeni-sifre'])->assertNoContent();
    }

    public function test_delete_removes_everything_of_the_member_only(): void
    {
        [$user, $other] = User::factory(2)->create();
        $province = Province::firstWhere('plate_code', '34');
        foreach ([$other, $user] as $member) {
            $member->userProvinces()->create(['province_id' => $province->id, 'is_visited' => true]);
            $memory = Memory::factory()->for($member)->for($province)->create();
            $path = "memories/{$member->id}/{$province->id}/a.webp"; // fotoğraf özelliği varken eklenmiş dosya
            Storage::disk('public')->put($path, 'x');
            $memory->photos()->create(['user_id' => $member->id, 'disk_path' => $path, 'original_name' => 'a.jpg', 'sort_order' => 1]);
        }

        $this->actingAs($user);
        $this->deleteJson('/hesap', ['current_password' => 'yanlis'])->assertJsonValidationErrors('current_password');
        $this->assertModelExists($user);

        $this->deleteJson('/hesap', ['current_password' => 'password'])->assertNoContent();

        $this->assertGuest();
        $this->assertModelMissing($user);
        foreach (['user_provinces', 'memories', 'memory_photos'] as $table) {
            $this->assertDatabaseCount($table, 1)->assertDatabaseHas($table, ['user_id' => $other->id]);
        }
        $this->assertSame([], Storage::disk('public')->allFiles("memories/{$user->id}"));
        $this->assertCount(1, Storage::disk('public')->allFiles("memories/{$other->id}"));
    }

    public function test_guests_cannot_reach_account_and_registration_is_remembered(): void
    {
        $this->patchJson('/hesap')->assertUnauthorized();
        $this->putJson('/hesap/sifre')->assertUnauthorized();
        $this->deleteJson('/hesap')->assertUnauthorized();

        $this->postJson('/kayit', [
            'name' => 'Deniz', 'username' => 'deniz', 'email' => 'deniz@example.com', 'password' => 'gizli-sifre', 'password_confirmation' => 'gizli-sifre',
        ])->assertCreated()->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_privacy_page_is_public(): void
    {
        config(['rotam.contact' => 'iletisim@example.com']);
        $this->get('/gizlilik')->assertOk()->assertSee('Gizlilik')->assertSee('iletisim@example.com');
    }
}
