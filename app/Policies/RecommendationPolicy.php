<?php

namespace App\Policies;

use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RecommendationPolicy
{
    /** Onaylanmamış tavsiyenin varlığı belli edilmez; kimse kendi tavsiyesine oy veremez. */
    public function vote(User $user, Recommendation $recommendation): Response
    {
        return match (true) {
            $recommendation->status !== Recommendation::APPROVED => Response::denyAsNotFound(),
            $recommendation->user_id === $user->id => Response::deny('Kendi tavsiyene oy veremezsin.'),
            default => Response::allow(),
        };
    }

    public function save(User $user, Recommendation $recommendation): Response
    {
        return $recommendation->status === Recommendation::APPROVED ? Response::allow() : Response::denyAsNotFound();
    }

    public function report(User $user, Recommendation $recommendation): Response
    {
        return match (true) {
            $recommendation->status !== Recommendation::APPROVED => Response::denyAsNotFound(),
            $recommendation->user_id === $user->id => Response::deny('Kendi tavsiyeni bildiremezsin.'),
            default => Response::allow(),
        };
    }

    public function delete(User $user, Recommendation $recommendation): Response
    {
        return $user->id === $recommendation->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
