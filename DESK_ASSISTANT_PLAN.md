# Desk Assistant UI Plan

## Purpose

Rework the bedside clock into a desk-assistant dashboard while keeping the Kindle browser target (Chromium 73) and its limited viewport in mind.

## Current structure

- `/` in [index.blade.php](resources/views/index.blade.php) hosts `/ui` in a full-page iframe.
- [ui.blade.php](resources/views/ui.blade.php) owns the main layout and composes a system bar with left/right widget columns.
- [UI.js](resources/js/components/UI.js) coordinates time ticks, sun/dark-mode behavior, brightness, toolbar actions, and device calls. Shared Alpine state and persisted widget layouts are in [store.js](resources/js/store.js).
- Artwork and Weather Blade components live in their own directories under `resources/views/components/widgets/`; Weather-specific Alpine logic lives in `resources/js/widgets/weather/`.
- `Potd::getPotd()` selects and caches the compressed artwork image. The Weather component displays two prominent days followed by three compact forecast columns.
- [WeatherController.php](app/Http/Controllers/WeatherController.php) calls [WeatherService.php](app/Services/WeatherService.php), which requests five forecast days by default, maps WMO codes using [weathercodes.php](config/weathercodes.php), and derives a daily rain percentage.
- Alpine's Persist plugin is already installed in [bootstrap.js](resources/js/bootstrap.js) and used in [store.js](resources/js/store.js) for `store.tick.lastReset` and widget layouts; it stores values in browser localStorage.
- [vite.config.js](vite.config.js) builds a legacy bundle targeting Chrome 64+, which includes Chromium 73.

## Implementation status

- The system bar, left/right columns, size-aware widget picker, and `DISABLED_WIDGETS` configuration are implemented. Artwork, Weather, and Calendar are available; Calendar has square Monday-first date cells, weekend shading, a full-cell highlight for today, event dots beneath each date, and a selected-day event list above the grid.
- A read-only iCloud CalDAV service fetches and caches each displayed month's events for 30 minutes. The month endpoint returns compact filled/continuation marker counts; a separate day endpoint returns full event summaries for the selected-day list.
- Hello World remains deferred. Kindle-device validation is still outstanding.

## Target experience

1. The page has one persistent, compact system bar at the top (initial target: **36 CSS px high**).
2. The remaining area has exactly two side-by-side widget columns, **left and right**, managed centrally; they are not stacked. Each column has three vertical size units, and placements must total no more than three units. The initial available widgets are:
   - Weather
   - Ukiyo-e/artwork (keep its current image, attribution, and behavior for now)
   - Calendar (read-only iCloud CalDAV PoC)
   - Hello World test widget (minimal content for exercising an otherwise empty widget area)
3. There is no clock-only/full-page mode or control to switch to one.
4. The system bar contains the current time and date, the current-day progress indicator, system information, and a rightmost trigger for the existing side menu.
5. Widget presentation depends on its size:
   - Weather: large shows the current five-day layout; medium shows today and tomorrow; small shows today and the next two days.
   - Calendar: large shows the current month and selected-day events; medium shows only the month grid; small shows the next seven days.
   - Artwork crops to fill its assigned area, retaining its attribution.
6. No persistent controls or UI chrome should cover or reduce the widgets' usable area. Temporary UI may overlay widgets only as a dismissible popup.
7. A separate system-bar button (Heroicon `heroicon-m-squares-plus`) opens a widget picker. It shows both columns, their current placements, and used size units. Users can add, remove, resize, and move available widgets; each widget can appear only once, and size options that exceed a column's three-unit limit are disabled.

## Proposed structure

