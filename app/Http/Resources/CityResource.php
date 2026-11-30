<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Как город (основная сущность) выглядит в ответе API
class CityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user(); // пользователь, по токену которого пришёл запрос

        return [
            'id'                      => $this->id,
            'name'                    => $this->name,
            'name_pt'                 => $this->name_pt,
            'district'                => $this->district,
            'summary'                 => $this->summary,
            'description'             => $this->description,
            'city_population'         => $this->city_population,
            'municipality_population' => $this->municipality_population,
            'census_year'             => $this->census_year,
            'population_text'         => $this->population_text,
            'published_at'            => $this->published_at?->format('Y-m-d'),
            'image_url'               => $this->image_url ? url($this->image_url) : null,

            // владелец города
            'owner' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null,
            // признак «друга»: владелец города — друг пользователя, который делает запрос
            'owner_is_friend' => $me && $me->friendIds()->contains($this->user_id),
            // это мой город
            'is_mine' => $me && $me->id === $this->user_id,

            // число отзывов (если посчитано в контроллере)
            'comments_count' => $this->whenCounted('comments'),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
