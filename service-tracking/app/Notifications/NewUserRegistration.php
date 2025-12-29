<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewUserRegistration extends Notification implements ShouldQueue
{
    use Queueable;

    protected $user;

    /**
     * Create a new notification instance.
     */
    public function __construct($user)
    {
        $this->user = $user;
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
        $approvalUrl = config('app.frontend_url') . '/admin/users/pending';

        return (new MailMessage)
            ->subject('Registrasi User Baru - Perlu Persetujuan')
            ->greeting('Halo Admin,')
            ->line('User baru telah mendaftar dan memerlukan persetujuan Anda.')
            ->line('**Detail User:**')
            ->line('Nama: ' . $this->user->name)
            ->line('Email: ' . $this->user->email)
            ->line('Role: ' . ($this->user->getRoleNames()->first() ?? 'N/A'))
            ->line('Tanggal Registrasi: ' . $this->user->created_at->format('d M Y H:i'))
            ->action('Review Registrasi', $approvalUrl)
            ->line('Silakan login ke sistem untuk menyetujui atau menolak registrasi ini.')
            ->salutation('Salam, DPSA Tracking System');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Registrasi User Baru',
            'message' => 'User baru ' . $this->user->name . ' memerlukan persetujuan.',
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'role' => $this->user->getRoleNames()->first() ?? 'N/A',
                'created_at' => $this->user->created_at,
            ],
        ];
    }
}
