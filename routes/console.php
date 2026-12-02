<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('youtube:sync-worship-services')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('links:purge-expired')
    ->dailyAt('03:00')
    ->withoutOverlapping();