- Keep `main` in [ui.blade.php](resources/views/ui.blade.php) as the single app container. It already fills its document with `absolute inset-0`; preserve that viewport-relative sizing rather than hard-coding 840 × 632 CSS px.
- Treat 840 × 632 CSS px as the measured Kindle design/verification target, not a fixed size. The container should follow the actual iframe/browser viewport, including fullscreen changes and local development.
- Keep the root iframe and Laravel data/API boundaries unchanged initially.
- Make `ui.blade.php` a shell containing a `SystemBar` and a single `WidgetManager`.
- Give `WidgetManager` ownership of two side-by-side columns and a registry of available widgets (Weather, Artwork, Calendar, Hello World test widget). Each column contains ordered `{ id, size }` placements; `size` is an integer from 1 (small) to 3 (large), and each column's total may not exceed 3. Pass the widget a `small`, `medium`, or `large` size string. Read a comma-separated `DISABLED_WIDGETS` list from `.env` through Laravel config; registered widgets not listed are available in the picker. Keep each widget's content in its own Blade component file under a widget-specific directory; do not add drag/drop or a plugin system in this pass.
- Add a separate widget-picker button to the system bar, distinct from the existing rightmost side-menu trigger. The picker is a dismissible overlay and does not change the widget layout area.
- Use `heroicon-m-squares-plus` for the widget-picker button.
- The picker shows current placements and size controls for each column. Enforce unique assignments: moving a widget to the other column clears its former placement. Permit unused capacity and empty columns. If a saved widget is later disabled, don't mount it; discard that placement.
- Start with Artwork large on the left and Weather large on the right, matching the existing layout. Persist column placements locally so they survive reloads, migrating the former two widget IDs to large placements.
- Add a simple Hello World test widget that renders only `Hello world!`. Keep it out of the default pair; use it to verify widget registration, selection, and rendering when a widget has minimal content.
- Mount only the selected widget placements, using conditional creation rather than hiding unselected widgets. Removing or resizing a widget must destroy its old Alpine component and release its timers, event listeners, and other resources; selecting it again creates a fresh instance.
- Move the clock/date/day-progress presentation into the system bar. Time, sun phase, and device time synchronization remain application-level behavior, not a third widget.
- Preserve the current side menu and all of its contents as-is. Move its trigger to the rightmost button in the system bar; opening it remains a dismissible popup/overlay and must not reserve widget space.
- The system bar itself contains the time/date, progress indicator, system information, widget-picker button, and side-menu trigger; do not move side-menu controls into it or add another persistent control strip.
- Keep transient overlays (such as the side menu and debug dialog) dismissible. When closed, they must not cover widgets, intercept widget interactions, or reduce the manager's layout area.
- Establish one consistent popup treatment for the widget picker, side menu, and dialogs: a rounded close button sits at the popup's top-right, overlapping its edge rather than taking space inside its content. Preserve sufficient content padding and make popups dismissible.
- Remove the old mode-specific branches instead of leaving dormant clock-only UI behind. Preserve dark mode, brightness, Kindle setup, reload, pointer/fullscreen controls, debug access, and NTP synchronization.

## Implementation phases

### 1. Establish the dashboard shell

- Introduce the fixed-height system bar and the two-column, three-unit widget manager.
- Place Artwork and Weather large in the manager; preserve the existing two-column balance, then tune it against the Kindle viewport.
- Remove the UI-mode toggle and all clock-only presentation branches.
- Remove `UIMode` state/constants and the persisted `store.ui.mode` dependency, including cleanup/migration of its old persisted key if needed.
- Add `DISABLED_WIDGETS` config sourced from `.env` and replace left/right widget IDs with persisted column placements using the existing Alpine Persist plugin.
- Verify widget IDs are checked against available widgets on load; a disabled or unknown ID must not be mounted.
- Implement the picker button with `heroicon-m-squares-plus`; verify add/remove/move/resize behavior and enforce the three-unit limit.
- Use Alpine conditional mounting for selected widgets and add cleanup for widget-owned listeners/timers so switching away truly unloads them.
- Apply the shared popup/overlapping close-button treatment to all popups while preserving the side menu's contents.
- Move time/date and day-progress display logic out of the old clock widget without losing the existing tick cadence or NTP sync behavior.

