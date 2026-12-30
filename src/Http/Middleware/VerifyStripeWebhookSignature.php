<?php

namespace Polar\Ecommerce\Http\Middleware;

use Closure;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;
use Symfony\Component\HttpFoundation\Response;

class VerifyStripeWebhookSignature
{
    /** Without the secret, anybody could mark an order as paid. */
    public function handle($request, Closure $next): Response
    {
        if (! config('ecommerce.webhook.secret')) {
            if (! app()->environment('local', 'testing')) {
                throw new RuntimeException('Set STRIPE_WEBHOOK_SECRET to receive the Stripe webhooks.');
            }

            return $next($request);
        }

        try {
            WebhookSignature::verifyHeader(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                config('ecommerce.webhook.secret'),
                config('ecommerce.webhook.tolerance')
            );
        } catch (SignatureVerificationException $exception) {
            return new Response('Webhook signature verification failed', 403);
        }

        return $next($request);
    }
}
