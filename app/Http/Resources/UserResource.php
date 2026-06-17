<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_approved' => $this->is_approved,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'roles' => method_exists($this->resource, 'getRoleNames')
                ? $this->getRoleNames()->values()
                : [],
        ];
    }
}
