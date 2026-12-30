<?php

use Carbon\CarbonInterface;
use Livewire\Component;
use Polar\Ecommerce\Livewire\ManagesShop;
use Polar\Ecommerce\Models\Order;

/** The sales of the last 12 months and of a year before. Needs Flux Pro. */
new class extends Component
{
    use ManagesShop;

    public function with(): array
    {
        return [
            'format' => ['style' => 'currency', 'currency' => config('ecommerce.currency'), 'maximumFractionDigits' => 0],
            'months' => $this->months(),
        ];
    }

    /** The amounts are not in cents. */
    private function months(): array
    {
        $totals = Order::successful()
            ->where('paid_at', '>=', now()->startOfMonth()->subMonths(23))
            ->get(['total', 'paid_at'])
            ->groupBy(fn (Order $order): string => $order->paid_at->format('Y-m'))
            ->map->sum('total');

        $cents = cents_per_unit();

        return collect(range(11, 0))
            ->map(fn (int $ago): CarbonInterface => now()->startOfMonth()->subMonths($ago))
            ->map(fn (CarbonInterface $month): array => [
                'month' => $month->isoFormat('MMM'),
                'current' => ($totals[$month->format('Y-m')] ?? 0) / $cents,
                'previous' => ($totals[$month->copy()->subYear()->format('Y-m')] ?? 0) / $cents,
            ])
            ->all();
    }
};
?>

<flux:card>
    <flux:chart :value="$months">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:heading level="2" size="lg">{{ __('Sales by month') }}</flux:heading>
            <div class="flex gap-4">
                <flux:chart.legend :label="__('Last 12 months')"><flux:chart.legend.indicator class="bg-accent" /></flux:chart.legend>
                <flux:chart.legend :label="__('A year before')"><flux:chart.legend.indicator class="bg-zinc-300 dark:bg-zinc-500" /></flux:chart.legend>
            </div>
        </div>
        <flux:chart.viewport class="mt-6 h-56 sm:h-72">
            <flux:chart.svg>
                <flux:chart.group>
                    <flux:chart.bar field="previous" class="text-zinc-300 dark:text-zinc-500" radius="3 0" />
                    <flux:chart.bar field="current" class="text-accent" radius="3 0" />
                </flux:chart.group>
                <flux:chart.axis axis="x" field="month">
                    <flux:chart.axis.tick />
                    <flux:chart.axis.line />
                </flux:chart.axis>
                <flux:chart.axis axis="y" :format="$format">
                    <flux:chart.axis.grid />
                    <flux:chart.axis.tick />
                </flux:chart.axis>
                <flux:chart.cursor type="area" />
            </flux:chart.svg>
        </flux:chart.viewport>
        <flux:chart.tooltip>
            <flux:chart.tooltip.heading field="month" />
            <flux:chart.tooltip.value field="current" :label="__('Last 12 months')" :format="$format" />
            <flux:chart.tooltip.value field="previous" :label="__('A year before')" :format="$format" />
        </flux:chart.tooltip>
    </flux:chart>
</flux:card>
