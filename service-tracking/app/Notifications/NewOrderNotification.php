<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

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
        // Notifikasi disimpan di database dan dikirim via email
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Pesanan Baru Masuk - ' . ($this->project->name ?? 'Tanpa Nama'))
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Pesanan baru telah masuk dan membutuhkan konfirmasi marketing.')
            ->line('**Detail Pesanan:**')
            ->line('Nama Project: ' . ($this->project->name ?? 'Tanpa Nama'))
            ->line('Tipe Order: ' . ucfirst($this->project->order_type ?? 'N/A'))
            ->line('Status: ' . ($this->project->status ?? 'N/A'))
            ->action('Lihat Detail', config('app.frontend_url') . '/projects/' . $this->project->id)
            ->line('Silakan login ke sistem untuk mengkonfirmasi pesanan ini.')
            ->salutation('Salam, DPSA Tracking System');
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => 'Pesanan Baru Masuk',

            // Gunakan nama project (bukan object)
            'message' => 'Pesanan ' . ($this->project->name ?? 'Tanpa Nama') . ' membutuhkan konfirmasi marketing.',

            // Simpan informasi project sebagai array
            'project' => [
                'id' => $this->project->id,
                'name' => $this->project->name,
                'client_id' => $this->project->client_id,
                'order_type' => $this->project->order_type,
                'status' => $this->project->status,
            ],
        ];
    }
}
