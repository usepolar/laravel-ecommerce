<?php

namespace Polar\Ecommerce\Enums;

enum OrderStatus: string
{
    case Cart = 'cart';
    case Draft = 'draft';
    case Failed = 'failed';
    case Succeeded = 'succeeded';
    case Shipped = 'shipped';
    case Refunded = 'refunded';

    /** @return list<self> */
    public static function paid(): array
    {
        return [self::Succeeded, self::Shipped, self::Refunded];
    }

    /**
     * Checkout started, but not paid.
     *
     * @return list<self>
     */
    public static function unpaid(): array
    {
        return [self::Draft, self::Failed];
    }

    public function label(): string
    {
        return match ($this) {
            self::Cart => __('Cart'),
            self::Draft => __('Not completed'),
            self::Failed => __('Failed'),
            self::Succeeded => __('Preparing'),
            self::Shipped => __('Shipped'),
            self::Refunded => __('Refunded'),
        };
    }
}
