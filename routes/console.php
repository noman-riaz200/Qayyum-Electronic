<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Daily backup. Keep the newest 30 files and delete older ones.
|
| Windows with XAMPP:
| 1. Open Task Scheduler and create a basic task named "Al Qayyum Scheduler".
| 2. Set the trigger to Daily, then open the trigger and repeat every 1 minute for a duration of 1 day.
| 3. Action: Start a program.
|    Program: C:\xampp\php\php.exe
|    Arguments: artisan schedule:run
|    Start in: the project folder, for example C:\xampp\htdocs\qayyum
| 4. Leave the computer on, or the task will not run.
| The scheduler then runs backup:run once a day at 23:30 Asia/Karachi.
*/
Schedule::command('backup:run')
    ->dailyAt('23:30')
    ->timezone('Asia/Karachi')
    ->withoutOverlapping(60);
