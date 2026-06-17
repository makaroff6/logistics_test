<?php

use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\CheckNotificationStatuses;

Schedule::command(CheckNotificationStatuses::class)->everyMinute()->withoutOverlapping(5);
