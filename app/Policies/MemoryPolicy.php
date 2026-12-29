<?php

namespace App\Policies;

use App\Models\Memory;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Yalnızca sahibi erişebilir. Başkasının kaydında 403 yerine 404 döner;
 * böylece kaydın var olduğu bilgisi de sızmaz.
 */
class MemoryPolicy
{
    public function update(User $user, Memory $memory): Response
    {
        return $this->ownerOnly($user, $memory);
    }

    public function delete(User $user, Memory $memory): Response
    {
        return $this->ownerOnly($user, $memory);
    }

    private function ownerOnly(User $user, Memory $memory): Response
    {
        return $user->id === $memory->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
