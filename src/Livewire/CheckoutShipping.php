<?php

namespace Polar\Ecommerce\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Polar\Ecommerce\Cart;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Models\Address;
use Polar\Ecommerce\Models\Customer;
use Polar\Ecommerce\Models\Order;
use Polar\Ecommerce\Models\Payment;
use Stripe\ErrorObject;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\ExceptionInterface;
use Stripe\PaymentIntent;
use Symfony\Component\Intl\Countries;

class CheckoutShipping extends Component
{
    private const ADDRESS = ['name', 'address_line_1', 'address_line_2', 'zip', 'city', 'state', 'country', 'phone'];

    public $name;

    public $email;

    public $address_line_1;

    public $address_line_2;

    public $zip;

    public $city;

    public $state;

    public $country;

    public $phone;

    public function mount(): void
    {
        $order = Cart::current()->order;

        // The customer comes back: what they sent, and what they only wrote.
        $this->fill([
            ...$order->shippingAddress?->only(self::ADDRESS) ?? [],
            ...$order->customer?->only('email') ?? [],
            ...session("checkout.{$order->id}", []),
        ]);

        $countries = array_keys($this->countries());

        if (! in_array($this->country, $countries, true)) {
            $this->country = count($countries) === 1 ? $countries[0] : null;
        }
    }

    /** Remembers each field, in case the customer leaves before sending them. */
    public function updated(string $property, mixed $value): void
    {
        $this->resetErrorBag($property);

        if (in_array($property, ['email', ...self::ADDRESS], true) && is_string($value) && $id = Cart::current()->order->id) {
            session(["checkout.{$id}.{$property}" => $value]);
        }
    }

    /** The secret of the payment, that Stripe needs to charge it. */
    public function submit(): ?string
    {
        return $this->preparePayment($this->validate($this->rules()));
    }

    /** From a wallet: some countries have no state, city or postal code. */
    public function express(array $data): ?string
    {
        return $this->preparePayment(Validator::validate($data, [
            ...$this->rules(),
            'zip' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
        ]));
    }

    private function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'zip' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'country' => [
                'required',
                Rule::in(array_keys($this->countries())),
            ],
            'phone' => 'required|string|max:255',
        ];
    }

    private function preparePayment(array $validated): ?string
    {
        // In a single line: a blank one would end the HTML of the emails.
        $data = array_map(Str::squish(...), array_map(strval(...), $validated));

        $cart = Cart::current();

        if ($cart->isEmpty()) {
            $this->redirect(url(config('ecommerce.shop_path')));

            return null;
        }

        try {
            $paymentIntent = $cart->whileUnpaid(fn () => $this->startPayment($cart->order, $data));
        } catch (ExceptionInterface $exception) {
            report($exception);

            $this->addError('payment', $this->isTooLow($cart->order, $exception)
                ? __('The total is below the minimum for paying online. Add another product to your cart.')
                : __('Something went wrong. Try again in a few minutes.'));

            return null;
        }

        if (! $paymentIntent) {
            $this->redirect(url(config('ecommerce.shop_path')));

            return null;
        }

        session()->forget("checkout.{$cart->order->id}");

        return $paymentIntent->client_secret;
    }

    /** Stripe has a minimum for each currency, such as 0.50 €. */
    private function isTooLow(Order $order, ExceptionInterface $exception): bool
    {
        return $order->total === 0
            || ($exception instanceof ApiErrorException && $exception->getStripeCode() === ErrorObject::CODE_AMOUNT_TOO_SMALL);
    }

    private function startPayment(Order $order, array $data): PaymentIntent
    {
        $address = $order->shippingAddress ?? new Address;
        $address->fill(['address_line_2' => null, ...Arr::except($data, 'email')])->save();

        $customer = $order->customer ?? new Customer;
        $customer->fill([...Arr::only($data, ['name', 'email']), 'locale' => app()->getLocale()])->save();

        $order->shippingAddress()->associate($address);
        $order->customer()->associate($customer);

        $order->update(['status' => OrderStatus::Draft]);

        return Payment::start($order);
    }

    public function render(): View
    {
        return view('ecommerce::livewire.checkout-shipping', ['countries' => $this->countries()]);
    }

    /** The names of the countries of the config, by code. */
    private function countries(): array
    {
        $names = Countries::getNames(app()->getLocale());
        $codes = config('ecommerce.countries');

        return $codes ? array_intersect_key($names, array_flip($codes)) : $names;
    }
}
