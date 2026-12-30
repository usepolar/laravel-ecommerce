<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Notifications\OrderShippedNotification;

beforeEach(function () {
    Gate::define('manage-shop', fn ($user = null) => true);

    $this->product = createProduct();
    $this->order = createOrder($this->product);
});

it('is only for those who can manage the shop', function () {
    $page = Livewire::test('ecommerce.orders.show', ['order' => $this->order])->assertOk();

    Gate::define('manage-shop', fn ($user = null) => false);

    Livewire::test('ecommerce.orders.index')->assertForbidden();
    Livewire::test('ecommerce.orders.show', ['order' => $this->order])->assertForbidden();
    $page->call('ship')->assertForbidden();
    expect($this->order->refresh()->status)->not->toBe(OrderStatus::Shipped);
});

it('has the routes of the orders, for those who are logged in', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));

    Gate::define('manage-shop', fn ($user = null) => false);
    $this->actingAs(new User)->get($url)->assertForbidden();
})->with(['admin/orders', 'admin/orders/1']);

it('translates the titles of the pages', function () {
    app()->setLocale('ca');
    config(['livewire.component_layout' => 'ecommerce::components.app-layout']);

    $this->actingAs(new User)->get('admin/orders')->assertSee('<title>Comandes - ', false);
    $this->get("admin/orders/{$this->order->id}")->assertSee('<title>Comanda - ', false);
});

it('lets nobody in when the app does not define who can manage the shop', function () {
    $this->app->forgetInstance(Illuminate\Contracts\Auth\Access\Gate::class);
    Gate::clearResolvedInstances();

    Livewire::test('ecommerce.orders.index')->assertForbidden();
});

it('never repeats the code of an order, nor uses characters that get confused', function () {
    Str::createRandomStringsUsingSequence([$this->order->code, 'HMDV0S', 'NEW234']);

    expect(Order::create()->code)->toBe('NEW234')
        ->and(fn () => Order::whereKey($this->order)->update(['code' => 'NEW234']))->toThrow(UniqueConstraintViolationException::class);
})->after(fn () => Str::createRandomStringsNormally());

it('lists the paid orders, and the unpaid ones apart', function () {
    $unpaid = createOrder($this->product, OrderStatus::Draft);
    $cart = createOrder($this->product, OrderStatus::Cart);

    Livewire::test('ecommerce.orders.index')
        ->assertSee($this->order->code)
        ->assertDontSee($unpaid->code)
        ->assertDontSee($cart->code)
        ->set('status', 'unpaid')
        ->assertSee($unpaid->code)
        ->assertDontSee($this->order->code)
        ->assertDontSee($cart->code)
        ->assertSee('Remove the filter')
        ->set('status', '')
        ->assertSee($this->order->code)
        ->assertDontSee('Remove the filter');
});

it('filters the orders by date and by total', function (string $filter, array $values, array $codes, string $label) {
    $this->travelTo('2026-06-15 12:00');
    $this->order->update(['status' => OrderStatus::Cart]);
    foreach (['2026-06-14 23:59' => 1000, '2026-05-10 00:00' => 2050, '2025-01-01 10:00' => 5000] as $date => $total) {
        createOrder($this->product)->update(['paid_at' => $date, 'total' => $total]);
    }

    $page = Livewire::test('ecommerce.orders.index')->set($filter, $values)->assertSee($label);

    expect($page->get('orders')->pluck('total')->all())->toBe($codes)
        ->and($page->get('counts')[''])->toBe(count($codes));
})->with([
    'last days' => ['date', ['op' => 'last', 'amount' => '30', 'unit' => 'days'], [1000], 'last 30 days'],
    'a day' => ['date', ['op' => 'equal', 'from' => '2026-05-10'], [2050], '10/05/2026'],
    'between dates, both included' => ['date', ['op' => 'between', 'from' => '2026-06-14', 'to' => '2026-05-10'], [1000, 2050], 'between 10/05/2026 and 14/06/2026'],
    'since a date' => ['date', ['op' => 'after', 'from' => '2026-05-10'], [1000, 2050], 'since 10/05/2026'],
    'until a date' => ['date', ['op' => 'before', 'to' => '2026-05-10'], [2050, 5000], 'until 10/05/2026'],
    'an amount' => ['total', ['op' => 'equal', 'from' => '20.5'], [2050], '€20.50'],
    'between amounts, both included' => ['total', ['op' => 'between', 'from' => '10', 'to' => '20,50'], [1000, 2050], 'between €10.00 and €20.50'],
    'a minimum' => ['total', ['op' => 'min', 'from' => '20.5'], [2050, 5000], 'at least €20.50'],
    'a maximum' => ['total', ['op' => 'max', 'to' => '20.49'], [1000], 'at most €20.49'],
]);

