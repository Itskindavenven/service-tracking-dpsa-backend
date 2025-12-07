<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class ProjectResource extends JsonResource
{
    public function toArray($request)
    {
        // Handle deadline dengan aman
        $deadline = null;
        if ($this->deadline) {
            try {
                $deadline = Carbon::parse($this->deadline)->toDateString();
            } catch (\Exception $e) {
                $deadline = is_string($this->deadline) ? $this->deadline : null;
            }
        }

        return [

            // Field dasar
            'id'            => $this->id,
            'name'          => $this->name,
            'description'   => $this->description,
            'status'        => $this->status,

            // Tambahan dari HEAD
            'order_type'    => $this->order_type,
            'progress'      => $this->progress,

            // Tambahan dari branch lain
            'design_progress' => $this->design_progress ?? 0,

            // Deadline
            'deadline'      => $deadline,
            'due_date'      => $this->due_date,

            // File custom order
            'file'          => $this->file,
            'file_url'      => $this->file ? asset('storage/' . $this->file) : null,

            // Relasi Client
            'client' => $this->whenLoaded('client', function () {
                return [
                    'id'   => $this->client->id ?? null,
                    'name' => $this->client->name ?? null,
                ];
            }),

            // Relasi Marketing
            'marketing' => $this->whenLoaded('marketing', function () {
                return [
                    'id'   => $this->marketing->id ?? null,
                    'name' => $this->marketing->name ?? null,
                ];
            }),

            // Relasi Items (MDL)
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id'    => $item->id,
                        'item'  => $item->item,
                        'ruang' => $item->ruang,
                        'harga' => $item->harga,
                    ];
                });
            }),

            // Relasi Invoices
            'invoices' => $this->whenLoaded('invoices'),
        ];
    }
}
