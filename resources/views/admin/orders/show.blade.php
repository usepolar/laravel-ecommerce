<?php

use Flux\Flux;
use Illuminate\Support\Js;
use Illuminate\View\View;
use Livewire\Component;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Order;
use Symfony\Component\Intl\Countries;

new class extends Component
{
    use ManagesShop;

    public Order $order;

    public string $status = '';

    public string $trackingNumber = '';

    public string $comments = '';

    public function mount(): void
    {
        $this->status = $this->order->status->value;
        $this->trackingNumber = (string) $this->order->tracking_number;
        $this->comments = (string) $this->order->comments;
    }

    /** Corrects a paid order. Doesn't email the customer, unlike ship(). */
    public function saveStatus(): void
    {
        $status = OrderStatus::tryFrom($this->status);

        // Only Stripe says if an order is paid.
        abort_unless($this->order->isPaid() && in_array($status, OrderStatus::paid(), true), 403);

        $this->order->update(['status' => $status]);

        Flux::modal('status')->close();
        Flux::toast(__('Status updated.'), variant: 'success');
    }

    public function ship(): void
    {
        $this->validate(['trackingNumber' => ['nullable', 'string', 'max:191']]);

        $shipped = $this->order->markAsShipped($this->trackingNumber);
        $this->status = $this->order->status->value;

        Flux::modal('ship')->close();

        if ($shipped) {
            Flux::toast(__('Order :code marked as shipped.', ['code' => $this->order->code]), variant: 'success');
        }
    }

    public function saveTrackingNumber(): void
    {
        $this->validate(['trackingNumber' => ['nullable', 'string', 'max:191']]);

        $this->order->update(['tracking_number' => $this->trackingNumber ?: null]);

        Flux::modal('tracking-number')->close();
        Flux::toast(__('Order saved.'), variant: 'success');
    }

    public function saveNote(): void
    {
        $this->validate(['comments' => ['nullable', 'string', 'max:5000']]);

        $this->order->update(['comments' => $this->comments ?: null]);

        Flux::modal('note')->close();
        Flux::toast(__('Order saved.'), variant: 'success');
    }

    /** The lines of the address, as they go on the label. */
    private function addressLines(): array
    {
        if (! $address = $this->order->shippingAddress) {
            return [];
        }

        $country = Countries::exists($address->country) ? Countries::getName($address->country, app()->getLocale()) : $address->country;

        return array_values(array_filter([
            $address->name,
            $address->address_line_1,
            $address->address_line_2,
            trim("{$address->zip} {$address->city}"),
            collect([$address->state, $country])->filter()->unique()->join(', '),
        ]));
    }

    public function with(): array
    {
        return [
            'items' => $this->order->items()->with('product')->get(),
            'payment' => $this->order->payment,
            'address' => $address = $this->addressLines(),
            'copy' => implode("\n", $address),
        ];
    }

    public function rendering(View $view): void
    {
        $view->title(__('Order'));
    }
};
?>

