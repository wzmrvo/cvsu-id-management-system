<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $destructiveCommands = [
                'migrate:fresh',
                'migrate:reset',
                'db:wipe',
                'db:seed',
            ];

            if (in_array($event->command, $destructiveCommands, true) && ! $this->app->environment(['local', 'testing'])) {
                throw new RuntimeException(sprintf(
                    'Command [%s] is blocked outside local and testing environments.',
                    $event->command,
                ));
            }
        });
    }
}
