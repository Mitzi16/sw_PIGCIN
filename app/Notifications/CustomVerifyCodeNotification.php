<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomVerifyCodeNotification extends Notification
{
    use Queueable;

    // 1. Declarar la propiedad para el código
    public $code;

    /**
     * Create a new notification instance.
     */
    public function __construct($code)
    {
        // 2. Asignar el código a la propiedad
        $this->code = $code;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Tu código de verificación')
            ->line('Tu código para verificar tu cuenta es:')
            ->line("**{$this->code}**") // Ahora sí funcionará
            ->line('Ingresa este código en la página de verificación.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}