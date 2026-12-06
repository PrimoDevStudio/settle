<?php

namespace Settle\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Settle\Billable;

class User extends Authenticatable
{
    use Billable;

    protected $guarded = [];
}
