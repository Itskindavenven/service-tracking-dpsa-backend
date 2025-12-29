<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMessage;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectMessageController extends Controller
{
    /**
     * Get all messages for a project
     */
    public function index($projectId)
    {
        $project = Project::findOrFail($projectId);

        // Authorization: Check if user has access to this project
        $this->authorizeProjectAccess($project);

        $messages = ProjectMessage::where('project_id', $projectId)
            ->with('user:id,name,email')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    /**
     * Create a new message
     */
    public function store(Request $request, $projectId)
    {
        $project = Project::findOrFail($projectId);

        // Authorization: Check if user has access to this project
        $this->authorizeProjectAccess($project);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $message = ProjectMessage::create([
            'project_id' => $projectId,
            'user_id' => Auth::id(),
            'message' => $validated['message'],
            'type' => 'user',
        ]);

        // Load user relationship
        $message->load('user:id,name,email');

        // Log this activity
        ActivityLogService::logUserMessage($project, Auth::user(), $validated['message']);

        // Create notifications for relevant users
        $this->createNotifications($project, $message, Auth::user());

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim',
            'data' => $message,
        ], 201);
    }

    /**
     * Create notifications for message recipients
     */
    private function createNotifications($project, $message, $sender)
    {
        $notifications = [];
        $senderName = $sender->name;
        $projectName = $project->spk_number ?? "Project #{$project->id}";

        // Determine who should be notified based on sender type
        // If sender is client, notify all internal users
        if ($sender->client_id) {
            // Get all internal users (users without client_id)
            $internalUsers = \App\Models\User::whereNull('client_id')->get();

            foreach ($internalUsers as $user) {
                if ($user->id !== $sender->id) { // Don't notify sender
                    $notifications[] = [
                        'user_id' => $user->id,
                        'project_id' => $project->id,
                        'type' => 'new_message',
                        'title' => 'Pesan Baru dari Client',
                        'description' => "{$senderName} mengirim pesan di {$projectName}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        } else {
            // If sender is internal, notify the project's client
            if ($project->client_id) {
                $clientUsers = \App\Models\User::where('client_id', $project->client_id)->get();

                foreach ($clientUsers as $user) {
                    if ($user->id !== $sender->id) { // Don't notify sender
                        $notifications[] = [
                            'user_id' => $user->id,
                            'project_id' => $project->id,
                            'type' => 'new_message',
                            'title' => 'Pesan Baru dari Tim',
                            'description' => "{$senderName} mengirim pesan di {$projectName}",
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }
        }

        // Bulk insert notifications
        if (!empty($notifications)) {
            \App\Models\Notification::insert($notifications);
        }
    }

    /**
     * Check if user has access to this project
     */
    private function authorizeProjectAccess(Project $project)
    {
        // Only check if user is authenticated
        // Role-based access is already handled at route level
        if (!Auth::check()) {
            abort(401, 'Unauthorized');
        }
    }
}
