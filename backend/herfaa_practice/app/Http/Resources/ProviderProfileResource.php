<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProviderProfileResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'city' => $this->city,
            'headline' => $this->headline,
            'bio' => $this->bio,
            'status' => $this->status->value,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => $this->rating_count,
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
