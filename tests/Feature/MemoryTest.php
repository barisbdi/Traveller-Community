<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use App\Services\MemoryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemoryTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_create_in_visited_province_lists_only_own_memories(): void
    {
        $this->visit('34');
        $other = User::factory()->create();
        Memory::factory()->for($other)->for($this->province('34'))->create(['note' => 'Başkasının notu']);

        $this->postJson('/iller/34/anilar', ['note' => 'Vapur keyfi', 'visited_at' => '2024-04-23'])
            ->assertCreated()
            ->assertJsonPath('memory.note', 'Vapur keyfi')
            ->assertJsonPath('state.is_visited', true)
            ->assertJsonPath('state.memories_count', 1);

        $this->getJson('/iller/34')->assertOk()->assertJsonCount(1, 'memories')->assertDontSee('Başkasının notu');
    }

    public function test_memory_needs_a_visited_province(): void
    {
        $this->postJson('/iller/34/anilar', ['note' => 'x'])->assertJsonValidationErrors('form');
        $this->visit('34', false);
        $this->postJson('/iller/34/anilar', ['note' => 'x'])->assertJsonValidationErrors('form');
        // Başkasının işareti sayılmaz.
        User::factory()->create()->userProvinces()->create(['province_id' => $this->province('34')->id, 'is_visited' => true]);
        $this->postJson('/iller/34/anilar', ['note' => 'x'])->assertJsonValidationErrors('form');
        $this->assertDatabaseCount('memories', 0);

        // İşaret sonradan kaldırılsa da var olan anı düzenlenebilir.
        $this->patchJson('/anilar/'.$this->memory()->id, ['note' => 'Yeni'])->assertOk();
    }

    public function test_note_is_required_and_owner_cannot_be_spoofed(): void
    {
        $this->visit('34');
        $other = User::factory()->create();
        $this->postJson('/iller/34/anilar', ['title' => 'x'])->assertJsonValidationErrors(['note' => 'Bir not yaz.']);
        $this->patchJson('/anilar/'.$this->memory()->id, ['note' => null])->assertJsonValidationErrors('note');
        Memory::query()->delete();
        $this->postJson('/iller/34/anilar', ['note' => 'x', 'user_id' => $other->id])->assertCreated();
        $this->assertSame($this->user->id, Memory::sole()->user_id);
    }

    public function test_province_memories_are_newest_first_with_undated_last(): void
    {
        $make = fn (?string $date) => Memory::factory()->for($this->user)->for($this->province('34'))->create(['visited_at' => $date]);
        [$undated, $old, $new] = [$make(null), $make('2020-01-01'), $make('2024-01-01')];

        $this->getJson('/iller/34')->assertJsonPath('memories.*.id', [$new->id, $old->id, $undated->id]);
    }

    public function test_update(): void
    {
        $memory = $this->memory();
        $this->patchJson("/anilar/{$memory->id}", ['title' => null, 'note' => 'Yeni', 'visited_at' => null])
            ->assertOk()->assertJsonPath('memory.note', 'Yeni')->assertJsonPath('memory.title', null);
    }

    public function test_other_users_records_are_inaccessible(): void
    {
        $memory = $this->memory();

        $this->actingAs(User::factory()->create());

        $this->patchJson("/anilar/{$memory->id}", ['note' => 'ele geçirildi'])->assertNotFound();
        $this->deleteJson("/anilar/{$memory->id}")->assertNotFound();
        $this->getJson('/iller/34')->assertJsonCount(0, 'memories')->assertJsonPath('state.memories_count', 0);

        $this->assertNotSame('ele geçirildi', $memory->fresh()->note);
        $this->assertModelExists($memory);
    }

    public function test_photos_can_no_longer_be_added_or_viewed(): void
    {
        $this->visit('34');
        $file = UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg');
        $this->post('/iller/34/anilar', ['photos' => [$file]], ['Accept' => 'application/json'])->assertJsonValidationErrors('note');

        $this->post('/iller/34/anilar', ['note' => 'x', 'photos' => [$file]], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonMissingPath('memory.photos')->assertJsonMissingPath('state.photos_count');
        $this->assertDatabaseCount('memory_photos', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $id = $this->oldPhoto(Memory::sole());
        $this->post('/anilar/'.Memory::sole()->id.'/fotograflar', ['photos' => [$file]])->assertNotFound();
        $this->get("/fotograflar/{$id}")->assertNotFound();
    }

    public function test_deleting_a_memory_also_removes_its_old_photo_files(): void
    {
        $memory = $this->memory();
        $this->oldPhoto($memory);

        try {
            DB::transaction(function () use ($memory) {
                app(MemoryService::class)->delete($memory);
                throw new \RuntimeException;
            });
        } catch (\RuntimeException) {
        }
        $this->assertDatabaseCount('memory_photos', 1);
        $this->assertCount(2, Storage::disk('public')->allFiles());

        $this->deleteJson("/anilar/{$memory->id}")->assertOk()->assertJsonPath('state.memories_count', 0);
        $this->assertDatabaseCount('memories', 0)->assertDatabaseCount('memory_photos', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** Özellik kaldırılmadan önce eklenmiş bir fotoğraf */
    private function oldPhoto(Memory $memory): int
    {
        $base = "memories/{$memory->user_id}/{$memory->province_id}/a";
        Storage::disk('public')->put("{$base}.webp", 'x');
        Storage::disk('public')->put("{$base}_thumb.webp", 'x');

        return $memory->photos()->create(['user_id' => $memory->user_id, 'disk_path' => "{$base}.webp", 'original_name' => 'a.jpg', 'sort_order' => 1])->id;
    }

    private function province(string $plate): Province
    {
        return Province::firstWhere('plate_code', $plate);
    }

    private function visit(string $plate, bool $visited = true): void
    {
        $this->user->userProvinces()->create(['province_id' => $this->province($plate)->id, 'is_visited' => $visited]);
    }

    private function memory(): Memory
    {
        return Memory::factory()->for($this->user)->for($this->province('34'))->create();
    }
}
