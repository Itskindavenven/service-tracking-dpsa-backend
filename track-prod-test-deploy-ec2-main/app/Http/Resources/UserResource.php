<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            // Ambil role pertama (karena user biasanya cuma punya 1 role utama)
            'role' => $this->getRoleNames()->first() ?? 'user', 
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'client_id' => $this->client_id ?? null,
        ];
    }
}