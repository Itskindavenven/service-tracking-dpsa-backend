<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;

class ActivityLogService
{
    /**
     * Log a status change
     */
    public static function logStatusChange(Project $project, string $oldStatus, string $newStatus, ?User $user = null)
    {
        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $user?->id,
            'action' => 'status_changed',
            'description' => "Status berubah dari '{$oldStatus}' menjadi '{$newStatus}'",
            'metadata' => [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ],
        ]);
    }

    /**
     * Log a file upload
     */
    public static function logFileUpload(Project $project, string $fileType, string $fileName, User $user)
    {
        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'action' => 'file_uploaded',
            'description' => "{$user->name} mengunggah {$fileType}: {$fileName}",
            'metadata' => [
                'file_type' => $fileType,
                'file_name' => $fileName,
            ],
        ]);
    }

    /**
     * Log a design action
     */
    public static function logDesignAction(Project $project, string $action, User $user, ?array $metadata = null)
    {
        $descriptions = [
            'design_uploaded' => "{$user->name} mengunggah desain final",
            'design_approved' => "{$user->name} menyetujui desain",
            'revision_requested' => "{$user->name} meminta revisi desain",
        ];

        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'action' => $action,
            'description' => $descriptions[$action] ?? "{$user->name} melakukan aksi: {$action}",
            'metadata' => $metadata,
        ]);
    }

    /**
     * Log a user message
     */
    public static function logUserMessage(Project $project, User $user, string $message)
    {
        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'action' => 'message_sent',
            'description' => "{$user->name} mengirim pesan",
            'metadata' => [
                'message_preview' => substr($message, 0, 100),
            ],
        ]);
    }

    /**
     * Log a generic project action
     */
    public static function log(Project $project, string $action, string $description, ?User $user = null, ?array $metadata = null)
    {
        return ActivityLog::create([
            'project_id' => $project->id,
            'user_id' => $user?->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
