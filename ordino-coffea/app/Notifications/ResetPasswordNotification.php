<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}
    public function via($notifiable): array { return ['mail']; }
    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
        return (new MailMessage)->subject('Atur ulang kata sandi Ordino Coffee')
            ->greeting('Halo, ' . $notifiable->name)
            ->line('Ada permintaan untuk mengatur ulang kata sandi akunmu.')
            ->action('Buat kata sandi baru', $url)
            ->line('Tautan ini berlaku 60 menit. Kalau kamu tidak memintanya, abaikan email ini.')
            ->salutation('Salam, Ordino Coffee');
    }
}
