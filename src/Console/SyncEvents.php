<?php

namespace Pilot\Events\Console;

use Illuminate\Console\Command;
use Pilot\Core\Models\Space;
use Pilot\Events\Models\Feed;
use Pilot\Events\Services\WindfallFeed;

class SyncEvents extends Command
{
    protected $signature = 'pilot:events-sync {--space= : Space ID} {--month= : YYYY-MM; defaults to this month}';

    protected $description = 'Import a month of published Windfall events into Pilot without overwriting local edits';

    public function handle(WindfallFeed $service): int
    {
        $space = $this->option('space') ? Space::findOrFail($this->option('space')) : Space::firstOrFail();
        $month = $this->option('month') ?: now()->format('Y-m');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Use YYYY-MM for the month.');

            return self::FAILURE;
        }
        $feed = Feed::firstOrCreate(['space_id' => $space->id]);
        $count = $service->sync($feed, $month);
        $this->info("Imported {$count} events for {$space->name}. Local edits and visibility were preserved.");

        return self::SUCCESS;
    }
}
