<?php

namespace Pilot\Events\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Pilot\Core\Database\Seeders\RoleSeeder;
use Pilot\Core\Models\Space;
use Pilot\Events\Livewire\Calendar;
use Pilot\Events\Models\Event;
use Tests\TestCase;

require_once __DIR__.'/../src/Livewire/Calendar.php';

class SortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_list_sorts_by_date_and_title_in_both_directions(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Editor');
        $this->actingAs($user);
        $space = Space::create(['name' => 'Test', 'slug' => 'test']);
        Event::create(['space_id' => $space->id, 'title' => 'Zulu', 'starts_at' => now()->startOfMonth()->addDays(2), 'status' => 'draft']);
        Event::create(['space_id' => $space->id, 'title' => 'Alpha', 'starts_at' => now()->startOfMonth()->addDay(), 'status' => 'draft']);
        $calendar = new Calendar;
        $calendar->spaceId = $space->id;
        $calendar->month = now()->format('Y-m');
        $this->assertSame('asc', $calendar->sortDir);
        $this->assertSame(['Alpha', 'Zulu'], $calendar->render()->getData()['events']->pluck('title')->all());
        $calendar->sortDir = 'desc';
        $this->assertSame(['Zulu', 'Alpha'], $calendar->render()->getData()['events']->pluck('title')->all());
        $calendar->sortBy = 'title';
        $calendar->sortDir = 'asc';
        $this->assertSame(['Alpha', 'Zulu'], $calendar->render()->getData()['events']->pluck('title')->all());
        $calendar->sortBy = 'invalid';
        $calendar->sortDir = 'invalid';
        $this->assertSame(['Alpha', 'Zulu'], $calendar->render()->getData()['events']->pluck('title')->all());
        Livewire::test(Calendar::class)->call('setPage', 3)->set('sortDir', 'desc')->assertSet('paginators.page', 1)->assertSee('Descending');
    }
}
