<?php

namespace Pilot\Events;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Pilot\Core\Extensions\ExtensionRegistry;
use Pilot\Events\Console\SyncEvents;
use Pilot\Events\Livewire\Calendar;

class EventsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'pilot-events');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'pilot-events');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        Livewire::component('pilot-events.calendar', Calendar::class);

        $this->app->make(ExtensionRegistry::class)
            ->navigationItem('workspace', 'admin.events.index', 'Events', 'calendar-days', 'admin.events.*', 'view content', 35)
            ->commandPaletteItem('Go to', 'admin.events.index', 'Events', 'Manage your Windfall events calendar.', 'calendar-days', 'view content')
            ->pageTitle('admin.events.*', 'Events');

        if ($this->app->runningInConsole()) {
            $this->commands([SyncEvents::class]);
        }
    }
}
