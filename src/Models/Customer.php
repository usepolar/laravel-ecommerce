<?php

namespace Polar\Ecommerce\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Notifications\Notifiable;

class Customer extends Model implements HasLocalePreference
{
    use Notifiable;

    protected $fillable = [
        'email',
        'name',
        'locale',
    ];

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /** @return MorphOne<Order, $this> */
    public function order(): MorphOne
    {
        return $this->morphOne(Order::class, 'customer');
    }
}
