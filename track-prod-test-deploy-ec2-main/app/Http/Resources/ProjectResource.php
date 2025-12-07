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
            'id'           => $this->id,
            'name'         => $this->name,
            'description'  => $this->description,
            'status'       => $this->status,

            // FIELD PENTING YANG HILANG
            'order_type'   => $this->order_type,
            'progress'     => $this->progress,

            // DEADLINE HANDLING
            'deadline'     => $deadline,
            'due_date'     => $this->due_date,

            // FILE (untuk custom order)
            'file'         => $this->file,
            'file_url'     => $this->file 
                                ? asset('storage/' . $this->file) 
                                : null,

            // RELASI CLIENT
            'client' => $this->whenLoaded('client', function () {
                return [
                    'id'   => $this->client->id ?? null,
                    'name' => $this->client->name ?? null,
                ];
            }),

            // RELASI MARKETING
            'marketing' => $this->whenLoaded('marketing', function () {
                return [
                    'id'   => $this->marketing->id ?? null,
                    'name' => $this->marketing->name ?? null,
                ];
            }),

            // RELASI ITEMS (khusus MDL)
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

            // RELASI INVOICES
            'invoices' => $this->whenLoaded('invoices'),
        ];
    }
}
