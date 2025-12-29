<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserAccountRejected extends Notification implements ShouldQueue
{
    use Queueable;

    protected $reason;

    /**
     * Create a new notification instance.
     */
    public function __construct($reason = null)
    {
        $this->reason = $reason ?? 'Tidak ada alasan yang diberikan.';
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
        $contactEmail = config('mail.from.address');

        return (new MailMessage)
            ->subject('Registrasi Akun Ditolak')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Mohon maaf, registrasi akun Anda di DPSA Tracking System tidak dapat disetujui.')
            ->line('**Alasan:**')
            ->line($this->reason)
            ->line('Jika Anda merasa ini adalah kesalahan atau memiliki pertanyaan, silakan hubungi administrator di ' . $contactEmail)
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
            'title' => 'Akun Ditolak',
            'message' => 'Registrasi akun Anda ditolak. Alasan: ' . $this->reason,
            'user' => [
                'id' => $notifiable->id,
                'name' => $notifiable->name,
                'email' => $notifiable->email,
            ],
            'reason' => $this->reason,
        ];
    }
}
