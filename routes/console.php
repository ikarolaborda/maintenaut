<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('work-orders:check-sla')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();
