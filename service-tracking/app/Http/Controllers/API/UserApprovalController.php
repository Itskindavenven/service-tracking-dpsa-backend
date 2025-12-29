<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use App\Notifications\UserAccountApproved;
use App\Notifications\UserAccountRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserApprovalController extends Controller
{
    use ApiResponse;

    /**
     * List all pending user registrations (Super-Admin only)
     */
    public function index(Request $request)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can view pending users');
        }

        $perPage = $request->get('per_page', 15);
        $users = User::where('account_status', 'pending')
            ->with('roles')
            ->latest()
            ->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Approve a pending user (Super-Admin only)
     */
    public function approve(Request $request, User $user)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can approve users');
        }

        // Check if user is pending
        if ($user->account_status !== 'pending') {
            return $this->error('User is not in pending status', 400);
        }

        // Approve the user
        $user->account_status = 'approved';
        $user->approved_at = now();
        $user->approved_by = $request->user()->id;
        $user->save();

        // Send approval notification to user
        $user->notify(new UserAccountApproved());

        return $this->success(
            new UserResource($user->load('roles', 'approvedBy')),
            'User berhasil disetujui'
        );
    }

    /**
     * Reject a pending user (Super-Admin only)
     */
    public function reject(Request $request, User $user)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can reject users');
        }

        // Check if user is pending
        if ($user->account_status !== 'pending') {
            return $this->error('User is not in pending status', 400);
        }

        // Validate rejection reason
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:10|max:500',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        // Reject the user
        $user->account_status = 'rejected';
        $user->rejection_reason = $request->reason;
        $user->approved_by = $request->user()->id;
        $user->save();

        // Send rejection notification to user
        $user->notify(new UserAccountRejected($request->reason));

        return $this->success(
            new UserResource($user->load('roles', 'approvedBy')),
            'User berhasil ditolak'
        );
    }

    /**
     * Get approval statistics (Super-Admin only)
     */
    public function stats(Request $request)
    {
        // Check if user is Super-Admin
        if (!$request->user()->hasRole('Super-Admin')) {
            return $this->forbidden('Only Super-Admin can view statistics');
        }

        $stats = [
            'pending' => User::where('account_status', 'pending')->count(),
            'approved' => User::where('account_status', 'approved')->count(),
            'rejected' => User::where('account_status', 'rejected')->count(),
            'total' => User::count(),
        ];

        return $this->success($stats, 'Statistics retrieved successfully');
    }
}
