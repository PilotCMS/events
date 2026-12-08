<?php

namespace Pilot\Events\Livewire;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Pilot\Core\Livewire\Concerns\WithSorting;
use Pilot\Core\Models\Space;
use Pilot\Events\Models\Event;
use Pilot\Events\Models\Feed;
use Pilot\Events\Services\WindfallFeed;
use Throwable;

class Calendar extends Component
{
    use WithPagination, WithSorting;

    #[Url(as: 'dir', except: 'asc')]
    public string $sortDir = 'asc';

    #[Url(as: 'sort', except: 'starts_at')]
    public string $sortBy = 'starts_at';

    public function sortOptions(): array
    {
        return ['starts_at' => 'Start date', 'title' => 'Title', 'city' => 'City', 'category' => 'Category', 'status' => 'Status'];
    }

    public ?int $spaceId = null;

    public string $month = '';

    public string $search = '';

    public string $status = 'all';

    public string $category = '';

    public string $viewMode = 'list';

    public string $day = '';

    public bool $showEditor = false;

    public bool $showConnection = false;

    public int $calendarId = 0;

    public string $notice = '';

    public string $syncError = '';

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->authorizeView();
        $this->spaceId = Space::orderBy('id')->value('id');
        $this->month = now()->format('Y-m');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'category', 'month', 'spaceId'])) {
            $this->resetPage();
            $this->day = '';
        }
        if ($property === 'spaceId') {
            $this->showEditor = false;
            $this->showConnection = false;
            $this->editingId = null;
            $this->notice = '';
            $this->syncError = '';
        }
    }

    public function changeMonth(int $offset): void
    {
        abort_unless(in_array($offset, [-1, 0, 1]), 422);
        $this->month = $offset === 0 ? now()->format('Y-m') : $this->monthDate()->addMonths($offset)->format('Y-m');
        $this->day = '';
        $this->resetPage();
    }

    public function selectDay(string $date): void
    {
        validator(['day' => $date], ['day' => ['date_format:Y-m-d']])->validate();
        $this->day = $date;
        $this->month = substr($date, 0, 7);
        $this->viewMode = 'list';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'day');
        $this->status = 'all';
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeEdit();
        Space::findOrFail($this->spaceId);
        $this->editingId = null;
        $this->resetValidation();
        $this->form = [
            'title' => '', 'description' => '', 'location' => '', 'city' => '',
            'starts_at' => ($this->day ?: ($this->month === now()->format('Y-m') ? today()->toDateString() : $this->month.'-01')).'T18:00',
            'ends_at' => '', 'all_day' => false, 'category' => 'General',
            'image_url' => '', 'website_url' => '', 'status' => 'draft', 'featured' => false,
        ];
        $this->showEditor = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeView();
        $event = $this->event($id);
        $this->editingId = $event->id;
        $this->resetValidation();
        $this->form = $event->only(['title', 'description', 'location', 'city', 'all_day', 'category', 'image_url', 'website_url', 'status', 'featured']);
        $this->form['starts_at'] = $event->starts_at->format('Y-m-d\TH:i');
        $this->form['ends_at'] = $event->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->showEditor = true;
    }

    public function save(): void
    {
        $this->authorizeEdit();
        Space::findOrFail($this->spaceId);
        $data = $this->validate([
            'form.title' => 'required|string|max:255',
            'form.description' => 'nullable|string|max:20000',
            'form.location' => 'nullable|string|max:255',
            'form.city' => 'nullable|string|max:255',
            'form.starts_at' => 'required|date_format:Y-m-d\TH:i',
            'form.ends_at' => 'nullable|date_format:Y-m-d\TH:i|after_or_equal:form.starts_at',
            'form.all_day' => 'required|boolean',
            'form.category' => 'required|string|max:255',
            'form.image_url' => 'nullable|url:http,https|max:2048',
            'form.website_url' => 'nullable|url:http,https|max:2048',
            'form.status' => ['required', Rule::in(['published', 'draft', 'hidden'])],
            'form.featured' => 'required|boolean',
        ])['form'];

        $event = $this->editingId ? $this->event($this->editingId) : new Event(['space_id' => $this->spaceId]);
        if ($data['status'] === 'published' || ($event->exists && $event->status === 'published') || $data['featured']) {
            $this->authorizePublish();
        }
        $data['ends_at'] = $data['ends_at'] ?: null;
        $event->fill($data);
        $event->locally_edited = true;
        $event->save();
        $this->showEditor = false;
        $this->notice = 'Event saved. Your site preview is up to date.';
    }

    public function toggleFeatured(int $id): void
    {
        $this->authorizePublish();
        $event = $this->event($id);
        $event->update(['featured' => ! $event->featured]);
        $this->notice = $event->featured ? 'Event added to featured events.' : 'Event removed from featured events.';
    }

    public function setStatus(int $id, string $status): void
    {
        $this->authorizePublish();
        abort_unless(in_array($status, ['published', 'draft', 'hidden']), 422);
        $this->event($id)->update(['status' => $status]);
        $this->notice = $status === 'published' ? 'Event published to the site preview.' : 'Event hidden from the site preview.';
    }

    public function openConnection(): void
    {
        $this->authorizeView();
        $this->calendarId = Feed::where('space_id', $this->spaceId)->value('calendar_id') ?? 0;
        $this->showConnection = true;
    }

    public function saveConnection(): void
    {
        $this->authorizePublish();
        $feed = $this->feed();
        $this->validate(['calendarId' => ['required', 'integer', Rule::in(array_merge([0], array_keys($feed->calendars ?? [])))]]);
        $feed->update(['calendar_id' => $this->calendarId]);
        $this->showConnection = false;
        $this->notice = 'Feed preference saved. Sync events to import this calendar. Previously imported events are kept.';
    }

    public function sync(WindfallFeed $service): void
    {
        $this->authorizePublish();
        $this->monthDate();
        $this->syncError = '';
        try {
            $count = $service->sync($this->feed(), $this->month);
            $this->notice = "Synced {$count} events from Windfall. Your local changes are preserved.";
        } catch (Throwable $exception) {
            report($exception);
            $this->syncError = 'Windfall is unavailable right now. Your saved events are still here; please try syncing again.';
        }
    }

    public function render()
    {
        $this->authorizeView();
        $month = $this->monthDate();
        $base = Event::where('space_id', $this->spaceId)->whereBetween('starts_at', [$month, $month->endOfMonth()]);
        $stats = [
            'all' => (clone $base)->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'hidden' => (clone $base)->where('status', 'hidden')->count(),
            'featured' => (clone $base)->where('featured', true)->count(),
        ];
        $categories = (clone $base)->distinct()->orderBy('category')->pluck('category');
        $query = (clone $base)
            ->when($this->status === 'featured', fn ($q) => $q->where('featured', true))
            ->when(in_array($this->status, ['published', 'draft', 'hidden']), fn ($q) => $q->where('status', $this->status))
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('city', 'like', '%'.$this->search.'%')->orWhere('location', 'like', '%'.$this->search.'%')));
        $query = $this->applySorting($query);

        $calendarEvents = $this->viewMode === 'month' ? (clone $query)->get()->groupBy(fn ($event) => $event->starts_at->toDateString()) : collect();
        $events = $query->when($this->day !== '', fn ($q) => $q->whereDate('starts_at', $this->day))->paginate(12);

        return view('pilot-events::calendar', [
            'spaces' => Space::orderBy('name')->get(),
            'feed' => Feed::where('space_id', $this->spaceId)->first(),
            'monthDate' => $month,
            'gridStart' => $month->startOfWeek(0),
            'gridDays' => $month->startOfWeek(0)->diffInDays($month->endOfMonth()->endOfWeek(6)->startOfDay()) + 1,
            'stats' => $stats, 'categories' => $categories, 'events' => $events, 'calendarEvents' => $calendarEvents,
            'selectedEvent' => $this->editingId ? Event::where('space_id', $this->spaceId)->find($this->editingId) : null,
        ])->layout('pilot-events::layout');
    }

    private function monthDate(): CarbonImmutable
    {
        validator(['month' => $this->month], ['month' => ['required', 'date_format:Y-m']])->validate();

        return CarbonImmutable::createFromFormat('!Y-m', $this->month);
    }

    private function feed(): Feed
    {
        Space::findOrFail($this->spaceId);

        return Feed::firstOrCreate(['space_id' => $this->spaceId]);
    }

    private function event(int $id): Event
    {
        return Event::where('space_id', $this->spaceId)->findOrFail($id);
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()?->can('view content'), 403);
    }

    private function authorizeEdit(): void
    {
        abort_unless(auth()->user()?->can('edit content'), 403);
    }

    private function authorizePublish(): void
    {
        abort_unless(auth()->user()?->can('publish content'), 403);
    }
}
