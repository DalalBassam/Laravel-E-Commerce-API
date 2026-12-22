<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $url = config('app.frontend_url') . '/reset-password?token=' . $this->token . '&email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور - Pure Glow JO')
            ->greeting('أهلاً ' . $notifiable->name)
            ->line('وصلنا طلب لإعادة تعيين كلمة المرور الخاصة فيك.')
            ->action('إعادة تعيين كلمة المرور', $url)
            ->line('إذا ما طلبت هذا الإجراء، ممكن تتجاهل هذا الإيميل.')
            ->line('الرابط صالح لمدة 60 دقيقة فقط.');
    }
}