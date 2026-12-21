<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron di hosting: * * * * * cd /path/ordino && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('ordino:auto-cancel')->everyMinute()->withoutOverlapping();
