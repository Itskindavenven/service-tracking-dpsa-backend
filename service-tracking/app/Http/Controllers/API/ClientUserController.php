<?php

namespace App\Http\Controllers\API;

use App\Models\Client;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ClientUserController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        // 1. Buat user baru
        $user = User::create([
            'client_id' => $request->client_id,
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        // 2. Pastikan role 'Client' ada
        $role = Role::where('name', 'Client')->first();
        if (!$role) {
            return response()->json([
                'message' => 'Role "Client" not found. Please create it first.'
            ], 422);
        }

        // 3. Assign role ke user (cara yang benar untuk Spatie)
        $user->assignRole('Client');

        return response()->json([
            'message' => 'Client user created successfully',
            'user' => $user
        ], 201);
    }
}
