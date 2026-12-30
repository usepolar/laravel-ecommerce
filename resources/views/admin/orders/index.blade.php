<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Filters\DateFilter;
use Polar\Ecommerce\Filters\TotalFilter;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Customer;
use Polar\Ecommerce\Models\Order;

new class extends Component
{
    use ManagesShop, WithPagination;

    /** A status, 'unpaid', or empty for the paid ones. */
    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    /** The values of a DateFilter. */
    #[Url]
    public array $date = [];

    /** The values of a TotalFilter. */
    #[Url]
    public array $total = [];

    /** The status comes from the URL: if it is not right, there is no filter. */
    public function mount(): void
    {
        if ($this->status !== 'unpaid' && ! in_array(OrderStatus::tryFrom($this->status), OrderStatus::paid(), true)) {
            $this->status = '';
        }
    }

    public function updated(): void
    {
        $this->date = (new DateFilter($this->date))->values;
        $this->total = (new TotalFilter($this->total))->values;
        $this->resetPage();
    }

    /** The text of each option of the filter. */
    public function label(string $status): string
    {
        return match ($status) {
            'unpaid' => OrderStatus::Draft->label(),
            default => OrderStatus::tryFrom($status)?->label() ?? __('All paid'),
        };
    }

    /** The orders of every status, with the other filters. */
    private function filtered(): Builder
    {
        $search = trim($this->search);

        return Order::query()
            ->tap((new DateFilter($this->date))->apply(...))
            ->tap((new TotalFilter($this->total))->apply(...))
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('code', strtoupper($search))
                ->orWhereHasMorph('customer', Customer::class, fn (Builder $customer) => $customer->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"))));
    }

    #[Computed]
    public function counts(): array
    {
        $counts = $this->filtered()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $paid = collect(OrderStatus::paid())->mapWithKeys(fn (OrderStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]);

        return ['' => $paid->sum(), ...$paid, 'unpaid' => $counts->only(array_column(OrderStatus::unpaid(), 'value'))->sum()];
    }

    #[Computed]
    public function orders()
    {
        return $this->filtered()
            ->with(['customer', 'items.product'])
            ->whereIn('status', match ($this->status) {
                '' => OrderStatus::paid(),
                'unpaid' => OrderStatus::unpaid(),
                default => [$this->status],
            })
            ->latest('paid_at')
            ->latest('id')
            ->paginate(25);
    }

    public function rendering(View $view): void
    {
        $view->title(__('Orders'));
    }
};
?>

<div class="flex flex-col gap-6">
    <flux:heading size="xl" level="1">{{ __('Orders') }}</flux:heading>

    <div class="flex flex-wrap items-center gap-2">
        <x-ecommerce::admin.filter :label="__('Status')" :value="$this->status === '' ? null : $this->label($this->status)" clear="$set('status', '')">
            <flux:menu.radio.group wire:model.live="status">
                @foreach ($this->counts as $value => $count)
                    <flux:menu.radio :value="$value" :checked="$value === $this->status">
                        {{ $this->label($value) }} <span class="ms-auto ps-4 text-zinc-500 tabular-nums dark:text-zinc-400">{{ $count }}</span>
                    </flux:menu.radio>
                @endforeach
            </flux:menu.radio.group>
        </x-ecommerce::admin.filter>
        <x-ecommerce::admin.date-filter :label="__('Date')" :filter="new DateFilter($this->date)" model="date" />
        <x-ecommerce::admin.total-filter :label="__('Amount')" :filter="new TotalFilter($this->total)" model="total" />

        <div class="w-full sm:ms-auto sm:w-80">
            <flux:input
                wire:model.live.debounce.300ms="search"
                size="sm"
                icon="magnifying-glass"
                :placeholder="__('Code, name or email')"
                :aria-label="__('Search orders')"
                clearable
            />
        </div>
    </div>

    <flux:table :paginate="$this->orders">
        <flux:table.columns>
            <flux:table.column class="md:hidden">{{ __('Orders') }}</flux:table.column>
            <flux:table.column class="ps-0! max-md:hidden">{{ __('Code') }}</flux:table.column>
            <flux:table.column class="max-md:hidden">{{ __('Customer') }}</flux:table.column>
            <flux:table.column class="max-xl:hidden">{{ __('Products') }}</flux:table.column>
            <flux:table.column class="max-md:hidden">{{ __('Status') }}</flux:table.column>
            <flux:table.column class="max-md:hidden">{{ __('Date') }}</flux:table.column>
            <flux:table.column align="end" class="max-md:hidden">{{ __('Total') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->orders as $order)
                <flux:table.row :key="$order->id" class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-white/5" x-on:click="Livewire.navigate('{{ route('ecommerce.orders.show', $order) }}')">
                    {{-- On a phone, everything in one cell --}}
                    <flux:table.cell class="w-full max-w-0 pe-0! md:hidden">
                        <div class="flex justify-between gap-4">
                            <a href="{{ route('ecommerce.orders.show', $order) }}" wire:navigate x-on:click.stop class="truncate font-medium text-zinc-800 dark:text-white">{{ $order->customer?->name ?? $order->code }}</a>
                            <span class="font-medium tabular-nums text-zinc-800 dark:text-white">{{ format_price($order->total) }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-between gap-4">
                            <span class="tabular-nums"><span class="font-mono">{{ $order->code }}</span> · {{ $order->date()->format('d/m/Y') }}</span>
                            <x-ecommerce::admin.order-status :status="$order->status" inset="top bottom" />
                        </div>
                    </flux:table.cell>
                    <flux:table.cell variant="strong" class="ps-0! font-mono max-md:hidden">
                        <a href="{{ route('ecommerce.orders.show', $order) }}" wire:navigate x-on:click.stop>{{ $order->code }}</a>
                    </flux:table.cell>
                    <flux:table.cell class="max-w-56 max-md:hidden"><x-ecommerce::admin.customer :order="$order">{{ $order->customer?->email }}</x-ecommerce::admin.customer></flux:table.cell>
                    <flux:table.cell class="max-xl:hidden">
                        @php($products = $order->items->pluck('product')->filter()->take(3))
                        <div class="flex gap-1">
                            @foreach ($products as $product)
                                <x-ecommerce::admin.thumbnail :item="$product" class="h-9 w-auto" :title="$product->productName()" :alt="$product->productName()" />
                            @endforeach
                            @if ($order->items->count() > $products->count())
                                <span class="self-center text-xs">+{{ $order->items->count() - $products->count() }}</span>
                            @endif
                        </div>
                    </flux:table.cell>
                    <flux:table.cell class="max-md:hidden"><x-ecommerce::admin.order-status :status="$order->status" inset="top bottom" /></flux:table.cell>
                    <flux:table.cell class="tabular-nums max-md:hidden">{{ $order->date()->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell variant="strong" align="end" class="tabular-nums max-md:hidden">{{ format_price($order->total) }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7" class="py-8"><flux:text align="center">{{ __('There are no orders.') }}</flux:text></flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
