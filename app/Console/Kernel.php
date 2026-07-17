<?php

namespace App\Console;

use App\Models\Setting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        if (Setting::getSettings()?->alerts_enabled === 1) {
            $schedule->command('snipeit:inventory-alerts')->daily();
            $schedule->command('snipeit:expiring-alerts')->daily();
            $schedule->command('snipeit:expected-checkin')->daily();
            $schedule->command('snipeit:upcoming-audits')->daily();
        }
        $schedule->command('snipeit:backup')->weekly();
        $schedule->command('backup:clean')->daily();
        $schedule->command('auth:clear-resets')->everyFifteenMinutes();
        $schedule->command('saml:clear_expired_nonces')->weekly();

        if (config('custom_ldap_sync.schedule.enabled')) {
            $schedule
                ->command('snipeit:ldap-sync-profiles')
                ->hourlyAt(
                    (int) config(
                        'custom_ldap_sync.schedule.minute',
                    ),
                )
                ->between(
                    (string) config(
                        'custom_ldap_sync.schedule.start',
                    ),
                    (string) config(
                        'custom_ldap_sync.schedule.end',
                    ),
                )
                ->timezone(
                    (string) config(
                        'custom_ldap_sync.schedule.timezone',
                    ),
                )
                ->withoutOverlapping(
                    (int) config(
                        'custom_ldap_sync.schedule.overlap_minutes',
                    ),
                )
                ->runInBackground()
                ->appendOutputTo(
                    (string) config(
                        'custom_ldap_sync.schedule.log_path',
                    ),
                );
        }
    }

    /**
     * This method is required by Laravel to handle any console routes
     * that are defined in routes/console.php.
     */
    protected function commands()
    {
        require base_path('routes/console.php');
        $this->load(__DIR__.'/Commands');
    }
}
