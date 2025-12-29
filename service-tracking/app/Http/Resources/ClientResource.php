<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company_name' => $this->company_name,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'address' => $this->address,
            'projects_count' => $this->projects_count ?? 0,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'projects' => ProjectResource::collection($this->whenLoaded('projects')),
        ];
    }
}
