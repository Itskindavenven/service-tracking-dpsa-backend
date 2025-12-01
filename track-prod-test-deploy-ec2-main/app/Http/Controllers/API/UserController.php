<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // TAMPILKAN SEMUA USER
    public function index()
    {
        // Ambil user terbaru, paginate 10 per halaman
        $users = User::latest()->paginate(10);
        return UserResource::collection($users);
    }

    // TAMBAH USER BARU
    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'required|string|exists:roles,name', // Pastikan role ada di database
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Assign Role (Spatie)
        $user->assignRole($request->role);

        return response()->json([
            'message' => 'User berhasil dibuat',
            'data'    => new UserResource($user)
        ], 201);
    }

    // UPDATE USER
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role'  => 'required|string|exists:roles,name',
            // Password opsional saat edit
            'password' => 'nullable|string|min:6', 
        ]);

        $data = [
            'name'  => $request->name,
            'email' => $request->email,
        ];

        // Hanya update password jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        // Update Role
        $user->syncRoles([$request->role]);

        return response()->json([
            'message' => 'User berhasil diperbarui',
            'data'    => new UserResource($user)
        ]);
    }

    // HAPUS USER
    public function destroy(User $user)
    {
        // Cegah menghapus diri sendiri
        if (auth()->id() === $user->id) {
            return response()->json(['message' => 'Anda tidak bisa menghapus akun sendiri.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User berhasil dihapus']);
    }
}