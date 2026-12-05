<?php

namespace Settle\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Customer extends Model
{
    protected $table = 'settle_customers';

    protected $guarded = [];

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function hasCard(): bool
    {
        return $this->authorization_code !== null;
    }
}
