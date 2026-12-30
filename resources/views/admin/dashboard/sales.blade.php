<?php

use Carbon\CarbonInterface;
use Livewire\Component;
use Polar\Ecommerce\Enums\OrderStatus;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Order;

/** The orders to ship and the sales, compared with the period before. */
new class extends Component
{
    use ManagesShop;

    /** The change is in percent, or null if nothing was sold before. */
    private function salesSince(CarbonInterface $since, CarbonInterface $previousSince, CarbonInterface $previousUntil): array
    {
        $sales = Order::successful()->where('paid_at', '>=', $since);
        $total = (int) $sales->sum('total');
        $orders = $sales->count();
        $previous = (int) Order::successful()
            ->where('paid_at', '>=', $previousSince)
            ->where('paid_at', '<', $previousUntil)
            ->sum('total');

        return [
            'total' => $total,
            'orders' => $orders,
            'average' => $orders ? (int) round($total / $orders) : 0,
            'change' => $previous ? (int) round(($total / $previous - 1) * 100) : null,
        ];
    }

    public function with(): array
    {
        $toShip = Order::where('status', OrderStatus::Succeeded);

        return [
            'toShip' => $toShip->count(),
            'oldest' => $toShip->oldest('paid_at')->first(),
            'month' => $this->salesSince(now()->subDays(30), now()->subDays(60), now()->subDays(30)),
            'year' => $this->salesSince(now()->startOfYear(), now()->subYear()->startOfYear(), now()->subYear()),
        ];
    }
};
?>

<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <x-ecommerce::admin.stat :label="__('Preparing')" icon="truck" :value="$toShip">
        {{ $oldest ? __('The oldest, :time', ['time' => $oldest->date()->diffForHumans()]) : __('All up to date') }}
    </x-ecommerce::admin.stat>
    <x-ecommerce::admin.stat :label="__('Sales, 30 days')" icon="banknotes" :value="format_price($month['total'])" :change="$month['change']">
        {{ __('vs. the previous 30') }} · {{ trans_choice(':count order|:count orders', $month['orders']) }}
    </x-ecommerce::admin.stat>
    <x-ecommerce::admin.stat :label="__('Sales, :year', ['year' => now()->year])" icon="chart-bar" :value="format_price($year['total'])" :change="$year['change']">
        {{ __('vs. :year', ['year' => now()->year - 1]) }} · {{ trans_choice(':count order|:count orders', $year['orders']) }}
    </x-ecommerce::admin.stat>
    <x-ecommerce::admin.stat :label="__('Average order')" icon="shopping-bag" :value="format_price($year['average'])">
        {{ __('In :year', ['year' => now()->year]) }}
    </x-ecommerce::admin.stat>
</div>
