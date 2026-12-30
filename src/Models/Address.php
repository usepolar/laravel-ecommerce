<?php

namespace Polar\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'name',
        'address_line_1',
        'address_line_2',
        'city',
        'zip',
        'state',
        'country',
        'phone',
    ];

    public $timestamps = false;
}
