<?php

namespace Polar\Ecommerce\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Polar\Ecommerce\Models\Order;

class NewOrderNotification extends Notification implements ShouldQueue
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
            ->subject(__('New order :code', ['code' => $this->order->code]))
            ->replyTo($this->order->customer->email, $this->order->customer->name)
            ->markdown('ecommerce::mail.order.new', [
                'order' => $this->order,
            ]);
    }
}
