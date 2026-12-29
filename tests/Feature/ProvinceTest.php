<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProvinceTest extends TestCase
{
    public function test_mark_recolor_and_unmark(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->patchJson('/iller/34', ['is_visited' => true])->assertOk()
            ->assertJsonPath('state.is_visited', true)->assertJsonPath('state.color', null);
        $this->patchJson('/iller/34', ['color' => '#0ea5e9', 'visited_at' => '2020-05-01'])->assertOk()
            ->assertJsonPath('state', ['is_visited' => true, 'is_starred' => false, 'color' => '#0ea5e9', 'visited_at' => '2020-05-01', 'memories_count' => 0, 'advice_count' => 0, 'saved_count' => 0]);
        $this->patchJson('/iller/34', ['is_visited' => false])->assertJsonPath('state.is_visited', false);
        $this->patchJson('/iller/34', ['color' => null])->assertJsonPath('state.color', null);

        $this->assertDatabaseCount('user_provinces', 1);
    }

    public function test_places_can_be_starred_whether_visited_or_not(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['34', 'JP', 'IT-RM', 'TR'] as $code) {
            $this->patchJson("/iller/{$code}", ['is_starred' => true])->assertOk()
                ->assertJsonPath('state.is_starred', true)->assertJsonPath('state.is_visited', false);
        }
        // Yıldız gidildi sayılmaz.
        $this->postJson('/iller/34/tavsiyeler', ['body' => 'Vapurla karşıya geçin.'])->assertJsonValidationErrors('form');

        $this->patchJson('/iller/34', ['is_visited' => true])->assertJsonPath('state.is_starred', true);
        $this->patchJson('/iller/34', ['is_starred' => false])->assertJsonPath('state.is_starred', false)->assertJsonPath('state.is_visited', true);

        // Başkasının yıldızı görünmez.
        $this->actingAs(User::factory()->create())->getJson('/iller/JP')->assertJsonPath('state.is_starred', false);
    }

    public function test_shows_how_many_members_visited(): void
    {
        [$first, $second] = User::factory(2)->create();
        $mark = fn (User $user, string $code, bool $visited = true) => $this->actingAs($user)->patchJson("/iller/{$code}", ['is_visited' => $visited]);

        $mark($first, '34')->assertJsonPath('visitors_count', 1);
        $mark($first, '06');
        $mark($second, '34')->assertJsonPath('visitors_count', 2);
        $this->getJson('/iller/06')->assertJsonPath('visitors_count', 1);
        $this->getJson('/iller/TR')->assertJsonPath('visitors_count', 2); // iki ile giden bir kez sayılır
        $this->patchJson('/iller/JP', ['is_starred' => true])->assertJsonPath('visitors_count', 0);

        // Ülkesinin işareti kalkan bölge sayılmaz.
        $mark($first, 'IT');
        $mark($first, 'IT-RM')->assertJsonPath('visitors_count', 1);
        $mark($first, 'IT', false)->assertJsonPath('visitors_count', 0);
        $this->getJson('/iller/IT-RM')->assertJsonPath('visitors_count', 0);
        $mark($second, '34', false)->assertJsonPath('visitors_count', 1);
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_values(array $data): void
    {
        $this->actingAs(User::factory()->create())
            ->patchJson('/iller/34', $data)->assertJsonValidationErrors(array_key_first($data));
    }

    public static function invalid(): array
    {
        return [
            [['color' => 'red']],
            [['color' => '#fff']],
            [['color' => '#12345g']],
            [['color' => 'red;}</style>']],
            [['visited_at' => '2999-01-01']],
            [['visited_at' => 'dün']],
            [['is_visited' => null]],
        ];
    }

    public function test_unknown_plate_is_404(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/iller/82')->assertNotFound();
    }

    public function test_country_can_be_marked_and_get_memories(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/iller/IT/anilar', ['note' => 'x'])->assertJsonValidationErrors('form');
        $this->patchJson('/iller/IT', ['is_visited' => true, 'color' => '#0ea5e9'])->assertOk()->assertJsonPath('state.is_visited', true);
        $this->postJson('/iller/IT/anilar', ['note' => 'Roma'])->assertCreated()->assertJsonPath('state.memories_count', 1);
        $this->getJson('/iller/IT')->assertJsonPath('memories.0.note', 'Roma');

        // Ülkenin bölgeleri de aynı şekilde çalışır.
        $this->patchJson('/iller/IT-RM', ['is_visited' => true])->assertOk();
        $this->postJson('/iller/IT-RM/anilar', ['note' => 'Kolezyum'])->assertCreated()->assertJsonPath('state.memories_count', 1);
        $this->getJson('/iller/IT')->assertJsonCount(1, 'memories');

        // Başkası görmez.
        $this->actingAs(User::factory()->create())->getJson('/iller/IT')
            ->assertJsonPath('state.is_visited', false)->assertJsonCount(0, 'memories');
    }

    public function test_previously_chosen_default_color_is_kept(): void
    {
        $user = User::factory()->create(['map_color' => '#4757b8']);
        $this->actingAs($user)->patchJson('/iller/34', ['is_visited' => true]);
        $this->get('/')->assertSee('"mapColor":"#4757b8"', false)->assertDontSee('Genel harita rengim');
    }

    public function test_memories_can_be_added_to_turkey_once_a_province_is_visited(): void
    {
        $this->actingAs(User::factory()->create());

        $this->patchJson('/iller/DE', ['is_visited' => true])->assertOk();
        $this->postJson('/iller/TR/anilar', ['note' => 'Karadeniz turu'])->assertUnprocessable();

        $this->patchJson('/iller/61', ['is_visited' => true])->assertOk();
        $this->postJson('/iller/TR/anilar', ['note' => 'Karadeniz turu'])->assertCreated()->assertJsonPath('state.memories_count', 1);
        $this->getJson('/iller/61')->assertJsonCount(0, 'memories');
    }

    public function test_turkey_can_be_marked_as_a_country(): void
    {
        $this->actingAs(User::factory()->create());
        $this->patchJson('/iller/TR', ['is_visited' => true, 'color' => '#4757b8'])->assertOk()
            ->assertJsonPath('state.is_visited', true)->assertJsonPath('state.color', '#4757b8')->assertJsonPath('visitors_count', 1);
        $this->postJson('/iller/TR/anilar', ['note' => 'Karadeniz turu'])->assertCreated();
        $this->postJson('/iller/TR/tavsiyeler', ['body' => 'Müzekart almayı unutmayın.'])->assertCreated();

        // İli de işaretli üye bir kez sayılır; sayaçta tek ülkedir.
        $this->patchJson('/iller/61', ['is_visited' => true])->assertOk();
        $this->getJson('/iller/TR')->assertJsonPath('visitors_count', 1);
        $this->get('/')->assertSee('x-text="visitedCountries">1<', false);

        $this->patchJson('/iller/61', ['is_visited' => false])->assertOk();
        $this->patchJson('/iller/TR', ['is_visited' => false])->assertJsonValidationErrors('is_visited'); // tavsiyesi var
        $this->patchJson('/iller/TR', ['is_visited' => false, 'delete_advice' => true])->assertJsonPath('visitors_count', 0);
        $this->postJson('/iller/TR/anilar', ['note' => 'x'])->assertUnprocessable();
    }
}
