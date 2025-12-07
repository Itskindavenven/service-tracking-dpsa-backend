<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class ProjectResource extends JsonResource
{
    public function toArray($request)
    {
        // Ambil deadline yang dapat berupa Carbon atau string/null
        $deadline = null;
        if ($this->deadline) {
            try {
                // Carbon::parse aman untuk string atau Carbon
                $deadline = Carbon::parse($this->deadline)->toDateString();
            } catch (\Exception $e) {
                // fallback: simpan apa adanya (string) atau null
                $deadline = is_string($this->deadline) ? $this->deadline : null;
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'deadline' => $deadline,
            'design_progress' => $this->design_progress ?? 0,
            'client' => $this->whenLoaded('client', function () {
                return [
                    'id' => $this->client->id ?? null,
                    'name' => $this->client->name ?? null,
                ];
            }),
        ];
    }
}