it('filters the orders by date in an app with immutable dates', function () {
    Date::use(CarbonImmutable::class);

    Livewire::test('ecommerce.orders.index')
        ->set('date', ['op' => 'last', 'amount' => '30', 'unit' => 'days'])
        ->assertSee('last 30 days')
        ->assertSee($this->order->code)
        ->set('date', ['op' => 'equal', 'from' => now()->subYear()->toDateString()])
        ->assertDontSee($this->order->code);
})->after(fn () => Date::useDefault());

it('filters the unpaid orders by the date of the cart', function () {
    $order = createOrder($this->product, OrderStatus::Draft);
    $order->update(['created_at' => '2026-05-10']);

    $page = Livewire::test('ecommerce.orders.index')->set('status', 'unpaid')->set('date', ['op' => 'equal', 'from' => '2026-05-10']);

    expect($page->get('orders')->pluck('id')->all())->toBe([$order->id]);
});

it('ignores the filters that are not right', function (array $query) {
    Livewire::withQueryParams($query)->test('ecommerce.orders.index')->assertOk()->assertSee($this->order->code)->assertDontSee('Remove the filter');
})->with([
    'no operator' => [['date' => ['from' => '2030-01-01'], 'total' => ['from' => '999']]],
    'a date that does not exist' => [['date' => ['op' => 'after', 'from' => '2030-02-31']]],
    'lists' => [['date' => ['op' => ['last'], 'from' => ['x']], 'total' => ['op' => 'min', 'from' => ['999']]]],
    'texts' => [['date' => ['op' => 'last', 'amount' => 'x', 'unit' => 'days'], 'total' => ['op' => 'min', 'from' => 'x']]],
    'not even a list' => [['date' => 'x', 'total' => 'x']],
]);

it('takes the status of the URL only if it is an option of the filter', function (string $status, string $expected) {
    Livewire::withQueryParams(['status' => $status])
        ->test('ecommerce.orders.index')
        ->assertSet('status', $expected);
})->with([['failed', ''], ['cart', ''], ['wrong', ''], ['shipped', 'shipped'], ['unpaid', 'unpaid']]);

it('lists first the last orders paid, not the last carts', function () {
    $this->order->update(['paid_at' => '2026-05-10']);
    $later = createOrder($this->product);
    $later->update(['paid_at' => '2026-05-09']);

    Livewire::test('ecommerce.orders.index')->assertSeeInOrder([$this->order->code, $later->code]);
});

it('searches the orders by customer and by code', function (Closure $search) {
    $other = createOrder($this->product);
    $other->customer->update(['name' => 'Víctor Català', 'email' => 'victor@example.com']);

    Livewire::test('ecommerce.orders.index')
        ->set('search', $search($this->order))
        ->assertSee($this->order->code)
        ->assertDontSee($other->code);
})->with([
    'customer, with spaces' => [fn () => ' rodoreda '],
    'code, as it is pasted' => [fn ($order) => ' '.strtolower($order->code)],
]);

it('links to each order, and counts the products without an image', function () {
    $cart = new Cart(createOrder($this->product, OrderStatus::Cart));
    $deleted = createProduct();
    $cart->add($deleted);
    $cart->order->update(['status' => OrderStatus::Succeeded]);
    $deleted->delete();

    Livewire::test('ecommerce.orders.index')
        ->assertSeeHtml('href="'.route('ecommerce.orders.show', $cart->order).'"')
        ->assertSee('+1');
});

it('gives each line of the address apart, to copy it', function () {
    $this->order->shippingAddress->update(['address_line_2' => '2']);

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->assertViewHas('copy', fn (string $copy) => str_contains($copy, "\nCarrer Gran 1\n2\n08012 Barcelona\n"));
});

it('ships an order with its tracking number and emails the customer once', function () {
    Notification::fake();

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->set('trackingNumber', 'ABC123')
        ->call('ship')
        ->call('ship');

    expect($this->order->refresh())->status->toBe(OrderStatus::Shipped)->tracking_number->toBe('ABC123');
    Notification::assertSentToTimes($this->order->customer, OrderShippedNotification::class, 1);
});

it('ships without the saved tracking number if it is cleared, and with it if there is no new one', function () {
    Notification::fake();
    $this->order->update(['tracking_number' => 'WRONG123']);

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->assertSet('trackingNumber', 'WRONG123')
        ->set('trackingNumber', '')
        ->call('ship');

    expect($this->order->refresh())->status->toBe(OrderStatus::Shipped)->tracking_number->toBeNull();

    $this->order->update(['status' => OrderStatus::Succeeded, 'tracking_number' => 'ABC123']);
    $this->order->markAsShipped();

    expect($this->order->tracking_number)->toBe('ABC123');
});

