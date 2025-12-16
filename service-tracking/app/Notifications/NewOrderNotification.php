<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    protected $project;

    public function __construct($project)
    {
        $this->project = $project;
    }

    public function via($notifiable)
    {
        // Notifikasi disimpan di database
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => 'Pesanan Baru Masuk',

            // Gunakan nama project (bukan object)
            'message' => 'Pesanan ' . ($this->project->name ?? 'Tanpa Nama') . ' membutuhkan konfirmasi marketing.',

            // Simpan informasi project sebagai array
            'project' => [
                'id'   => $this->project->id,
                'name' => $this->project->name,
                'client_id' => $this->project->client_id,
                'order_type' => $this->project->order_type,
                'status' => $this->project->status,
            ],
        ];
    }
}