### 2. Expand the forecast data

- Request five daily entries from Open-Meteo through the existing weather endpoint.
- Preserve the existing response fields, WMO condition mapping, cache behavior, and derived rain-percentage semantics unless testing shows a necessary correction.
- Handle short or incomplete responses without rendering empty/broken columns.

### 3. Redesign the weather widget

- Retain entries 1–2 as the prominent upper two-day summaries; do not replace or remove them.
- Add entries 3–5 as three compact columns below, each with a short weekday label, high/low, condition/icon, and rain percentage.
- Keep the three-day summary in a bounded, non-scrolling area with `overflow-hidden`.
- Keep layout, typography, and overflow readable at the Kindle's measured app viewport (about 840 × 632 CSS px at DPR 2) and in Chromium 73.

### 4. Integrate the calendar with iCloud

The local Calendar month-grid widget is implemented; this phase covers the later iCloud connectivity PoC only.

- Add server-side CalDAV configuration for the iCloud account. Use an Apple app-specific password stored only in the Pi's `.env`; never expose it through Blade/`window.config`, browser requests, logs, or Git.
- Implement a read-only Laravel CalDAV service and a backend endpoint for connectivity and calendar data. The browser communicates only with the app backend; PHP on the Pi communicates with iCloud.
- First prove authentication and calendar discovery against iCloud CalDAV. Then return a bounded set of upcoming calendar entries for the Calendar widget.
- Keep Calendar in the widget registry and picker alongside the local month grid. Weather and Artwork remain the initial default pair; Calendar is selectable in either column.
- Confirm the intended calendar presentation (agenda/upcoming events versus month grid) before implementing its final layout.
- Keep live credentials out of tests; test the service and endpoint with mocked CalDAV responses.

### 5. Verify and tune

- Check the DDEV rendering at the target viewport; ensure the 36 CSS px bar leaves the expected space for both widgets without unintended scrolling.
- Verify widget selection, unused capacity, resizing/moving placements, the three-unit limit, uniqueness, persistence/migration across reloads, and Hello World widget rendering.
- Verify widgets named in `DISABLED_WIDGETS` are absent from the picker and are not initialized; switching selections releases widget resources and remounting reinitializes them.
- Test Alpine Persist/localStorage on the Kindle's Chromium 73: change placements, reload, and confirm sizes/order restore. Check behavior for unavailable IDs, duplicate widgets, invalid sizes, and over-capacity columns.
- Verify all existing toolbar/device interactions and NTP synchronization still work after the clock component is removed or repurposed.
- Add focused coverage for five-day forecast handling, widget size variants, three-unit placement rules, the minimal-content widget, and mocked CalDAV connectivity.
- Inspect the result on the Kindle/e-ink display for Chromium 73 compatibility, legibility, and refresh behavior; tune the widget split and bar controls as needed.

## Decisions and constraints

- Treat 36px as CSS pixels, not physical device pixels; confirm the final height on-device.
- Keep exactly two widget columns with a maximum of three size units apiece. Weather, Artwork, and Calendar are available; the Hello World test widget remains planned. The default pair is Weather large and Artwork large.
- Store placement sizes as integers (1–3) and pass `small`, `medium`, or `large` to widget implementations. Keep widget assignments unique.
- Widget availability is controlled by the comma-separated `.env` setting `DISABLED_WIDGETS`; all registered widgets are available unless disabled, and disabled widgets are not loaded.
- Use the existing Alpine Persist/localStorage integration for widget placements, but verify it in Chromium 73 on the Kindle before relying on it.
- The three compact columns refer to the three days after the two prominent days (five days total).
- Remove the current evening/day transition that switches between clock-only and full layouts. Keep the solar calculations needed for light/dark mode, day progress, and ambient-light detection, plus existing Kindle light controls.
- Confirm whether sunrise/sunset times should remain visible anywhere; they currently appear only in the clock-only view and are not part of the requested new bar.
