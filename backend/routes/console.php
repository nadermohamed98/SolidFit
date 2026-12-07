<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('solidfit:expire-subscriptions')->dailyAt('00:10');
