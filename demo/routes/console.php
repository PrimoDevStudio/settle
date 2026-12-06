<?php

use Illuminate\Support\Facades\Schedule;

// The public demo starts fresh every night.
Schedule::command('demo:reset')->dailyAt('03:00');
