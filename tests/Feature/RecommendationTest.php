<?php

namespace Tests\Feature;

use App\Models\Province;
use App\Models\Recommendation;
use App\Models\RecommendationVote;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    private const BODY = 'Galata Kulesi’ne sabah erken gidin.';

    public function test_recommendation_is_listed_only_after_admin_approval(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $author->update(['username' => 'yazar_1']);
        $id = $this->recommend($author)->assertCreated()->json('id');

        $this->actingAs($reader)->getJson('/iller/34/tavsiyeler')->assertExactJson([]);
        $this->actingAs($author)->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.status', 'pending')->assertJsonPath('0.is_mine', true);
        $this->actingAs($reader);
        $this->putJson("/tavsiyeler/{$id}/oy", ['value' => 1])->assertNotFound();

        $this->decide($id, 'approved')->assertOk()->assertJsonPath('pending', 0);

        $this->actingAs($reader)->getJson('/iller/34/tavsiyeler')->assertExactJson([[
            'id' => $id, 'username' => 'yazar_1', 'photo' => null, 'body' => self::BODY, 'created_at' => Recommendation::find($id)->created_at->toIso8601String(), 'plate' => '34', 'place' => 'İstanbul', 'likes' => 0, 'dislikes' => 0, 'my_vote' => 0, 'is_saved' => false, 'is_reported' => false, 'is_mine' => false,
        ]]);
        $this->getJson('/iller/06/tavsiyeler')->assertExactJson([]);
        $this->actingAs($author)->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.status', 'approved');

        // Yayından kaldırılan artık görünmez; yazan onu Tavsiyelerim'de görür.
        $this->decide($id, 'rejected')->assertOk();
        $this->actingAs($author)->getJson('/iller/34/tavsiyeler')->assertExactJson([]);
        $this->getJson('/tavsiyelerim')->assertJsonPath('0.status', 'rejected');
        $this->actingAs($reader)->getJson('/iller/34/tavsiyeler')->assertExactJson([]);
    }

    public function test_only_visitors_can_recommend_and_as_often_as_they_like(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/iller/34/tavsiyeler', ['body' => self::BODY])->assertJsonValidationErrors('form');
        $this->postJson('/iller/TR/tavsiyeler', ['body' => self::BODY])->assertJsonValidationErrors('form');

        $this->recommend($user)->assertCreated();
        $this->recommend($user, 'Vapurla karşıya geçin.')->assertCreated();
        $this->getJson('/iller/34/tavsiyeler')->assertJsonCount(2);
        $this->getJson('/iller/34')->assertJsonPath('state.advice_count', 2);

        $this->postJson('/iller/TR/tavsiyeler', ['body' => self::BODY])->assertCreated(); // ili gezildi
        $this->postJson('/iller/34/tavsiyeler', ['body' => 'kısa'])->assertJsonValidationErrors('body');
        $this->putJson('/tavsiyeler/'.Recommendation::first()->id, ['body' => 'Değişmiş metin.'])->assertMethodNotAllowed();
    }

    public function test_username_is_generated_and_changed_from_account(): void
    {
        $names = fn (string $name) => User::factory()->create(['name' => $name])->username;
        $this->assertSame('ayse', $names('Ayşe Yılmaz'));
        $this->assertMatchesRegularExpression('/^ayse\d{3,5}$/', $names('Ayşe Demir'));
        $this->assertSame('gezgin', $names('李'));
        $this->assertNotSame('admin', $names('Admin'));

        [$user, $other] = User::factory(2)->create();
        $id = $this->recommend($user)->json('id');
        $this->decide($id, 'approved')->assertOk();

        // Yayında tavsiyesi varken de değişir, eski tavsiyelerde yenisi görünür.
        $save = fn (?string $username) => $this->actingAs($user)->patchJson('/hesap', ['name' => 'x', 'email' => $user->email, 'username' => $username]);
        foreach (['', 'ab', 'boşluk var', 'çağrı', 'Admin'] as $bad) {
            $save($bad)->assertJsonValidationErrors('username');
        }
        $save('AYSE')->assertJsonValidationErrors(['username' => 'Bu kullanıcı adı alınmış.']);
        $save('Yeni_Ad')->assertOk()->assertJsonPath('username', 'yeni_ad');
        $this->actingAs($other)->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.username', 'yeni_ad');
    }

    public function test_examples_can_be_added_and_removed(): void
    {
        $member = User::factory()->create();
        $this->artisan('rotam:ornekler')->assertSuccessful();
        $this->artisan('rotam:ornekler')->assertSuccessful(); // yinelenince çoğalmaz
        $this->assertSame(7, User::count());
        $this->actingAs($member)->getJson('/iller/34/tavsiyeler')->assertJsonCount(3);

        $this->artisan('rotam:ornekler', ['--kaldir' => true])->assertSuccessful();
        $this->assertModelExists($member);
        $this->assertSame(1, User::count());
        $this->assertDatabaseCount('recommendations', 0)->assertDatabaseCount('recommendation_votes', 0);

        $this->app['env'] = 'production';
        $this->artisan('rotam:ornekler')->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_each_member_has_one_vote(): void
    {
        [$author, $a, $b] = User::factory(3)->create();
        $id = $this->recommend($author)->json('id');
        $this->decide($id, 'approved');
        $vote = fn (User $user, mixed $value) => $this->actingAs($user)->putJson("/tavsiyeler/{$id}/oy", ['value' => $value]);

        $vote($a, 1)->assertExactJson(['likes' => 1, 'dislikes' => 0, 'my_vote' => 1]);
        $vote($a, 1)->assertJsonPath('likes', 1);
        $vote($b, 1)->assertJsonPath('likes', 2);
        $vote($a, -1)->assertExactJson(['likes' => 1, 'dislikes' => 1, 'my_vote' => -1]);
        $this->assertSame(2, RecommendationVote::count());
        $this->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.my_vote', -1);
        $vote($a, 0)->assertExactJson(['likes' => 1, 'dislikes' => 0, 'my_vote' => 0]);

        $vote($a, 5)->assertJsonValidationErrors('value');
        $vote($author, 1)->assertForbidden();
        $this->assertSame(1, RecommendationVote::count());
    }

    public function test_best_rated_comes_first(): void
    {
        $ids = [];
        foreach (User::factory(3)->create() as $author) {
            $ids[] = $id = $this->recommend($author)->json('id');
            $this->decide($id, 'approved');
        }
        $this->actingAs(User::factory()->create());
        $this->putJson("/tavsiyeler/{$ids[2]}/oy", ['value' => -1]);
        $this->putJson("/tavsiyeler/{$ids[0]}/oy", ['value' => 1]);

        $this->assertSame([$ids[0], $ids[1], $ids[2]], $this->getJson('/iller/34/tavsiyeler')->json('*.id'));
    }

    public function test_review_is_admin_only_and_deleting_is_owner_only(): void
    {
        [$author, $other] = User::factory(2)->create();
        $id = $this->recommend($author)->json('id');

        foreach ([$author, $other] as $member) {
            $this->actingAs($member)->getJson('/yonetim/tavsiyeler?status=pending')->assertForbidden();
            $this->patchJson("/yonetim/tavsiyeler/{$id}", ['status' => 'approved'])->assertForbidden();
            $this->get('/')->assertDontSee('Tavsiye onayı');
        }
        $this->deleteJson("/tavsiyeler/{$id}")->assertNotFound();

        $this->actingAs($this->admin())->get('/')->assertSee('Tavsiye onayı');
        $this->getJson('/yonetim/tavsiyeler?status=pending')->assertJsonPath('pending', 1)->assertJsonPath('items.0.place', 'İstanbul')->assertJsonMissingPath('items.0.email');

        $this->actingAs($author)->deleteJson("/tavsiyeler/{$id}")->assertNoContent();
        $this->assertDatabaseCount('recommendations', 0);

        auth()->logout();
        $this->putJson("/tavsiyeler/{$id}/oy", ['value' => 1])->assertUnauthorized();
        $this->getJson('/yonetim/tavsiyeler?status=pending')->assertUnauthorized();
    }

    public function test_guests_read_approved_recommendations_but_cannot_act(): void
    {
        $author = User::factory()->create();
        $shown = $this->recommend($author)->json('id');
        $this->recommend($author, 'Onay bekleyen tavsiye.');
        $this->decide($shown, 'approved');
        $author->memories()->make(['note' => 'Gizli anı'])->province()->associate(Province::firstWhere('plate_code', '34'))->save();
        auth()->logout();

        $this->getJson('/iller/34/tavsiyeler')->assertJsonCount(1)->assertJsonPath('0.id', $shown)->assertJsonPath('0.is_mine', false);
        $this->getJson('/tavsiyeler')->assertJsonCount(1, 'items')->assertJsonPath('items.0.place', 'İstanbul')->assertJsonPath('more', false);
        $this->getJson('/iller/34')->assertJsonPath('visitors_count', 1)
            ->assertJsonPath('memories', [])->assertJsonPath('state.is_visited', false);

        foreach (['oy', 'yildiz', 'bildirim'] as $action) {
            $this->putJson("/tavsiyeler/{$shown}/{$action}")->assertUnauthorized();
        }
        $this->postJson('/iller/34/tavsiyeler', ['body' => self::BODY])->assertUnauthorized();
        $this->postJson('/iller/34/anilar', ['note' => 'x'])->assertUnauthorized();
        $this->patchJson('/iller/34', ['is_starred' => true])->assertUnauthorized();
    }

    public function test_all_recommendations_come_in_pages(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 23) as $i) {
            $this->decide($this->recommend($user, "Tavsiye metni {$i}")->json('id'), 'approved');
        }
        $first = $this->getJson('/tavsiyeler')->assertJsonCount(20, 'items')->assertJsonPath('more', true);
        $this->getJson('/tavsiyeler?before='.$first->json('items.19.id'))->assertJsonCount(3, 'items')->assertJsonPath('more', false);
    }

    public function test_reports_reach_admin_once(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $id = $this->recommend($author)->json('id');
        $report = fn (User $user) => $this->actingAs($user)->putJson("/tavsiyeler/{$id}/bildirim");
        $reported = fn () => $this->actingAs($this->admin())->getJson('/yonetim/tavsiyeler?status=reported')->assertOk();

        $report($reader)->assertNotFound(); // yayında değil
        $this->decide($id, 'approved');
        $report($author)->assertForbidden();
        $report($reader)->assertNoContent();
        $report($reader)->assertNoContent();
        $this->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.is_reported', true);
        $reported()->assertJsonPath('reported', 1)->assertJsonPath('items.0.reports', 1);

        // Yayında kalsın: bildirim kapanır, aynı üye yeniden bildiremez, yazana sonuç bildirimi gitmez.
        Recommendation::query()->update(['is_decision_new' => false]);
        $this->decide($id, 'approved')->assertJsonPath('reported', 0);
        $this->assertFalse(Recommendation::find($id)->is_decision_new);
        $report($reader)->assertNoContent();
        $reported()->assertJsonPath('items', []);

        $report(User::factory()->create());
        $this->decide($id, 'rejected')->assertJsonPath('reported', 0);
        $this->getJson('/iller/34/tavsiyeler')->assertExactJson([]);
    }

    public function test_author_is_told_about_the_decision(): void
    {
        [$author, $other] = User::factory(2)->create();
        $id = $this->recommend($author)->json('id');
        $this->actingAs($author)->get('/')->assertSee('"newDecisions":0', false);
        $this->decide($id, 'approved');

        $this->actingAs($author)->get('/')->assertSee('"newDecisions":1', false)->assertSee('"advised":"34"', false);
        $this->getJson('/tavsiyelerim')->assertJsonPath('0.is_decision_new', true);
        $this->actingAs($other)->putJson('/tavsiyelerim/goruldu')->assertNoContent();
        $this->assertTrue(Recommendation::find($id)->is_decision_new);
        $this->actingAs($author)->putJson('/tavsiyelerim/goruldu')->assertNoContent();
        $this->getJson('/tavsiyelerim')->assertJsonPath('0.is_decision_new', false);
    }

    public function test_admin_cannot_be_self_assigned(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson('/hesap', ['name' => 'x', 'username' => 'xyz', 'email' => $user->email, 'is_admin' => true])->assertOk();
        $this->assertFalse($user->fresh()->is_admin);

        $this->artisan('rotam:admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->artisan('rotam:admin', ['email' => $user->email, '--kaldir' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
        $this->artisan('rotam:admin', ['email' => 'yok@example.com'])->assertFailed();
    }

    public function test_account_deletion_removes_recommendations_and_votes(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $id = $this->recommend($author)->json('id');
        $this->decide($id, 'approved');
        $this->actingAs($reader)->putJson("/tavsiyeler/{$id}/oy", ['value' => 1])->assertOk();

        $this->actingAs($author)->deleteJson('/hesap', ['current_password' => 'password'])->assertNoContent();
        $this->assertDatabaseCount('recommendations', 0)->assertDatabaseCount('recommendation_votes', 0);
    }

    public function test_starred_recommendations_are_saved_per_member(): void
    {
        [$author, $reader, $other] = User::factory(3)->create();
        $id = $this->recommend($author)->json('id');
        $this->actingAs($reader)->putJson("/tavsiyeler/{$id}/yildiz")->assertNotFound(); // henüz onaylanmadı
        $this->decide($id, 'approved');

        $this->actingAs($reader)->putJson("/tavsiyeler/{$id}/yildiz")->assertNoContent();
        $this->putJson("/tavsiyeler/{$id}/yildiz")->assertNoContent();
        $this->assertDatabaseCount('recommendation_saves', 1);
        $this->getJson('/kaydettiklerim')->assertJsonCount(1)->assertJsonPath('0.id', $id)->assertJsonPath('0.is_saved', true)->assertJsonMissingPath('0.status');
        $this->getJson('/iller/34')->assertJsonPath('state.saved_count', 1)->assertJsonPath('state.advice_count', 0);
        $this->actingAs($other)->getJson('/kaydettiklerim')->assertExactJson([]);
        $this->getJson('/iller/34/tavsiyeler')->assertJsonPath('0.is_saved', false);

        // Yayından kalkan, kaydedenlere de görünmez.
        $this->decide($id, 'rejected');
        $this->actingAs($reader)->getJson('/kaydettiklerim')->assertExactJson([]);
        $this->getJson('/iller/34')->assertJsonPath('state.saved_count', 0);
        $this->deleteJson("/tavsiyeler/{$id}/yildiz")->assertNoContent();
        $this->assertDatabaseCount('recommendation_saves', 0);
    }

    public function test_own_recommendations_are_listed_and_counted(): void
    {
        [$author, $other] = User::factory(2)->create();
        $id = $this->recommend($author)->json('id');
        $this->visit($author, 'IT-RM');
        $this->postJson('/iller/IT-RM/tavsiyeler', ['body' => self::BODY])->assertCreated();

        $this->getJson('/tavsiyelerim')->assertJsonCount(2)->assertJsonPath('0.status', 'pending');
        $this->getJson('/iller/34')->assertJsonPath('state.advice_count', 1);
        $this->actingAs($other)->getJson('/tavsiyelerim')->assertExactJson([]);

        $this->actingAs($author)->deleteJson("/tavsiyeler/{$id}")->assertNoContent();
        $this->getJson('/tavsiyelerim')->assertJsonCount(1)->assertJsonPath('0.plate', 'IT-RM');
    }

    private function visit(User $user, string $plate): void
    {
        $user->userProvinces()->updateOrCreate(['province_id' => Province::firstWhere('plate_code', $plate)->id], ['is_visited' => true]);
    }

    private function recommend(User $user, string $body = self::BODY)
    {
        $this->visit($user, '34');

        return $this->actingAs($user)->withoutMiddleware(ThrottleRequests::class)
            ->postJson('/iller/34/tavsiyeler', ['body' => $body]);
    }

    private function admin(): User
    {
        return tap(User::factory()->create())->forceFill(['is_admin' => true]);
    }

    private function decide(int $id, string $status)
    {
        return $this->actingAs($this->admin())->patchJson("/yonetim/tavsiyeler/{$id}", compact('status'));
    }

    public function test_unmarking_a_place_deletes_own_advice_there_only_after_consent(): void
    {
        [$user, $other] = User::factory(2)->create();
        $add = function (User $author, string $plate) {
            $place = Province::firstWhere('plate_code', $plate);
            $author->userProvinces()->create(['province_id' => $place->id, 'is_visited' => true]);
            $author->recommendations()->make(['body' => self::BODY])->forceFill(['province_id' => $place->id, 'status' => 'approved'])->save();
        };
        $add($user, '34');
        $add($user, '06');
        $add($other, '34');

        $this->actingAs($user)->patchJson('/iller/34', ['is_visited' => false])->assertJsonValidationErrors('is_visited');
        $this->assertSame(2, $user->recommendations()->count());
        $this->patchJson('/iller/34', ['color' => null, 'delete_advice' => true])->assertJsonPath('state.advice_count', 1);

        $this->patchJson('/iller/34', ['is_visited' => false, 'delete_advice' => true])->assertOk()
            ->assertJsonPath('state.is_visited', false)->assertJsonPath('state.advice_count', 0);
        $this->assertSame(1, $user->recommendations()->count());
        $this->assertSame(1, $other->recommendations()->count());
    }
}