<div class="flex max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:breadcrumbs class="mb-2">
                <flux:breadcrumbs.item :href="route('ecommerce.orders.index')" wire:navigate>{{ __('Orders') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $order->code }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <div class="flex items-center gap-3">
                <flux:heading size="xl" level="1">{{ __('Order :code', ['code' => $order->code]) }}</flux:heading>
                <x-ecommerce::admin.order-status :status="$order->status" />
            </div>
            <flux:text class="mt-1">{{ $order->date()->format('d/m/Y H:i') }}</flux:text>
        </div>

        @if ($order->isPaid())
            <div class="flex items-center gap-2">
                @if ($order->isReadyForShipping())
                    <flux:modal.trigger name="ship">
                        <flux:button variant="primary" icon="truck">{{ __('Mark as shipped') }}</flux:button>
                    </flux:modal.trigger>
                @endif
                <flux:dropdown align="end">
                    <flux:button icon="ellipsis-horizontal" :aria-label="__('More actions')" />
                    <flux:menu>
                        <flux:modal.trigger name="status">
                            <flux:menu.item icon="pencil-square">{{ __('Change the status') }}</flux:menu.item>
                        </flux:modal.trigger>
                    </flux:menu>
                </flux:dropdown>
            </div>
        @endif
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <flux:card class="min-w-0 lg:col-span-2">
            <flux:heading level="2" size="lg">{{ __('Products') }}</flux:heading>
            <div class="mt-4 flex flex-col gap-4">
                @foreach ($items as $item)
                    <x-ecommerce::admin.item :item="$item->product" :name="$item->name" wire:key="item-{{ $item->product_id }}">
                        <x-ecommerce::admin.item-total :item="$item" />
                    </x-ecommerce::admin.item>
                @endforeach
            </div>

            <flux:separator class="my-4" />

            <div class="flex items-center justify-between">
                <flux:heading>{{ __('Total') }}</flux:heading>
                <flux:heading size="lg" class="tabular-nums">{{ format_price($order->total) }}</flux:heading>
            </div>
            <div class="mt-1 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                @if (! $payment)
                    <flux:text>{{ __('No payments.') }}</flux:text>
                @else
                    <flux:text class="flex items-center gap-1.5">
                        @if ($payment->status !== 'succeeded')
                            {{ __('Not paid') }}
                        @else
                            <flux:icon.check variant="micro" class="text-green-600 dark:text-green-400" />
                            {{ $payment->card_last_four ? __('Paid with :card', ['card' => ucfirst($payment->card_brand).' '.$payment->card_last_four]) : __('Paid') }}
                        @endif
                    </flux:text>
                    <flux:link class="text-sm" :href="'https://dashboard.stripe.com/payments/'.$payment->stripe_id" target="_blank" rel="noopener">{{ __('View in Stripe') }}</flux:link>
                @endif
            </div>
            @if ($payment?->stripe_error_message)
                <flux:text class="mt-1" color="red">{{ $payment->stripe_error_message }}</flux:text>
            @endif
        </flux:card>

        <flux:card class="flex min-w-0 flex-col gap-4">
            @if ($address)
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <flux:heading level="2" size="lg">{{ __('Ship to') }}</flux:heading>
                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="clipboard-document"
                            inset="right"
                            x-data="{ copied: false }"
                            x-on:click="navigator.clipboard.writeText({{ Js::from($copy) }}); copied = true; setTimeout(() => copied = false, 2000)"
                            :aria-label="__('Copy the address')"
                        ><span aria-live="polite" x-text="copied ? {{ Js::from(__('Copied')) }} : {{ Js::from(__('Copy')) }}">{{ __('Copy') }}</span></flux:button>
                    </div>
                    <flux:text variant="strong" class="mt-2">
                        @foreach ($address as $line)
                            {{ $line }}<br>
                        @endforeach
                    </flux:text>
                </div>
            @else
                <flux:heading level="2" size="lg">{{ __('Customer') }}</flux:heading>
            @endif

            @if ($order->customer?->email || $order->shippingAddress?->phone)
                <div class="flex flex-col gap-1 text-sm">
                    @if ($email = $order->customer?->email)
                        <flux:link class="break-all" :href="'mailto:'.$email">{{ $email }}</flux:link>
                    @endif
                    @if ($phone = $order->shippingAddress?->phone)
                        <flux:link variant="subtle" :href="'tel:'.preg_replace('/[^\d+]/', '', $phone)">{{ $phone }}</flux:link>
                    @endif
                </div>
            @endif

            @if ($order->tracking_number || $order->status === OrderStatus::Shipped)
                <flux:separator />
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <flux:heading level="3">{{ __('Tracking number') }}</flux:heading>
                        <flux:modal.trigger name="tracking-number">
                            <flux:button size="sm" variant="ghost" inset :aria-label="($order->tracking_number ? __('Edit') : __('Add')).': '.__('Tracking number')">{{ $order->tracking_number ? __('Edit') : __('Add') }}</flux:button>
                        </flux:modal.trigger>
                    </div>
                    @if ($order->tracking_number)
                        <flux:text class="mt-1 break-all">{{ $order->tracking_number }}</flux:text>
                    @endif
                </div>
            @endif

            <flux:separator />
            <div>
                <div class="flex items-center justify-between gap-2">
                    <flux:heading level="3">{{ __('Note') }}</flux:heading>
                    <flux:modal.trigger name="note">
                        <flux:button size="sm" variant="ghost" inset :aria-label="($order->comments ? __('Edit') : __('Add')).': '.__('Note')">{{ $order->comments ? __('Edit') : __('Add') }}</flux:button>
                    </flux:modal.trigger>
                </div>
                @if ($order->comments)
                    <flux:text class="mt-1 whitespace-pre-line wrap-anywhere">{{ $order->comments }}</flux:text>
                @endif
            </div>
        </flux:card>
    </div>

    <flux:modal name="ship" class="w-full max-w-md">
        <form wire:submit="ship" class="flex flex-col gap-6">
            <div>
                <flux:heading level="2" size="lg">{{ __('Mark as shipped') }}</flux:heading>
                <flux:text class="mt-2">{{ __('The customer will get an email saying that the order is on its way.') }}</flux:text>
            </div>
            <flux:input wire:model="trackingNumber" :label="__('Tracking number')" :description="__('Optional. It is included in the email.')" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Mark as shipped') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="tracking-number" class="w-full max-w-md">
        <form wire:submit="saveTrackingNumber" class="flex flex-col gap-6">
            <flux:heading level="2" size="lg">{{ __('Tracking number') }}</flux:heading>
            <flux:input wire:model="trackingNumber" :aria-label="__('Tracking number')" :description="__('Changing it here does not email the customer.')" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="note" class="w-full max-w-md">
        <form wire:submit="saveNote" class="flex flex-col gap-6">
            <flux:heading level="2" size="lg">{{ __('Note') }}</flux:heading>
            <flux:textarea wire:model="comments" :aria-label="__('Note')" :description="__('The customer does not see it.')" rows="4" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($order->isPaid())
        <flux:modal name="status" class="w-full max-w-md">
            <form wire:submit="saveStatus" class="flex flex-col gap-6">
                <div>
                    <flux:heading level="2" size="lg">{{ __('Change the status') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Changing it here does not email the customer or change the stock. To return the money, make the refund in Stripe.') }}</flux:text>
                </div>
                <flux:select wire:model="status" :label="__('Status')">
                    @foreach (OrderStatus::paid() as $case)
                        <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
