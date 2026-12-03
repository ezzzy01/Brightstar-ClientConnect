<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email sent to a new user when an admin approves their account. */
class AccountApproved extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your ClientConnect account is ready')
            ->greeting("Hi {$notifiable->name},")
            ->line("An admin has approved your account. Your role is {$notifiable->role->label()}.")
            ->action('Sign in', route('login'));
    }
}
