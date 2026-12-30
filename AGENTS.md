# Project guide

## What this app does

This is a Laravel 11 app that serves a full-screen clock and weather display. The Laravel backend and web app run on a Raspberry Pi; the page is viewed in Chromium 73 on the Kindle. Development happens locally on a Mac using DDEV/Docker. `/` is a thin page containing an iframe for `/ui`; the UI itself is rendered by Blade and driven by Alpine.js, with Vite and Tailwind CSS for frontend assets.

The main Alpine component is `resources/js/components/UI.js`. It coordinates clock/weather updates, day/night and brightness behavior, the toolbar, and Kindle controls. `Clock.js` formats time and sunrise/sunset information; `Weather.js` initializes the weather component. Shared reactive state is in `resources/js/store.js`. Blade view components under `resources/views/components/` provide the clock, weather, image, and toolbar markup.

The Laravel backend supplies the UI, weather forecast, and Kindle-control endpoints. `WeatherService` fetches daily forecasts from Open-Meteo and caches them for an hour. Location and Kindle behavior are configured in `config/kindle.php` from environment variables and config values.

## Development and browser target

The local DDEV project is `kindle-clock` and is available at `https://kindle-clock.ddev.site/`; it uses Docker, PHP 8.3, and MariaDB 10.4. Production is a LAN-only deployment on a Raspberry Pi, reached through local DNS; it is not publicly hosted. The Kindle is the browser/device client. Vite's legacy plugin targets Chrome 64+, which includes the Kindle's Chromium 73, but check browser API and CSS compatibility when adding features.

Avoid CSS `gap`, `row-gap`, and `column-gap` (including Tailwind `gap-*` utilities) in frontend layouts; do not rely on them for Chromium 73. Use margins, padding, or borders for spacing.

## Kindle connection

The Kindle has a reserved LAN address; keep its DHCP reservation consistent with `KINDLE_IP`. To find the configured Kindle address, read only `KINDLE_IP` from the local or deployed `.env` (do not dump or share the full file). To find the Pi's current LAN address, resolve the production hostname in `deploy.php` using the home's local DNS. These lookups may not work off the LAN. The backend uses the Kindle address to reach the device over SSH. The app runs on the Pi, not on the Kindle. Avoid copying private LAN addresses or local-only hostnames into tracked files.

`KINDLE_IP` in the app's `.env` is read by `KindleService`, which invokes `scripts/run_on_kindle.sh` to run commands on the Kindle as `root`. The script expects the private key at `kindle_ssh_keys/kindle_id_rsa`; the public key must be installed on the Kindle. Never commit or expose private keys. The SSH helper currently disables strict host-key checking.

The `/kindle/*` routes in `routes/web.php` control setup, brightness, ambient-light readings, and setting the Kindle's time. The UI calls these routes for initial setup, light control, and periodic NTP time synchronization. On the deployed server, `.env` is shared between releases; after changing `KINDLE_IP`, refresh Laravel's config cache (the normal deploy task does this).

The debug overlay has Screen and Connectivity tabs. Connectivity checks use the read-only `/kindle/frontlight` and `/kindle/alslux` endpoints; an HTTP response indicates the Pi backend is reachable, while valid readings indicate the Kindle responded through SSH.

## Display sizing

On the current Kindle, the UI reports an app viewport of about **840 × 632 CSS pixels** at device pixel ratio 2. Design and size the interface in CSS pixels; the DPR describes rendering density, not extra CSS layout space. The corresponding 1680 × 1264 device-pixel figure is an estimate. Check the debug overlay after entering fullscreen if the available viewport changes.

## Build and deployment

- `npm run dev` starts the frontend dev server; `npm run build` builds production assets.
- Treat this public GitHub repository and its history as public. Never commit `.env` values, private keys, or other credentials; verify ignored files stay untracked.
- Git remote `origin` is `git@github.com:njpanderson/kindle-clock.git` (SSH); `deploy.php` pulls from this repository.
- `composer deploy` runs the Deployer script in `deploy.php`. It builds assets locally, deploys to host `nevis`, uploads assets, installs dependencies, refreshes Laravel caches, runs migrations, and publishes the release.
- Deployer shares `.env`, `database.sqlite`, `storage`, and `kindle_ssh_keys` across releases. Migrations run as part of deployment.

## Where to look

- HTTP routes: `routes/web.php`
- Kindle SSH and commands: `app/Services/KindleService.php`, `scripts/run_on_kindle.sh`, `app/Http/Controllers/KindleController.php`
- App configuration: `config/kindle.php`
- Frontend entry and components: `resources/js/bootstrap.js`, `resources/js/components/`, `resources/views/`
- Deployment: `deploy.php`
