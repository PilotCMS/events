<div @class(['ev-app', 'ev-month-mode' => $viewMode === 'month'])>
    @include('pilot-events::styles')
    <header class="ev-heading">
        <div><h1>Events <span class="ev-label">Windfall</span></h1></div>
        <div class="ev-actions">
            @if($spaceId)<a class="cms-btn cms-btn-secondary" href="{{ route('admin.events.preview', $spaceId) }}" target="_blank"><x-pilot-events::icon name="external-link" size="sm" />Site preview</a>@endif
            @can('edit content')<button class="cms-btn cms-btn-primary" wire:click="openCreate" @disabled(! $spaceId)><x-pilot-events::icon name="plus" size="sm" />Add event</button>@endcan
        </div>
    </header>

    <main class="ev-scroll">
        <div class="ev-content">
            <section class="ev-source">
                <div class="ev-source-logo"><x-pilot-events::icon name="calendar-range" size="lg" /></div>
                <div class="ev-source-copy"><strong>Windfall Events <span class="ev-connected"><span></span>{{ $feed?->last_synced_at ? 'Connected' : 'Ready to connect' }}</span></strong><p>{{ $feed?->calendar_id ? ($feed->calendars[$feed->calendar_id] ?? 'Selected calendar') : 'All calendars' }} <span>·</span> {{ $feed?->last_synced_at ? 'Last synced '.$feed->last_synced_at->diffForHumans() : 'Import events from windfall.events' }}</p></div>
                <div class="ev-actions">
                    <button class="ev-text-button" wire:click="openConnection">Manage feed<x-pilot-events::icon name="chevron-right" size="xs" /></button>
                    @can('publish content')<button class="cms-btn cms-btn-secondary" wire:click="sync" wire:loading.attr="disabled" wire:target="sync" @disabled(! $spaceId)><x-pilot-events::icon name="refresh-cw" size="sm" /><span wire:loading.remove wire:target="sync">Sync events</span><span wire:loading wire:target="sync">Syncing…</span></button>@endcan
                </div>
            </section>

            @if($notice)<div class="ev-notice" role="status"><x-pilot-events::icon name="circle-check" size="sm" /><span>{{ $notice }}</span><button aria-label="Dismiss notification" wire:click="$set('notice', '')"><x-pilot-events::icon name="x" size="sm" /></button></div>@endif
            @if($syncError)<div class="ev-notice ev-error" role="alert"><x-pilot-events::icon name="triangle-alert" size="sm" />{{ $syncError }}</div>@endif

            <section class="ev-metrics" aria-label="Monthly event summary">
                <button wire:click="$set('status', 'all')"><span>This month<x-pilot-events::icon name="calendar-days" size="sm" /></span><strong>{{ $stats['all'] }}</strong><small>Events in your calendar</small></button>
                <button wire:click="$set('status', 'published')"><span>Published<x-pilot-events::icon name="globe" size="sm" /></span><strong>{{ $stats['published'] }}<i class="ev-metric-dot"></i></strong><small>Visible in the site preview</small></button>
                <button wire:click="$set('status', 'featured')"><span>Featured<x-pilot-events::icon name="star" size="sm" /></span><strong>{{ $stats['featured'] }}</strong><small>Selected for the spotlight</small></button>
                <button wire:click="$set('status', 'draft')"><span>Drafts<x-pilot-events::icon name="file-pen-line" size="sm" /></span><strong>{{ $stats['draft'] }}</strong><small>Ready when you are</small></button>
            </section>

            <section class="ev-panel" aria-label="Event calendar">
                <div class="ev-toolbar">
                    <div class="ev-month"><h2>{{ $monthDate->format('F Y') }}</h2><button aria-label="Previous month" wire:click="changeMonth(-1)"><x-pilot-events::icon name="chevron-left" size="sm" /></button><button aria-label="Next month" wire:click="changeMonth(1)"><x-pilot-events::icon name="chevron-right" size="sm" /></button><button class="ev-today" wire:click="changeMonth(0)">Today</button></div>
                    <div class="ev-actions">
                        @if($spaces->count() > 1)<select class="ev-select" wire:model.live="spaceId" aria-label="Workspace">@foreach($spaces as $space)<option value="{{ $space->id }}">{{ $space->name }}</option>@endforeach</select>@endif
                        <div class="ev-segment" aria-label="Calendar view"><button @class(['active' => $viewMode === 'list']) wire:click="$set('viewMode', 'list')" aria-pressed="{{ $viewMode === 'list' ? 'true' : 'false' }}"><x-pilot-events::icon name="list" size="sm" />List</button><button @class(['active' => $viewMode === 'month']) wire:click="$set('viewMode', 'month')" aria-pressed="{{ $viewMode === 'month' ? 'true' : 'false' }}"><x-pilot-events::icon name="calendar" size="sm" />Month</button></div>
                    </div>
                </div>
                <div class="ev-filters">
                    <nav class="ev-tabs" aria-label="Event status">
                        @foreach(['all' => 'All events', 'published' => 'Published', 'draft' => 'Drafts', 'hidden' => 'Hidden'] as $key => $label)
                            <button @class(['active' => $status === $key]) wire:click="$set('status', '{{ $key }}')" aria-pressed="{{ $status === $key ? 'true' : 'false' }}">{{ $label }}<span>{{ $stats[$key] }}</span></button>
                        @endforeach
                    </nav>
                    <div class="mb-3"><x-jaunt.data.sort-controls :options="$this->sortOptions()" label="events" /></div>
                    <div class="ev-search-row"><label class="ev-search"><x-pilot-events::icon name="search" size="sm" /><input wire:model.live.debounce.300ms="search" placeholder="Search events or places…" aria-label="Search events" /></label><select class="ev-select" wire:model.live="category" aria-label="Category"><option value="">All categories</option>@foreach($categories as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach</select></div>
                </div>
                @if($day || $status === 'featured')<div class="ev-filter-note">{{ $day ? 'Events on '.\Carbon\CarbonImmutable::parse($day)->format('F j') : 'Showing featured events' }}<button wire:click="clearFilters">Clear filter <x-pilot-events::icon name="x" size="xs" /></button></div>@endif

                @if($viewMode === 'month')
                    <div class="ev-calendar-scroll"><div class="ev-calendar">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)<div class="ev-weekday">{{ $weekday }}</div>@endforeach
                        @for($i = 0; $i < $gridDays; $i++)
                            @php $date = $gridStart->addDays($i); $items = $calendarEvents->get($date->toDateString(), collect()); @endphp
                            <div @class(['ev-day', 'ev-outside' => $date->month !== $monthDate->month])>
                                <button @class(['ev-day-number', 'ev-is-today' => $date->isToday()]) wire:click="selectDay('{{ $date->toDateString() }}')" aria-label="Events on {{ $date->format('F j') }}">{{ $date->day }}</button>
                                @foreach($items->take(3) as $event)<button class="ev-day-event ev-day-{{ $event->status }}" wire:click="edit({{ $event->id }})" title="{{ $event->title }}"><span>{{ $event->all_day ? 'All day' : $event->starts_at->format('g:ia') }}</span>{{ $event->title }}</button>@endforeach
                                @if($items->count() > 3)<button class="ev-more" wire:click="selectDay('{{ $date->toDateString() }}')">+{{ $items->count() - 3 }} more</button>@endif
                            </div>
                        @endfor
                    </div></div>
                    <div class="ev-table-footer"><span>Click an event to view details, or a day to see its full list.</span><span>Times as listed by Windfall</span></div>
                @else
                    <div class="ev-table-wrap"><table class="ev-table">
                        <thead><tr><th>Event</th><th>Date & time</th><th>Location</th><th>Status</th><th><span class="ev-sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            @forelse($events as $event)
                                <tr wire:key="event-{{ $event->id }}">
                                    <td><div class="ev-event-cell"><div class="ev-date-tile"><span>{{ $event->starts_at->format('M') }}</span><strong>{{ $event->starts_at->format('d') }}</strong></div><button class="ev-event-title" wire:click="edit({{ $event->id }})"><strong>{{ $event->title }}</strong><span>{{ $event->category }}<i>·</i>{{ $event->windfall_id ? 'Windfall' : 'Created in Pilot' }}@if($event->locally_edited && $event->windfall_id)<i>·</i>Edited locally @endif</span></button></div></td>
                                    <td><span class="ev-cell-main">{{ $event->starts_at->format('D, M j') }}</span><span class="ev-cell-sub">{{ $event->all_day ? 'All day' : $event->starts_at->format('g:i A') }}@if(!$event->all_day && $event->ends_at) – {{ $event->ends_at->format('g:i A') }}@endif</span></td>
                                    <td><span class="ev-cell-main">{{ $event->city ?: 'Location TBD' }}</span><span class="ev-cell-sub ev-location">{{ $event->location }}</span></td>
                                    <td><span class="ev-status ev-status-{{ $event->status }}"><span></span>{{ ucfirst($event->status) }}</span></td>
                                    <td><div class="ev-row-actions">@can('publish content')<button @class(['ev-star', 'is-featured' => $event->featured]) wire:click="toggleFeatured({{ $event->id }})" aria-label="{{ $event->featured ? 'Unfeature' : 'Feature' }} {{ $event->title }}" title="{{ $event->featured ? 'Remove from featured' : 'Feature event' }}" aria-pressed="{{ $event->featured ? 'true' : 'false' }}"><x-pilot-events::icon name="star" size="sm" /></button>@endcan<button class="ev-row-edit" wire:click="edit({{ $event->id }})" aria-label="Edit {{ $event->title }}"><x-pilot-events::icon name="chevron-right" size="sm" /></button></div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="ev-empty"><x-pilot-events::icon name="calendar-search" size="lg" /><h3>{{ $stats['all'] ? 'No matching events' : 'Make room for something good' }}</h3><p>{{ $stats['all'] ? 'Try another search or clear your filters.' : 'Sync Windfall events for this month, or add an event of your own.' }}</p>@if($stats['all'])<button class="cms-btn cms-btn-secondary" wire:click="clearFilters">Clear filters</button>@elseif(!$spaceId)<p>Create a Pilot space first to get started.</p>@else @can('publish content')<button class="cms-btn cms-btn-secondary" wire:click="sync" wire:loading.attr="disabled">Sync this month</button>@endcan @endif</div></td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    <div class="ev-table-footer"><span>{{ $events->total() ? $events->firstItem().'–'.$events->lastItem().' of '.$events->total().' events' : '0 events' }}</span><div class="ev-actions"><button class="cms-btn cms-btn-secondary" wire:click="previousPage" @disabled($events->onFirstPage())>Previous</button><button class="cms-btn cms-btn-secondary" wire:click="nextPage" @disabled(!$events->hasMorePages())>Next</button></div></div>
                @endif
            </section>
            <footer class="ev-footnote"><span>Powered by Windfall Events</span></footer>
        </div>
    </main>

    <flux:modal wire:model="showEditor" variant="flyout" class="ev-editor">
        <form wire:submit="save" class="ev-editor-form">
            <div><div class="ev-eyebrow">{{ $selectedEvent?->windfall_id ? 'WINDFALL EVENT' : 'PILOT EVENT' }}</div><h2>{{ $editingId ? 'Event details' : 'Create an event' }}</h2><p class="ev-muted">{{ $selectedEvent?->windfall_id ? 'Make it yours. Changes apply to your Pilot calendar.' : 'Bring your next experience to the calendar.' }}</p></div>
            @if($selectedEvent?->image_url)<img class="ev-editor-image" src="{{ $selectedEvent->image_url }}" alt="" onerror="this.hidden=true" />@endif
            <flux:input wire:model="form.title" label="Event title" placeholder="Give your event a name" />
            <flux:textarea wire:model="form.description" label="Description" rows="4" placeholder="What can visitors look forward to?" />
            <div class="ev-form-grid"><flux:input type="datetime-local" wire:model="form.starts_at" label="Starts" /><flux:input type="datetime-local" wire:model="form.ends_at" label="Ends (optional)" /></div>
            <flux:checkbox wire:model="form.all_day" label="All-day event" />
            <div class="ev-form-grid"><flux:input wire:model="form.location" label="Venue" placeholder="Venue or address" /><flux:input wire:model="form.city" label="City" placeholder="City or community" /></div>
            <flux:input wire:model="form.category" label="Category" placeholder="Music, Arts/Culture, Outdoors…" />
            <flux:input wire:model="form.website_url" label="Event website" placeholder="https://" type="url" />
            <flux:input wire:model="form.image_url" label="Image URL" placeholder="https://" type="url" />
            <div class="ev-publishing"><h3>On your website</h3><flux:select wire:model="form.status" label="Visibility"><option value="published">Published — visible in site preview</option><option value="draft">Draft — keep working on it</option><option value="hidden">Hidden — keep off the website</option></flux:select><flux:checkbox wire:model="form.featured" label="Feature this event" description="Give it a place at the top of your event listings." /></div>
            <div class="ev-editor-note"><x-pilot-events::icon name="info" size="sm" /><span>{{ $selectedEvent?->windfall_id ? 'Windfall refreshes will preserve your local edits and visibility choices.' : 'This event is managed in Pilot and will not be sent to Windfall.' }}</span></div>
            <div class="ev-editor-footer"><button type="button" class="cms-btn cms-btn-secondary" wire:click="$set('showEditor', false)">Close</button>@can('edit content')<button type="submit" class="cms-btn cms-btn-primary" wire:loading.attr="disabled" wire:target="save"><x-pilot-events::icon name="check" size="sm" />Save event</button>@endcan</div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showConnection" class="ev-connection-modal">
        <form wire:submit="saveConnection" class="ev-editor-form"><div class="ev-source-logo"><x-pilot-events::icon name="calendar-range" size="lg" /></div><div><h2>Your Windfall connection</h2><p class="ev-muted">Choose the calendar to pull into {{ $spaces->firstWhere('id', $spaceId)?->name ?? 'your workspace' }}.</p></div><div class="ev-connection-address"><span>Event source</span><strong>windfall.events</strong><small>Published events · Read-only connection</small></div><flux:select wire:model="calendarId" label="Import from"><option value="0">All Windfall calendars</option>@foreach($feed?->calendars ?? [] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</flux:select><p class="ev-muted">Sync imports upcoming events for the month you are viewing. Existing events and local edits are kept when you change calendars or refresh.</p><div class="ev-editor-footer"><button type="button" class="cms-btn cms-btn-secondary" wire:click="$set('showConnection', false)">Close</button>@can('publish content')<button class="cms-btn cms-btn-primary" type="submit">Save connection</button>@endcan</div></form>
    </flux:modal>
</div>
