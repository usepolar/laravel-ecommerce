<?php

namespace Polar\Ecommerce\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Polar\Ecommerce\Models\Payment;
use Stripe\Event;
use Stripe\Exception\ExceptionInterface;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

class StripeWebhookController
{
    public function __invoke(Request $request): Response
    {
        $event = Event::constructFrom((array) json_decode($request->getContent(), true));

        match ($event->type ?? null) {
            'payment_intent.succeeded' => $this->succeeded($event->data->object),
            'payment_intent.payment_failed' => $this->failed($event->data->object),
            default => null,
        };

        return new Response('Webhook handled');
    }

    private function succeeded(PaymentIntent $paymentIntent): void
    {
        $payment = Payment::firstWhere('stripe_id', $paymentIntent->id);

        if (! $payment) {
            return;
        }

        // Before asking for the card, as Stripe may take long to answer.
        $payment->order->markAsPaid();

        $payment->update([
            'status' => $paymentIntent->status,
            'stripe_error_message' => null,
            ...$this->card($paymentIntent),
        ]);
    }

    private function failed(PaymentIntent $paymentIntent): void
    {
        $payment = Payment::firstWhere('stripe_id', $paymentIntent->id);

        // The event may arrive after the payment.
        if (! $payment?->order->markAsFailed()) {
            return;
        }

        $error = $paymentIntent->last_payment_error ?? null;

        $payment->update([
            'status' => $paymentIntent->status,
            'card_brand' => $error->payment_method->card->brand ?? null,
            'card_last_four' => $error->payment_method->card->last4 ?? null,
            'stripe_error_message' => $error->message ?? null,
        ]);
    }

    /** Stripe only sends the id of the card. The order doesn't depend on it. */
    private function card(PaymentIntent $paymentIntent): array
    {
        if (! isset($paymentIntent->payment_method)) {
            return [];
        }

        try {
            $method = (new StripeClient(config('ecommerce.secret')))->paymentMethods->retrieve($paymentIntent->payment_method);
        } catch (ExceptionInterface $exception) {
            report($exception);

            return [];
        }

        return [
            'card_brand' => $method->card->brand ?? null,
            'card_last_four' => $method->card->last4 ?? null,
        ];
    }
}
