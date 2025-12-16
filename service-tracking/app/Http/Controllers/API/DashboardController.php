<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Models\Client;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Return statistik untuk Dashboard Internal.
     */
    public function projectsOverview()
    {
        // Tanggal hari ini
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();
        $endOfMonth = $today->copy()->endOfMonth();

        // 1. Project Berjalan = status BUKAN completed & BUKAN delivery
        $runningProjects = Project::whereNotIn('status', ['Completed', 'Delivery'])->count();

        // 2. Project dengan deadline bulan ini
        $deadlineThisMonth = Project::whereBetween('deadline', [$startOfMonth, $endOfMonth])->count();

        // 3. Total User
        $totalUsers = User::count();

        // 4. Total Client
        $totalClients = Client::count();

        // 5. Daftar proyek aktif untuk ditampilkan FE
        $projects = Project::with('client')
            ->whereNotIn('status', ['Completed', 'Delivery'])
            ->orderBy('deadline', 'asc')
            ->take(10)
            ->get();

        return response()->json([
            'stats' => [
                'running_projects'     => $runningProjects,
                'deadline_this_month'  => $deadlineThisMonth,
                'total_users'          => $totalUsers,
                'total_clients'        => $totalClients,
            ],
            'projects' => $projects,
        ], 200);
    }
}
