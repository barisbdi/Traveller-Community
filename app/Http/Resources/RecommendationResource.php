<?php

namespace App\Http\Resources;

use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `Recommendation::scopeForReader` ile yüklenen tavsiye.
 *
 * @mixin Recommendation
 */
class RecommendationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isMine = $user !== null && $this->user_id === $user->id;

        return [
            'id' => $this->id,
            'username' => $this->user->username,
            'photo' => $this->user->photoUrl(),
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601String(),
            'plate' => $this->province->plate_code,
            'place' => $this->province->name,
            'likes' => $this->likes,
            'dislikes' => $this->dislikes,
            'my_vote' => $user ? (int) $this->my_vote : 0,
            'is_saved' => $user && $this->is_saved,
            'is_reported' => $user && $this->is_reported,
            'is_mine' => $isMine,
            'status' => $this->when($isMine, $this->status),
            'is_decision_new' => $this->when($isMine, $this->is_decision_new),
        ];
    }
}
