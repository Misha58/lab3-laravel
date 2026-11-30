<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Как отзыв (вспомогательная сущность) выглядит в ответе API.
// Внутрь добавлены данные основной сущности — города (поле city).
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();

        return [
            'id'   => $this->id,
            'body' => $this->body,

            // автор отзыва
            'author' => ['id' => $this->user->id, 'name' => $this->user->name],
            // признак «друга»: автор отзыва — друг пользователя, который делает запрос
            'author_is_friend' => $me && $me->friendIds()->contains($this->user_id),
            'is_mine'          => $me && $me->id === $this->user_id,

            // данные основной сущности: город, к которому написан отзыв
            'city' => new CityResource($this->city),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