it('only says that the order is shipped if it is', function () {
    Notification::fake();
    $page = Livewire::test('ecommerce.orders.show', ['order' => $this->order]);
    $this->order->update(['status' => OrderStatus::Refunded]);

    $page->call('ship')->assertNotDispatched('toast-show');

    expect($this->order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and($this->order->markAsShipped())->toBeFalse();
    Notification::assertNothingSent();
});

it('corrects the status without emailing the customer', function () {
    Notification::fake();

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])->set('status', 'shipped')->call('saveStatus');

    expect($this->order->refresh()->status)->toBe(OrderStatus::Shipped);
    Notification::assertNothingSent();
});

it('changes by hand only the paid orders, and never to unpaid', function () {
    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->assertSeeHtml('wire:submit="saveStatus"')
        ->set('status', 'cart')->call('saveStatus')->assertForbidden();

    $unpaid = createOrder($this->product, OrderStatus::Draft);

    Livewire::test('ecommerce.orders.show', ['order' => $unpaid])
        ->assertDontSeeHtml('wire:submit="saveStatus"')
        ->set('status', 'succeeded')->call('saveStatus')->assertForbidden();

    expect($this->order->refresh()->status)->toBe(OrderStatus::Succeeded)
        ->and($unpaid->refresh()->status)->toBe(OrderStatus::Draft);
});

it('saves the note and the tracking number, each one apart', function () {
    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->set('trackingNumber', 'NOT-SAVED')
        ->set('comments', 'Is a gift')
        ->call('saveNote')
        ->assertSee('Is a gift');

    expect($this->order->refresh())->comments->toBe('Is a gift')->tracking_number->toBeNull();

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])
        ->set('trackingNumber', 'ABC123')
        ->call('saveTrackingNumber')
        ->assertSee('ABC123');

    expect($this->order->refresh()->tracking_number)->toBe('ABC123');
});

it('shows how the order was paid', function () {
    $payment = $this->order->payment()->updateOrCreate([], ['stripe_id' => 'pi_1', 'amount' => 1800, 'status' => 'succeeded', 'card_brand' => 'visa', 'card_last_four' => '4242']);

    Livewire::test('ecommerce.orders.show', ['order' => $this->order->fresh()])->assertSee('Paid with Visa 4242');

    $payment->update(['status' => 'requires_payment_method']);

    Livewire::test('ecommerce.orders.show', ['order' => $this->order->fresh()])->assertSee('Not paid')->assertDontSee('Paid with');
});

it('uses the page of the orders that the app has published', function () {
    $views = resource_path('views/vendor/ecommerce');
    File::ensureDirectoryExists("{$views}/admin/orders");
    File::put("{$views}/admin/orders/index.blade.php", '<?php new class extends Livewire\Component {}; ?> <div>My orders</div>');

    try {
        $this->refreshApplication();
        Gate::define('manage-shop', fn ($user = null) => true);

        Livewire::test('ecommerce.orders.index')->assertSee('My orders');
        expect(View::getFinder()->find('ecommerce::admin.orders.show'))->not->toStartWith($views);
    } finally {
        File::deleteDirectory($views);
    }
});

it('keeps what was sold when the product changes', function (Closure $change) {
    $change($this->product);

    expect($this->order->refresh()->items->sole())->name->toBe('Tassa')->quantity->toBe(1)->unit_price->toBe(1800)->total->toBe(1800);

    Livewire::test('ecommerce.orders.show', ['order' => $this->order])->assertSee('Tassa')->assertDontSee('Got');

    $email = (string) (new OrderShippedNotification($this->order))->toMail($this->order->customer)->render();
    expect($email)->toContain('Tassa')->not->toContain('Got');
})->with([
    'renamed' => [fn ($product) => $product->update(['name' => 'Got', 'price' => 5000])],
    'hidden' => [fn ($product) => $product->update(['public' => false])],
    'deleted' => [fn ($product) => $product->delete()],
]);

it('shows the image of the product while it exists', function () {
    $this->product->update(['thumbnail_url' => 'tassa.jpg']);
    Livewire::test('ecommerce.orders.show', ['order' => $this->order])->assertSee('tassa.jpg');

    $this->product->delete();
    Livewire::test('ecommerce.orders.show', ['order' => $this->order->fresh()])->assertDontSee('tassa.jpg');
});
