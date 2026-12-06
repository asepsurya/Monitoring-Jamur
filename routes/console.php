<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('devices:check-offline')->everyMinute();
