<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProjectItemImport;

class StudioProjectItemImportController extends Controller
{
    public function upload(Request $request, $projectId)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        $project = Project::findOrFail($projectId);

        Excel::import(new ProjectItemImport($projectId), $request->file('file'));

        $project->design_status = 'finished';
        $project->status = 'waiting_for_marketing';
        $project->save();

        return response()->json([
            'message' => 'Furniture list imported successfully'
        ]);
    }
}
