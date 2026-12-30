<?php

namespace Polar\Ecommerce\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Polar\Ecommerce\Models\Order;

class OrderConfirmationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Order :code confirmation', ['code' => $this->order->code]))
            ->when(config('ecommerce.contact_email'), fn (MailMessage $mail, string $email) => $mail->replyTo($email))
            ->markdown('ecommerce::mail.order.confirmation', [
                'order' => $this->order,
            ]);
    }
}
