<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of users with optional role filtering
     */
    public function index(Request $request)
    {
        $query = User::query()->with('roles');

        // Filter by role if provided
        if ($request->has('role')) {
            $query->role($request->role);
        }

        $perPage = $request->get('per_page', 15);
        $users = $query->latest()->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Store a newly created user (Super-Admin only)
     */
    public function store(Request $request)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can create users');
        }

        $allowedRoles = ['Marketing', 'Studio', 'Gudang', 'Produksi', 'Keuangan', 'Quality Control', 'PPIC'];

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($allowedRoles) {
                    if (!in_array($value, $allowedRoles)) {
                        $fail("Role {$value} tidak diperbolehkan. Role yang diperbolehkan: " . implode(', ', $allowedRoles));
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Assign role
        $user->assignRole($request->role);

        return $this->created(new UserResource($user), 'User berhasil dibuat');
    }

    /**
     * Display the specified user
     */
    public function show(User $user)
    {
        $user->load('roles');
        return new UserResource($user);
    }

    /**
     * Update the specified user (Super-Admin only)
     */
    public function update(Request $request, User $user)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can update users');
        }

        $allowedRoles = ['Marketing', 'Studio', 'Gudang', 'Produksi', 'Keuangan', 'Quality Control', 'PPIC'];

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'password' => 'sometimes|required|string|min:8|confirmed',
            'role' => [
                'sometimes',
                'required',
                'string',
                function ($attribute, $value, $fail) use ($allowedRoles) {
                    if (!in_array($value, $allowedRoles)) {
                        $fail("Role {$value} tidak diperbolehkan. Role yang diperbolehkan: " . implode(', ', $allowedRoles));
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        // Update user fields
        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->has('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        // Update role if provided
        if ($request->has('role')) {
            $user->syncRoles([$request->role]);
        }

        $user->load('roles');
        return $this->success(new UserResource($user), 'User berhasil diupdate');
    }

    /**
     * Remove the specified user (Super-Admin only)
     */
    public function destroy(Request $request, User $user)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can delete users');
        }

        // Prevent deletion of Super-Admin users
        if ($user->hasRole('Super-Admin')) {
            return $this->error('Cannot delete Super-Admin users', 403);
        }

        // Prevent self-deletion
        if ($user->id === $request->user()->id) {
            return $this->error('Cannot delete your own account', 403);
        }

        $user->delete();

        return $this->success(null, 'User berhasil dihapus');
    }
}
