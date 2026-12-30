<?php

namespace Polar\Ecommerce\Filters;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The dates come from the URL: if they are not right, there is no filter. */
class DateFilter
{
    public const UNITS = ['days', 'months', 'years'];

    /** What is kept in the URL. Empty if there is no filter. */
    public readonly array $values;

    private ?CarbonInterface $from = null;

    private ?CarbonInterface $to = null;

    /** The operator is 'last', 'equal', 'between', 'after' or 'before'. */
    public function __construct(array $values)
    {
        $from = $this->date($values['from'] ?? null);
        $to = $this->date($values['to'] ?? null);
        $amount = $values['amount'] ?? null;
        $amount = is_numeric($amount) && $amount >= 1 && $amount <= 999 ? (int) $amount : null;
        $unit = $values['unit'] ?? null;

        $this->values = match ($values['op'] ?? null) {
            'last' => $amount && in_array($unit, self::UNITS, true) ? ['op' => 'last', 'amount' => $amount, 'unit' => $unit] : [],
            'equal' => $from ? ['op' => 'equal', 'from' => $from->toDateString()] : [],
            'between' => $from && $to ? ['op' => 'between', 'from' => $from->min($to)->toDateString(), 'to' => $from->max($to)->toDateString()] : [],
            'after' => $from ? ['op' => 'after', 'from' => $from->toDateString()] : [],
            'before' => $to ? ['op' => 'before', 'to' => $to->toDateString()] : [],
            default => [],
        };

        $this->from = isset($this->values['amount']) ? today()->sub($unit, $amount) : $this->date($this->values['from'] ?? null);
        $this->to = ($this->values['op'] ?? null) === 'equal' ? $this->from : $this->date($this->values['to'] ?? null);
    }

    public function apply(Builder $query): void
    {
        // As in Order::date().
        $date = DB::raw('coalesce(paid_at, created_at)');

        $query
            ->when($this->from, fn (Builder $query) => $query->where($date, '>=', $this->from))
            ->when($this->to, fn (Builder $query) => $query->where($date, '<', $this->to->copy()->addDay()));
    }

    public function label(): ?string
    {
        $from = $this->from?->format('d/m/Y');
        $to = $this->to?->format('d/m/Y');

        return match ($this->values['op'] ?? null) {
            'last' => match ($this->values['unit']) {
                'days' => trans_choice('last day|last :count days', $this->values['amount']),
                'months' => trans_choice('last month|last :count months', $this->values['amount']),
                'years' => trans_choice('last year|last :count years', $this->values['amount']),
            },
            'equal' => $from,
            'between' => __('between :from and :to', ['from' => $from, 'to' => $to]),
            'after' => __('since :date', ['date' => $from]),
            'before' => __('until :date', ['date' => $to]),
            default => null,
        };
    }

    private function date(mixed $value): ?CarbonInterface
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[1], (int) $parts[2], (int) $value) ? Carbon::parse($value) : null;
    }
}
