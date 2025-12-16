<?php

namespace App\Imports;

use App\Models\ProjectItem;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProjectItemImport implements ToModel, WithHeadingRow
{
    protected $projectId;

    public function __construct($projectId)
    {
        $this->projectId = $projectId;
    }

    public function model(array $row)
    {
        return new ProjectItem([
            'project_id' => $this->projectId,
            'ruang'      => $row['ruang'] ?? null,
            'item'       => $row['item'],
            'satuan'     => $row['satuan'] ?? null,
            'panjang'    => $row['panjang'] ?? null,
            'lebar'      => $row['lebar'] ?? null,
            'tinggi'     => $row['tinggi'] ?? null,
            'harga'      => $row['harga'] ?? null,
            'foto'       => null
        ]);
    }
}
