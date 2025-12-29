<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use App\Notifications\UserRegistrationPending;
use App\Notifications\NewUserRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;

class AuthController extends Controller
{
    use ApiResponse;
    // Register (biasanya untuk testing awal / super-admin)
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->created([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Registrasi berhasil');
    }

    // Login
    public function login(Request $request)
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->unauthorized('Email atau password salah');
        }

        $user = User::where('email', $request->email)->firstOrFail();

        // Check account approval status
        if ($user->account_status === 'pending') {
            return $this->unauthorized('Akun Anda sedang menunggu persetujuan administrator. Silakan cek email Anda untuk informasi lebih lanjut.');
        }

        if ($user->account_status === 'rejected') {
            return $this->unauthorized('Akun Anda ditolak. Alasan: ' . ($user->rejection_reason ?? 'Tidak ada alasan yang diberikan.'));
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Login berhasil');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logout berhasil');
    }

    // Self-registration for internal staff (Marketing, Studio, PPIC, etc.)
    public function registerInternal(Request $request)
    {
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
                        $fail("Role {$value} tidak diperbolehkan untuk registrasi mandiri. Role yang diperbolehkan: " . implode(', ', $allowedRoles));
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
            'account_status' => 'pending', // Set to pending for admin approval
        ]);

        // Assign selected role
        $user->assignRole($request->role);

        // Send notification to user
        $user->notify(new UserRegistrationPending());

        // Notify all Super-Admins
        $admins = User::role('Super-Admin')->get();
        Notification::send($admins, new NewUserRegistration($user));

        // Don't issue token - user must wait for approval
        return $this->created([
            'user' => new UserResource($user),
            'message' => 'Registrasi berhasil. Akun Anda sedang menunggu persetujuan administrator. Silakan cek email Anda untuk informasi lebih lanjut.',
        ], 'Registrasi berhasil');
    }

    // Self-registration for client users
    public function registerExternal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'client_id' => 'required|exists:clients,id',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'client_id' => $request->client_id,
            'account_status' => 'pending', // Set to pending for admin approval
        ]);

        // Auto-assign Client role
        $user->assignRole('Client');

        // Send notification to user
        $user->notify(new UserRegistrationPending());

        // Notify all Super-Admins
        $admins = User::role('Super-Admin')->get();
        Notification::send($admins, new NewUserRegistration($user));

        // Don't issue token - user must wait for approval
        return $this->created([
            'user' => new UserResource($user),
            'message' => 'Registrasi berhasil. Akun Anda sedang menunggu persetujuan administrator. Silakan cek email Anda untuk informasi lebih lanjut.',
        ], 'Registrasi berhasil');
    }
}
