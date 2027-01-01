<?php

namespace Polar\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stripe\ErrorObject;
use Stripe\Exception\InvalidRequestException;
use Stripe\PaymentIntent;
use Stripe\Service\PaymentIntentService;
use Stripe\StripeClient;

class Payment extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Creates the payment of the order in Stripe, or updates the one it has. */
    public static function start(Order $order): PaymentIntent
    {
        // To find the payment in Stripe, and for its reports.
        $metadata = [
            'order_id' => $order->id,
            'code' => $order->code,
            'email' => $order->customer->email,
        ];

        $paymentIntent = $order->payment?->updateInStripe($order->total, ['metadata' => $metadata]) ?? self::paymentIntents()->create([
            'amount' => $order->total,
            'currency' => strtolower(config('ecommerce.currency')),
            'description' => "Order {$order->code}",
            'metadata' => $metadata,
            // The ones enabled in Stripe, without leaving the checkout.
            'automatic_payment_methods' => ['enabled' => true, 'allow_redirects' => 'never'],
        ]);

        $order->payment()->updateOrCreate(
            ['stripe_id' => $paymentIntent->id],
            ['amount' => $paymentIntent->amount, 'status' => $paymentIntent->status]
        );

        return $paymentIntent;
    }

    /** Changes the amount here and in Stripe. If it is 0, cancels the payment. */
    public function updateAmount(int $amount): void
    {
        if ($amount === (int) $this->amount) {
            return;
        }

        if (! $this->updateInStripe($amount)) {
            return;
        }

        $amount === 0 ? $this->delete() : $this->update(['amount' => $amount]);
    }

    /** If Stripe has it cancelled, or doesn't know it, deletes it: returns null. */
    private function updateInStripe(int $amount, array $values = []): ?PaymentIntent
    {
        try {
            return $amount === 0 ?
                self::paymentIntents()->cancel($this->stripe_id) :
                self::paymentIntents()->update($this->stripe_id, ['amount' => $amount, ...$values]);
        } catch (InvalidRequestException $exception) {
            $isMissing = $exception->getStripeCode() === ErrorObject::CODE_RESOURCE_MISSING;
            $isCanceled = $exception->getError()?->payment_intent?->status === PaymentIntent::STATUS_CANCELED;

            // Any other, such as one already paid, can't be replaced.
            if (! $isMissing && ! $isCanceled) {
                throw $exception;
            }

            $this->delete();

            return null;
        }
    }

    private static function paymentIntents(): PaymentIntentService
    {
        return (new StripeClient(config('ecommerce.secret')))->paymentIntents;
    }
}
