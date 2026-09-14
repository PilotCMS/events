<?php

namespace Pilot\Events\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pilot\Events\Models\Event;
use Pilot\Events\Models\Feed;
use RuntimeException;

class WindfallFeed
{
    public const URL = 'https://windfall.events/api/events/filtered';

    public function sync(Feed $feed, string $month): int
    {
        $date = CarbonImmutable::createFromFormat('!Y-m', $month);
        $payload = Http::acceptJson()->connectTimeout(5)->timeout(20)
            ->get(self::URL, ['calendar' => $feed->calendar_id, 'month' => $date->month, 'year' => $date->year])
            ->throw()->json();

        if (! is_array($payload) || ! isset($payload['events']) || ! is_array($payload['events'])) {
            throw new RuntimeException('Windfall did not return a valid event feed.');
        }

        return $this->import($feed, $payload['events']);
    }

    public function import(Feed $feed, array $items): int
    {
        return DB::transaction(function () use ($feed, $items): int {
            $calendars = $feed->calendars ?? [];
            $count = 0;
            foreach ($items as $item) {
                if (! is_array($item) || ! is_numeric($item['id'] ?? null) || empty($item['name']) || empty($item['start_time_unix'] ?? $item['start_date_unix'] ?? null)) {
                    continue;
                }

                $event = Event::firstOrNew(['space_id' => $feed->space_id, 'windfall_id' => $item['id']]);
                $names = [];
                foreach ($item['calendars'] ?? [] as $calendar) {
                    $calendars[$calendar['id']] = $calendar['name'];
                    $names[] = $calendar['name'];
                }

                if (! $event->locally_edited) {
                    // Windfall stores venue wall-clock times as UTC timestamps. Keep its displayed times.
                    $start = CarbonImmutable::createFromTimestampUTC(($item['start_time_unix'] ?? null) ?: $item['start_date_unix']);
                    // Some feed timestamps are midnight even when the event lists an evening start.
                    // Prefer Windfall's explicit date and display time in that case.
                    if (checkdate((int) ($item['month'] ?? 0), (int) ($item['day'] ?? 0), (int) ($item['year'] ?? 0))) {
                        $start = $start->setDate($item['year'], $item['month'], $item['day']);
                    }
                    if (! empty($item['start_time']) && preg_match('/^\d{1,2}:\d{2}\s*[AP]M$/i', trim($item['start_time']))) {
                        $time = CarbonImmutable::parse($item['start_time'], 'UTC');
                        $start = $start->setTime($time->hour, $time->minute);
                    }
                    $end = ! empty($item['end_time']) && ! empty($item['end_time_unix']) ? CarbonImmutable::createFromTimestampUTC($item['end_time_unix']) : null;
                    if ($end && preg_match('/^\d{1,2}:\d{2}\s*[AP]M$/i', trim($item['end_time']))) {
                        $time = CarbonImmutable::parse($item['end_time'], 'UTC');
                        $end = $end->setTime($time->hour, $time->minute);
                    }
                    $categories = collect($item['categories'] ?? [])->pluck('name');
                    $event->fill([
                        'title' => Str::limit(html_entity_decode($item['name'], ENT_QUOTES | ENT_HTML5), 255, ''),
                        'description' => html_entity_decode(strip_tags($item['description'] ?? ''), ENT_QUOTES | ENT_HTML5),
                        'location' => Str::limit($item['location'] ?? '', 255, ''),
                        'city' => Str::limit(trim($item['location_city'] ?? ''), 255, ''),
                        'starts_at' => $start,
                        'ends_at' => $end?->greaterThanOrEqualTo($start) ? $end : null,
                        'all_day' => (bool) ($item['all_day'] ?? false),
                        'category' => Str::limit($categories->first(fn ($name) => $name !== 'General') ?? 'General', 255, ''),
                        'calendars' => $names,
                        'image_url' => $this->safeUrl($item['image'] ?? null),
                        'website_url' => $this->safeUrl($item['url'] ?? null),
                    ]);
                }

                // Visibility and featured placement always belong to Pilot, including after a refresh.
                $event->source_payload = $item;
                $event->save();
                $count++;
            }

            asort($calendars);
            $feed->update(['calendars' => $calendars, 'last_synced_at' => now(), 'last_sync_count' => $count]);

            return $count;
        });
    }

    private function safeUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $url = trim($url);
        if (str_starts_with($url, '/')) {
            $url = 'https://windfall.events/'.$url;
        } elseif (! preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
            $url = 'https://'.$url;
        }

        return in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
