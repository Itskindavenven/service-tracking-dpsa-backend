<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserAccountApproved extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = config('app.frontend_url') . '/login';

        return (new MailMessage)
            ->subject('Akun Anda Telah Disetujui')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kabar baik! Akun Anda di DPSA Tracking System telah disetujui.')
            ->line('Anda sekarang dapat login dan menggunakan sistem.')
            ->action('Login Sekarang', $loginUrl)
            ->line('Gunakan email dan password yang Anda daftarkan untuk login.')
            ->line('Jika Anda mengalami kesulitan, silakan hubungi administrator.')
            ->salutation('Selamat datang di DPSA Tracking System!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Akun Disetujui',
            'message' => 'Akun Anda telah disetujui. Anda sekarang dapat login ke sistem.',
            'user' => [
                'id' => $notifiable->id,
                'name' => $notifiable->name,
                'email' => $notifiable->email,
            ],
        ];
    }
}
