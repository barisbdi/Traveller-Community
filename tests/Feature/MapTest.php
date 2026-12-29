<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MapTest extends TestCase
{
    public function test_guest_sees_all_provinces_and_countries(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(81, preg_match_all('/data-plate-code="\d{2}"/', $html));
        $this->assertSame(198, preg_match_all('/data-plate-code="[A-Z]{2}"/', $html));
    }

    public function test_counter_and_colors_only_reflect_own_visited_provinces(): void
    {
        [$user, $other] = User::factory()->count(2)->create()->all();
        $this->mark($user, '34', true, '#123456');
        $this->mark($user, '06', true);
        $this->mark($user, '35', false, '#abcdef');
        $this->mark($other, '01', true, '#fedcba');

        $response = $this->actingAs($user)->get('/')->assertOk()
            ->assertSeeInOrder(['x-text="visitedCountries">1</span>', 'x-text="visitedCities">2</span>'], false)
            ->assertDontSee('#fedcba', false);
        $data = $this->appData($response);

        $this->assertSame(['is_visited' => true, 'color' => '#123456'], Arr::only($data['states']['34'], ['is_visited', 'color']));
        $this->assertNull($data['states']['06']['color']);
        $this->assertSame(config('rotam.default_color'), $data['mapColor']);
        $this->assertFalse($data['states']['35']['is_visited']);
        $this->assertFalse($data['states']['01']['is_visited']);
    }

    public function test_visited_countries_do_not_count_as_provinces(): void
    {
        $user = User::factory()->create();
        $this->mark($user, '34', true);
        $this->mark($user, 'DE', true, '#123456');

        $response = $this->actingAs($user)->get('/')->assertOk()
            ->assertSeeInOrder(['x-text="visitedCountries">2</span>', 'x-text="visitedCities">1</span>'], false);
        $data = $this->appData($response);

        $this->assertSame('#123456', $data['states']['DE']['color']);
        $this->assertSame('Almanya', $data['names']['DE']);
    }

    public function test_every_place_has_a_shape_on_the_globe(): void
    {
        $planet = File::json(resource_path('data/planet.json'));
        $codes = fn (string $type) => Province::where('type', $type)->pluck('plate_code')->all();

        $this->assertEqualsCanonicalizing($codes(Province::PROVINCE), array_map(fn ($code) => sprintf('%02d', $code), array_keys($planet['provinces'])));
        $this->assertEqualsCanonicalizing($codes(Province::COUNTRY), array_keys($planet['countries']));

        $regions = collect(File::files(resource_path('data/regions')))->flatMap(function ($file) {
            $codes = array_keys(File::json($file->getPathname())['regions']);
            $this->assertStringStartsWith($file->getBasename('.json').'-', $codes[0]);

            return $codes;
        });
        $this->assertEqualsCanonicalizing($codes(Province::REGION), $regions->all());

        // Aramanın kullandığı adlar da aynı yerleri gösterir; kodlar adreste kullanılabilir.
        $this->assertEqualsCanonicalizing(
            Province::where('type', Province::REGION)->pluck('name', 'plate_code')->all(),
            File::json(resource_path('data/region-names.json')),
        );
        $all = Province::pluck('plate_code');
        $this->assertEmpty(array_diff(array_map(strval(...), array_keys(File::json(resource_path('data/aliases.json')))), $all->all()));
        $this->assertEmpty($all->reject(fn (string $code) => preg_match('/^(\d{2}|[A-Z]{2}(-[A-Z0-9]+)?)$/', $code)));
    }

    public function test_page_carries_only_own_recorded_regions(): void
    {
        [$user, $other] = User::factory()->count(2)->create()->all();
        $this->mark($user, 'DE-BY', true);
        $this->mark($other, 'DE-BE', true);

        $data = $this->appData($this->actingAs($user)->get('/')->assertOk());
        $this->assertTrue($data['states']['DE-BY']['is_visited']);
        $this->assertSame('Bavyera', $data['names']['DE-BY']);
        $this->assertCount(81 + 198 + 1, $data['states']);

        // Ülkenin kendisi işaretli değilken bölgesi sayaca girmez.
        $this->get('/')->assertSee('x-text="visitedCities">0</span>', false);
        $this->mark($user, 'DE', true);
        $this->get('/')->assertSeeInOrder(['x-text="visitedCountries">1</span>', 'x-text="visitedCities">1</span>'], false);

        auth()->logout();
        $this->assertCount(81 + 198, $this->appData($this->get('/'))['states']);
    }

    public function test_map_query_count_does_not_grow_with_data(): void
    {
        $user = User::factory()->create();
        $count = function () use ($user) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->get('/')->assertOk();

            return count(DB::getQueryLog());
        };

        $empty = $count();
        Memory::factory()->count(30)->for($user)->create();
        Province::where('type', '!=', Province::REGION)->get()->each(fn ($p) => $this->mark($user, $p->plate_code, true));

        $this->assertSame($empty, $count());
        $this->assertLessThanOrEqual(12, $empty);
    }

    public function test_seeder_can_run_twice(): void
    {
        $this->seed();
        $this->assertSame(81, Province::where('type', Province::PROVINCE)->count());
        $this->assertSame(198, Province::where('type', Province::COUNTRY)->count());
    }

    /** @return array<string, mixed> Sayfaya gömülen veri */
    private function appData(TestResponse $response): array
    {
        preg_match('#id="app-data">(.*?)</script>#s', $response->getContent(), $match);

        return json_decode($match[1], true);
    }

    private function mark(User $user, string $plate, bool $visited, ?string $color = null): void
    {
        $user->userProvinces()->create([
            'province_id' => Province::firstWhere('plate_code', $plate)->id,
            'is_visited' => $visited,
            'color' => $color,
        ]);
    }

    public function test_unknown_address_shows_a_turkish_page(): void
    {
        $this->get('/olmayan-sayfa')->assertNotFound()->assertSee('Bu sayfa yok')->assertSee('Haritaya dön');
    }
}
