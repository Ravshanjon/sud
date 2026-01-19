<?php

namespace App\Console;

use App\Console\Commands\BuildJudgeDossiers;
use App\Console\Commands\CalculateLeaderRating;
use App\Console\Commands\TelegramBotPollCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        TelegramBotPollCommand::class,
        BuildJudgeDossiers::class,
    ];


    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('telegram:poll')->everyMinute();
        $schedule->command('ratings:calculate')->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
