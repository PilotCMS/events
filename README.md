# Pilot Events

## Installation

Install in a Pilot application with Core 0.2.12 or later:

```sh
composer config repositories.pilot-events vcs https://github.com/PilotCMS/events.git
composer require pilotcms/events:^0.1
php artisan migrate
php artisan view:clear
npm run build
```

Add `@source '../../vendor/pilotcms/events/resources/views';` to
`resources/css/app.css` before building so Tailwind includes the plugin templates.

Laravel discovers the plugin automatically. No host application provider or
PSR-4 autoload changes are required. Configure GitHub authentication first if
the repository is private. These plugins use the host Pilot application's users
and permissions.


A demo-ready Windfall Events extension for Pilot CMS. Adds **Events** to workspace navigation and the command palette, plus an authenticated visitor-facing preview.

## Demo on pilot.test

Open http://pilot.test/admin/events and sign in with your normal Pilot account.

The Visit Montana workspace is prepared with 193 real September 2026 events, three featured selections, and one clearly described sample draft, **Autumn makers market**. Data is stored locally, so the demo can run without Windfall being available.

### Suggested meeting walkthrough

1. Show the Windfall connection and the monthly totals.
2. Switch from **List** to **Month**. Select an event to open its details, or click a day's “more” link to see that day's events.
3. Search for **Liz Phair**, then open the event and show its image, description, venue, dates, visibility, and featured setting.
4. Save an edit. Explain that refreshes preserve Pilot's local curation.
5. Open **Site preview** to show published events, with featured events first. Expand **Event details** on a card.
6. Return to **Drafts**, open **Autumn makers market**, and demonstrate editing and publishing. The draft's description identifies it as sample data; replace that description if publishing it during the demo.
7. Use **Sync events** to demonstrate a real read-only refresh. The selected month is imported, and a failed connection leaves saved events intact.

Publishing and hiding affect the demo preview only. No changes are sent to Windfall or a live frontend. The calendar manager does not publish to Pilot's regular content API.

## Package structure

The standalone `pilotcms/events` package is installed through Composer. Laravel automatically discovers its provider, routes, commands, views, and migrations. No host namespace or provider registration is needed.

```shell
composer dump-autoload
php artisan migrate
php artisan pilot:events-sync --space=1 --month=2026-09
```

Omit the space or month options to use the first space and current month.

## Feed behavior

- Reads `https://windfall.events/api/events/filtered` with calendar, month, and year filters.
- Uses Windfall's explicit display dates/times, falling back to UTC timestamps. These are venue wall-clock values, not converted to the viewer's timezone.
- Imports published events. New imports are published in the local preview by default.
- Uses `(space_id, windfall_id)` to prevent duplicate imports.
- Stores a source snapshot separately. After an event is edited locally, subsequent syncs update that snapshot and preserve the local event fields.
- Preserves visibility and featured choices on every sync, whether or not the event was edited.
- Never deletes events when they disappear from a feed or a calendar preference changes.
- Maps the first non-General Windfall category as the editable primary category; retains all original categories and calendars in the source snapshot.
- Offers manual sync only. Scheduling, upstream edits, deletion/cancellation reconciliation, recurrence management, timezone normalization, and production frontend integration are outside this demo.

Existing Pilot permissions apply: `view content` to browse, `edit content` to create/edit, and `publish content` to publish, hide, feature, configure the feed, or sync. Draft-only authors cannot modify published events. Records are scoped to the selected Pilot space, following Pilot's existing global role model.

## Verification

```shell
php artisan test tests/Feature/Admin/EventCalendarTest.php
```

Tests cover rendering, list/month navigation, feed mapping, safe URLs, local editing, preview visibility, filtering, sync failures, permission checks, and cross-space isolation.

## Package validation

Run `composer validate --strict` and `composer test` in this repository.
The Pilot host integration suite verifies routes, permissions, rendering, and persistence.
