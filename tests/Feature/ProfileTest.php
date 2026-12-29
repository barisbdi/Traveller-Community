<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Province;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    public function test_profile_shows_visits_and_published_recommendations_but_nothing_private(): void
    {
        $user = User::factory()->create(['name' => 'Ayşe Gizlisoy', 'username' => 'ayse_gezer', 'email' => 'gizli@example.com']);
        $province = Province::firstWhere('plate_code', '34');
        $user->userProvinces()->create(['province_id' => $province->id, 'is_visited' => true, 'visited_at' => '2024-05-06']);
        $user->userProvinces()->create(['province_id' => Province::firstWhere('plate_code', '06')->id, 'is_visited' => false, 'is_starred' => true]);
        Memory::factory()->for($user)->create(['province_id' => $province->id, 'note' => 'Gizli anı metni']);
        foreach ([Recommendation::APPROVED, Recommendation::PENDING, Recommendation::REJECTED] as $status) {
            $item = $user->recommendations()->make(['body' => "Tavsiye {$status}"]);
            $item->province()->associate($province)->forceFill(['status' => $status])->save();
        }

        $response = $this->getJson('/profil/ayse_gezer')->assertOk()
            ->assertJsonPath('places', [['plate' => '34', 'name' => 'İstanbul']])
            ->assertJsonCount(1, 'items')->assertJsonPath('items.0.body', 'Tavsiye approved')
            ->assertJsonPath('is_mine', false)->assertJsonPath('likes', 0);
        foreach (['Gizlisoy', 'gizli@example.com', 'Gizli anı', '2024-05-06'] as $secret) {
            $this->assertStringNotContainsString($secret, json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        }

        $this->actingAs($user)->getJson('/profil/ayse_gezer')->assertJsonPath('is_mine', true)->assertJsonCount(1, 'items');
        $this->getJson('/profil/olmayan_uye')->assertNotFound();
    }

    public function test_profile_link_opens_the_page_and_raw_address_redirects_to_it(): void
    {
        User::factory()->create(['name' => 'Ayşe Gizlisoy', 'username' => 'ayse_gezer', 'email' => 'gizli@example.com']);

        $this->get('/@ayse_gezer')->assertOk()
            ->assertSee('<title>@ayse_gezer', false)->assertSee('"profile":"ayse_gezer"', false)
            ->assertDontSee('Gizlisoy')->assertDontSee('gizli@example.com');
        $this->get('/profil/ayse_gezer')->assertRedirect('/@ayse_gezer');
        $this->get('/@olmayan_uye')->assertNotFound();
        $this->get('/')->assertSee('"profile":null', false);
    }

    public function test_member_changes_own_photo_and_bio(): void
    {
        $user = User::factory()->create();
        $url = "/profil/{$user->username}";
        $photo = 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('a.png', 600, 300)->getContent());
        $this->patchJson('/profil', ['bio' => 'x'])->assertUnauthorized();

        $first = $this->actingAs($user)->patchJson('/profil', ['bio' => 'Yolda.', 'photo' => $photo])->assertOk()->json('photo');
        $this->assertCount(1, Storage::disk('local')->allFiles('avatars'));
        $image = $this->get($first)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->streamedContent();
        $this->assertSame([400, 400], array_slice(getimagesizefromstring($image), 0, 2));

        // Fotoğraf gönderilmezse kalır, yenisi gelince eskisi silinir.
        $this->patchJson('/profil', ['bio' => 'Yine yolda.'])->assertJsonPath('photo', $first);
        $second = $this->patchJson('/profil', ['bio' => null, 'photo' => $photo])->json('photo');
        $this->get($first)->assertNotFound();
        auth()->logout();
        $this->getJson($url)->assertJsonPath('photo', $second)->assertJsonPath('bio', null);

        $this->actingAs($user)->patchJson('/profil', ['bio' => str_repeat('a', 161)])->assertJsonValidationErrors('bio');
        $this->patchJson('/profil', ['bio' => 'x', 'photo' => 'data:image/png;base64,'.base64_encode('<?php echo 1;')])->assertJsonValidationErrors('photo');
        $this->assertCount(1, Storage::disk('local')->allFiles('avatars'));

        $this->deleteJson('/hesap', ['current_password' => 'password'])->assertNoContent();
        $this->assertCount(0, Storage::disk('local')->allFiles('avatars'));
    }

    public function test_social_links_accept_usernames_and_addresses_but_nothing_unsafe(): void
    {
        $user = User::factory()->create();
        $save = fn (array $links) => $this->actingAs($user)->patchJson('/profil', ['bio' => null, 'links' => $links]);

        $save(['x' => '@gezgin', 'instagram' => 'https://instagram.com/gez.gin/?hl=tr', 'facebook' => 'facebook.com/profile.php?id=12345', 'linkedin' => 'ayse-gezer', 'website' => 'ornek.com/blog'])
            ->assertOk()->assertJsonPath('links', [
                'x' => 'https://x.com/gezgin',
                'instagram' => 'https://www.instagram.com/gez.gin',
                'facebook' => 'https://www.facebook.com/profile.php?id=12345',
                'linkedin' => 'https://www.linkedin.com/in/ayse-gezer',
                'website' => 'https://ornek.com/blog',
            ]);
        $this->getJson("/profil/{$user->username}")->assertJsonPath('links.x', 'https://x.com/gezgin');
        $save(['x' => 'https://twitter.com/gezgin', 'linkedin' => 'https://tr.linkedin.com/company/rotam'])
            ->assertJsonPath('links', ['x' => 'https://x.com/gezgin', 'linkedin' => 'https://www.linkedin.com/company/rotam']);

        foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://ornek.com', 'https://', 'yalnizkelime', 'https://iyi.com@kotu.com', 'https://a.com/" onclick="x'] as $bad) {
            $save(['website' => $bad])->assertJsonValidationErrors('links.website');
        }
        $save(['x' => 'https://kotu.com/x.com/gezgin'])->assertJsonValidationErrors('links.x');
        $save(['instagram' => 'https://kotuinstagram.com/a'])->assertJsonValidationErrors('links.instagram');
        $save(['tiktok' => 'a'])->assertJsonValidationErrors('links');
        $this->assertSame('https://x.com/gezgin', $user->fresh()->links['x']);

        $admin = tap(User::factory()->create())->forceFill(['is_admin' => true]);
        $this->actingAs($admin)->deleteJson("/yonetim/profiller/{$user->username}/baglantilar")->assertOk();
        $this->assertNull($user->fresh()->links);
    }

    public function test_only_admin_removes_photo_and_bio_of_others(): void
    {
        [$user, $other] = User::factory(2)->create();
        $admin = tap(User::factory()->create())->forceFill(['is_admin' => true]);
        $photo = 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('a.png', 50, 50)->getContent());
        $this->actingAs($user)->patchJson('/profil', ['bio' => 'Uygunsuz', 'photo' => $photo])->assertOk();
        $url = "/yonetim/profiller/{$user->username}";

        $this->deleteJson("{$url}/foto")->assertForbidden();
        $this->actingAs($other)->deleteJson("{$url}/biyografi")->assertForbidden();
        $this->actingAs($other)->get('/')->assertDontSee('Biyografiyi kaldır');

        $this->actingAs($admin)->deleteJson("{$url}/foto")->assertOk()->assertJson(['photo' => null, 'bio' => 'Uygunsuz']);
        $this->assertCount(0, Storage::disk('local')->allFiles('avatars'));
        $this->deleteJson("{$url}/biyografi")->assertJsonPath('bio', null);
        $this->deleteJson("{$url}/username")->assertNotFound();
    }

    public function test_photo_is_shown_next_to_advice(): void
    {
        $user = User::factory()->create()->forceFill(['photo' => str_repeat('a', 40).'.jpg']);
        $user->save();
        $place = Province::firstWhere('plate_code', '34');
        $user->recommendations()->make(['body' => 'Vapura binin.'])->forceFill(['province_id' => $place->id, 'status' => 'approved'])->save();

        $this->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.photo', '/profil-foto/'.$user->photo);
        $admin = tap(User::factory()->create())->forceFill(['is_admin' => true]);
        $this->actingAs($admin)->getJson('/yonetim/tavsiyeler?status=approved')->assertJsonPath('items.0.photo', '/profil-foto/'.$user->photo);
    }

    public function test_members_like_each_others_profiles_once(): void
    {
        [$user, $fan] = User::factory(2)->create();
        $url = "/profil/{$user->username}";

        $this->putJson("{$url}/begeni")->assertUnauthorized();
        $this->actingAs($fan)->putJson("{$url}/begeni")->assertOk()->assertJsonPath('likes', 1);
        $this->putJson("{$url}/begeni")->assertJsonPath('likes', 1)->assertJsonPath('is_liked', true);
        $this->getJson($url)->assertJsonPath('likes', 1)->assertJsonPath('is_liked', true);

        $this->actingAs($user)->putJson("{$url}/begeni")->assertForbidden();
        $this->getJson($url)->assertJsonPath('likes', 1)->assertJsonPath('is_liked', false);

        $this->actingAs($fan)->deleteJson("{$url}/begeni")->assertJsonPath('likes', 0)->assertJsonPath('is_liked', false);
        $this->putJson("{$url}/begeni");
        $fan->delete();
        $this->assertDatabaseCount('profile_likes', 0);
    }
}
