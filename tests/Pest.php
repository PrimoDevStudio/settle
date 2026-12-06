<?php

use Settle\Tests\FakeTestCase;
use Settle\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function paystack(array $data): array
{
    return ['status' => true, 'message' => 'ok', 'data' => $data];
}

uses(FakeTestCase::class)->in('Fake');
