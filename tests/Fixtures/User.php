<?php

namespace Settle\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Settle\Billable;

class User extends Model
{
    use Billable;

    protected $guarded = [];
}
