<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserRegistrationPending extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject('Registrasi Akun - Menunggu Persetujuan Admin')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Terima kasih telah mendaftar di DPSA Tracking System.')
            ->line('Akun Anda sedang dalam proses verifikasi oleh administrator.')
            ->line('Anda akan menerima email konfirmasi setelah akun Anda disetujui.')
            ->line('Proses ini biasanya memakan waktu 1-2 hari kerja.')
            ->salutation('Salam, Tim DPSA');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Registrasi Berhasil',
            'message' => 'Akun Anda sedang menunggu persetujuan administrator.',
            'user' => [
                'id' => $notifiable->id,
                'name' => $notifiable->name,
                'email' => $notifiable->email,
            ],
        ];
    }
}
