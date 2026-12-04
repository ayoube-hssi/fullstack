<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => 'users',
            'id' => (string) $this->id,
            'attributes' => [
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'statut' => $this->statut,
                'email_verified_at' => $this->email_verified_at?->toAtomString(),
                'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
                'roles' => $this->getRoleNames()->all(),
                'permissions' => $this->getAllPermissions()->pluck('name')->sort()->values()->all(),
                'created_at' => $this->created_at?->toAtomString(),
                'updated_at' => $this->updated_at?->toAtomString(),
            ],
        ];
    }
}
