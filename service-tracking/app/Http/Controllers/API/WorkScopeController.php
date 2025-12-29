<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\WorkScope;
use App\Http\Resources\WorkScopeResource;
use Illuminate\Http\Request;

class WorkScopeController extends Controller
{
    /**
     * Display a listing of work scopes
     * GET /api/admin/work-scopes?module=design
     */
    public function index(Request $request)
    {
        $query = WorkScope::query()->ordered();

        // Filter by module if provided
        if ($request->has('module')) {
            $query->module($request->module);
        }

        // Filter by active status
        if ($request->has('active')) {
            $active = filter_var($request->active, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_active', $active);
        }

        $workScopes = $query->get();

        return WorkScopeResource::collection($workScopes);
    }

    /**
     * Store a newly created work scope
     * POST /api/admin/work-scopes
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'module' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order_index' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean'
        ]);

        // Auto-set order_index if not provided
        if (!isset($validated['order_index'])) {
            $maxOrder = WorkScope::where('module', $validated['module'])->max('order_index') ?? 0;
            $validated['order_index'] = $maxOrder + 1;
        }

        $workScope = WorkScope::create($validated);

        return response()->json([
            'message' => 'Work scope created successfully',
            'data' => new WorkScopeResource($workScope)
        ], 201);
    }

    /**
     * Display the specified work scope
     * GET /api/admin/work-scopes/{id}
     */
    public function show(WorkScope $workScope)
    {
        return new WorkScopeResource($workScope);
    }

    /**
     * Update the specified work scope
     * PUT /api/admin/work-scopes/{id}
     */
    public function update(Request $request, WorkScope $workScope)
    {
        $validated = $request->validate([
            'module' => 'sometimes|string|max:50',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'order_index' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean'
        ]);

        $workScope->update($validated);

        return response()->json([
            'message' => 'Work scope updated successfully',
            'data' => new WorkScopeResource($workScope)
        ]);
    }

    /**
     * Remove the specified work scope
     * DELETE /api/admin/work-scopes/{id}
     */
    public function destroy(WorkScope $workScope)
    {
        $workScope->delete();

        return response()->json([
            'message' => 'Work scope deleted successfully'
        ]);
    }

    /**
     * Reorder work scopes
     * POST /api/admin/work-scopes/reorder
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:work_scopes,id',
            'items.*.order_index' => 'required|integer|min:0'
        ]);

        foreach ($validated['items'] as $item) {
            WorkScope::where('id', $item['id'])
                ->update(['order_index' => $item['order_index']]);
        }

        return response()->json([
            'message' => 'Work scopes reordered successfully'
        ]);
    }
}
