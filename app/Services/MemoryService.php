<?php

namespace App\Services;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemoryService
{
    public function __construct(private readonly PhotoStorage $storage) {}

    /**
     * Anıyı kaydeder. Yalnızca gidildi olarak işaretli yerlere anı eklenebilir.
     *
     * @param  array{title?: ?string, note: string, visited_at?: ?string}  $data
     */
    public function create(User $user, Province $province, array $data): Memory
    {
        return DB::transaction(function () use ($user, $province, $data) {
            if (! $user->visitsTo($province)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['form' => 'Anı eklemek için önce buraya gittiğini işaretle.']);
            }

            $memory = $user->memories()->make($data);
            $memory->province()->associate($province);
            $memory->save();

            return $memory;
        });
    }

    /** Eskiden eklenmiş fotoğrafı varsa kaydı ve dosyaları da kaldırır. */
    public function delete(Memory $memory): void
    {
        DB::transaction(function () use ($memory) {
            $files = $memory->photos()->get()->flatMap->files()->all();

            $memory->photos()->delete();
            $memory->delete();

            // Dosyalar ancak kayıtların silinmesi kesinleşince kaldırılır.
            DB::afterCommit(fn () => $this->storage->delete($files));
        });
    }
}
