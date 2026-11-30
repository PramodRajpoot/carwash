<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * test
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Daily check for customers due for 15-day wash reminder
        $schedule->command('carwash:send-wash-reminders')->daily();

        // Check every minute for subscription wash appointments starting in 30 minutes
        $schedule->command('carwash:send-subscription-reminders')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
