<?php

namespace Polar\Ecommerce\Filters;

use Illuminate\Database\Eloquent\Builder;

/** The amounts come from the URL: if they are not right, there is no filter. */
class TotalFilter
{
    /** What is kept in the URL, not in cents. Empty if there is no filter. */
    public readonly array $values;

    /** The operator is 'equal', 'between', 'min' or 'max'. */
    public function __construct(array $values)
    {
        $from = $this->amount($values['from'] ?? null);
        $to = $this->amount($values['to'] ?? null);

        $this->values = match ($values['op'] ?? null) {
            'equal' => $from !== null ? ['op' => 'equal', 'from' => $from] : [],
            'between' => $from !== null && $to !== null ? ['op' => 'between', 'from' => min($from, $to), 'to' => max($from, $to)] : [],
            'min' => $from !== null ? ['op' => 'min', 'from' => $from] : [],
            'max' => $to !== null ? ['op' => 'max', 'to' => $to] : [],
            default => [],
        };
    }

    public function apply(Builder $query): void
    {
        $query
            ->when(($this->values['op'] ?? null) === 'equal', fn (Builder $query) => $query->where('total', $this->cents($this->values['from'])))
            ->when(isset($this->values['from']), fn (Builder $query) => $query->where('total', '>=', $this->cents($this->values['from'])))
            ->when(isset($this->values['to']), fn (Builder $query) => $query->where('total', '<=', $this->cents($this->values['to'])));
    }

    public function label(): ?string
    {
        $from = format_price($this->cents($this->values['from'] ?? 0));
        $to = format_price($this->cents($this->values['to'] ?? 0));

        return match ($this->values['op'] ?? null) {
            'equal' => $from,
            'between' => __('between :from and :to', ['from' => $from, 'to' => $to]),
            'min' => __('at least :amount', ['amount' => $from]),
            'max' => __('at most :amount', ['amount' => $to]),
            default => null,
        };
    }

    private function amount(mixed $value): ?float
    {
        $value = is_string($value) ? str_replace(',', '.', trim($value)) : $value;

        return is_numeric($value) && $value >= 0 && $value < 10_000_000 ? (float) $value : null;
    }

    private function cents(float $amount): int
    {
        return (int) round($amount * cents_per_unit());
    }
}
