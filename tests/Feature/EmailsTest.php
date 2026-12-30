<?php

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Notifications\NewOrderNotification;
use Polar\Ecommerce\Notifications\OrderConfirmationNotification;
use Polar\Ecommerce\Notifications\OrderShippedNotification;

it('confirms the order to the customer', function () {
    $order = createOrder(createProduct());
    $order->shippingAddress->update(['state' => 'Girona']);

    $email = (string) (new OrderConfirmationNotification($order))->toMail($order->customer)->render();

    expect($email)->toContain($order->code, 'Tassa', 'Carrer Gran 1', '08012 Barcelona, Girona');
});

it('links to the order in the email of the shop, if the app has the pages', function () {
    $order = createOrder(createProduct());
    $render = fn () => (string) (new NewOrderNotification($order))->toMail($order->customer)->render();
    $link = '"'.route('ecommerce.orders.show', $order).'"';

    expect($render())->toContain('mailto:'.$order->customer->email)->not->toContain($link);

    Gate::define('manage-shop', fn () => true);

    expect($render())->toContain($link);
});

it('replies to the customer from the email of the shop', function () {
    $order = createOrder(createProduct());

    expect((new NewOrderNotification($order))->toMail($order->customer)->replyTo)
        ->toBe([[$order->customer->email, $order->customer->name]]);
});

it('says where to write, and replies there', function (string $notification) {
    config(['ecommerce.contact_email' => 'help@example.com']);
    $order = createOrder(createProduct());

    $email = (new $notification($order))->toMail($order->customer);

    expect((string) $email->render())->toContain('mailto:help@example.com')
        ->and($email->replyTo)->toBe([['help@example.com', null]]);

    config(['ecommerce.contact_email' => null]);

    $email = (new $notification($order))->toMail($order->customer);

    expect((string) $email->render())->not->toContain('mailto:')
        ->and($email->replyTo)->toBe([]);
})->with([OrderConfirmationNotification::class, OrderShippedNotification::class]);

it('leaves no comma without a state', function () {
    $order = createOrder(createProduct());
    $order->shippingAddress->update(['state' => null]);

    $email = (string) (new OrderConfirmationNotification($order))->toMail($order->customer)->render();

    expect($email)->toContain('08012 Barcelona<br')->not->toContain('08012 Barcelona,');
});

it('emails the new orders to every address of the config', function () {
    Notification::fake();
    config(['ecommerce.orders.email' => 'one@example.com, two@example.com,']);

    createOrder(createProduct(), OrderStatus::Draft)->markAsPaid();

    Notification::assertSentOnDemand(
        NewOrderNotification::class,
        fn ($notification, $channels, $shop) => $shop->routes['mail'] === ['one@example.com', 'two@example.com'],
    );
});

it('emails only the customer if the shop has no address', function () {
    Notification::fake();
    config(['ecommerce.orders.email' => null]);

    createOrder(createProduct(), OrderStatus::Draft)->markAsPaid();

    Notification::assertCount(1);
    Notification::assertSentTo(Order::sole()->customer, OrderConfirmationNotification::class);
});

it('emails the shop even if the email of the customer fails', function () {
    config(['queue.default' => 'sync', 'mail.default' => 'array']);
    $order = createOrder(createProduct(), OrderStatus::Draft);
    $sent = [];
    Event::listen(function (MessageSending $event) use (&$sent): void {
        $to = $event->message->getTo()[0]->getAddress();
        throw_if($to === 'merce@example.com', 'The address does not exist.');
        $sent[] = $to;
    });

    expect($order->markAsPaid())->toBeTrue()
        ->and($order->markAsShipped())->toBeTrue()
        ->and($sent)->toBe(['admin@example.com']);
});

it('does not let the customer write links or format', function (string $notification, string $text) {
    $order = createOrder(createProduct());
    $order->items()->update(['name' => $text]);
    $order->customer->update(['name' => $text]);
    $order->shippingAddress->update(['address_line_1' => $text, 'city' => $text, 'zip' => $text, 'phone' => $text]);

    $email = (new $notification($order))->toMail($order->customer);

    expect((string) $email->render())
        ->toContain('Evil')
        ->not->toMatch('/<(a|img)[^>]+evil/')
        ->not->toMatch('/<(h1|strong)[^>]*>Evil/')
        ->and((string) app(Markdown::class)->renderText($email->markdown, $email->data()))->toContain(Str::squish($text));
})->with([
    'confirmation' => OrderConfirmationNotification::class,
    'new order' => NewOrderNotification::class,
    'shipped' => OrderShippedNotification::class,
])->with([
    'link' => '[Evil](https://evil.test)',
    'image' => '![Evil](https://evil.test/a.png)',
    'autolink' => '<https://evil.test> Evil',
    'html' => '<a href="https://evil.test">Evil</a>',
    'apostrophe' => "Evil d'Evil & Evil",
]);
