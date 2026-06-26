<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'service_description' => $this->service_description,
            'preferred_date' => $this->preferred_date?->toDateString(),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toDateTimeString(),
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
            ],
            'provider' => [
                'id' => $this->providerProfile?->id,
                'name' => $this->providerProfile?->user?->name,
                'headline' => $this->providerProfile?->headline,
            ],
        ];
    }
}
