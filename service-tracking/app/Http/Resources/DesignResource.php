<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'design_id' => $this->id,
            'status' => $this->status,
            'initial_file_url' => $this->initial_file_path,
            'final_file_url' => $this->final_file_path,
            'approved_at' => $this->approved_at,
            'assigned_at' => $this->created_at->format('d-m-Y H:i:s'),
            'project' => [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ],
            'client' => [
                'name' => $this->project->client->name,
            ],
            'designer' => [
                'id' => $this->studio->id,
                'name' => $this->studio->name,
            ],
            // Bagian baru untuk menampilkan data revisi
            'revisions' => $this->whenLoaded('revisions', function () {
                return $this->revisions->map(function ($revision) {
                    return [
                        'revision_id' => $revision->id,
                        'revision_number' => $revision->revision_number,
                        'client_notes' => $revision->client_notes,
                        'revised_file_url' => $revision->file_path,
                        'requested_at' => $revision->created_at->format('d-m-Y H:i:s'),
                    ];
                });
            }),
        ];
    }
}
