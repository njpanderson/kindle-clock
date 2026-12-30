import Alpine from 'alpinejs'
import axios from 'axios';
import dayjs from 'dayjs';
import advancedFormat from 'dayjs/plugin/advancedFormat';

import sun from '@lib/sun';
import eventBus from '@lib/event-bus';
import debug from '@lib/debug';
import { canRunOnTick } from '@lib/utils';
import { DarkMode } from '../lib/constants';

dayjs.extend(advancedFormat);

export default (lat, lng) => ({
    now: null,

    debug: debug.on,
    screenDebugOpen: false,
    screenDebugTab: 'screen',
    screenDebugData: [],
    screenDebugColors: [],
    screenDebugColorVariables: [
        '--color-foreground-primary',
        '--color-foreground-300',
        '--color-foreground-500',
        '--color-foreground-700',
        '--color-background-primary',
        '--color-background-300'
    ],
    screenDebugGrayLevels: Array.from({ length: 16 }, (_, level) => {
        const channel = level * 17;
        const hex = channel.toString(16).padStart(2, '0');

        return {
            level,
            color: `rgb(${channel}, ${channel}, ${channel})`,
            hex: `#${hex}${hex}${hex}`
        };
    }),
    widgetPickerOpen: false,
    connectivity: {
        checking: false,
        checkedAt: null,
        browserOnline: null,
        backendOrigin: window.location.origin,
        kindleIp: window.config.ip || 'Not configured',
        backendStatus: 'Not checked',
        kindleStatus: 'Not checked',
        frontLight: null,
        ambientLight: null
    },

    /**
     * Get the Time And Place
     */
    get tap() {
        return {
            now: this.now,
            lat: lat,
            lng: lng
        };
    },

    get currentTime() {
        return this.now ? this.now.format('h:mm a') : '';
    },

    get currentDate() {
        return this.now ? this.now.format('ddd, MMM D') : '';
    },

    get dayProgress() {
        if (!this.now) {
            return 0;
        }

        const phase = sun.getPhase(this.tap);
        return sun.getPhaseSpan(this.tap, phase.start, phase.end);
    },

    get availableWidgets() {
        const disabledWidgets = window.config.widgets.disabled;

        return [
            { id: 'artwork', label: 'Artwork' },
            { id: 'weather', label: 'Weather' },
            { id: 'calendar', label: 'Calendar' }
        ].filter((widget) => !disabledWidgets.includes(widget.id));
    },

    init() {
        debug.log('UI init');

        this.store = Alpine.store('state');
        this.normalizeWidgetSlots();

        const parentDocument = window.parent.document;

        parentDocument.addEventListener('fullscreenchange', () => {
            this.updateScreenDebugData();
        });

        this.initSunState();
        this.setKindleTime();

        // Set up the kindle...
        // !this.debug
        this.initKindle().then(() => {
            // ... Then bind stuff
            this.bindEventsAndWatchers();

            // ... Then start ticking
            this.tick();
        });

        eventBus.bind('ui:tick', (event) => {
            if (canRunOnTick(event.detail.tickCount, 30, 'minute')) {
                this.store.fetchWeather();
            }
        });

        this.store.fetchWeather();
    },

    async initKindle(xhr = true) {
        if (!xhr) {
            return Promise.resolve();
        }

        axios.post('/kindle/setup')
            .then((response) => {
                this.store.ui.brightness = response.data.brightness;

                this.setAutoBrightness();
            })
            .catch(() => {
                alert('There was an error setting up the kindle. Is it connected and acessible?');
            });
    },

    initSunState() {
        this.now = dayjs();

        this.store.sun.isNight = sun.isNight(this.tap);
        this.store.ui.darkMode = this.store.sun.isNight;
    },

    bindEventsAndWatchers() {
        // Switch dark mode based on the sun when configured
        this.$watch('store.sun.isNight', (isNight, previousIsNight) => {
            // Based on the night value...
            if (isNight !== previousIsNight) {
                // ... Set dark mode (if using sun)
                if (window.config.darkMode.mode === DarkMode.sun) {
                    this.setDarkMode(isNight);
                }

            }
        });

        // Update the brightness slider to match store
        this.$watch('store.ui.brightness', (state) => {
            // Set slider field to match screen brightness
            this.store.ui.fields.brightness = state;
        });

        // Switch dark mode based on ambient light (if set)
        this.$watch('store.ui.lux', (level) => {
            if (window.config.darkMode.mode !== 'lux') return;

            if (level < window.config.darkMode.lux.level) {
                debug.log('Lux is below threshold, setting dark mode on');
                this.setDarkMode(true);
            } else {
                debug.log('Lux is above threshold, setting dark mode off');
                this.setDarkMode(false);
            }
        });

        eventBus.bind('ui:tick', this.onTick.bind(this));
    },

    setKindleTime() {
        axios.post('/kindle/set-time')
            .then((response) => {
                debug.log('Set time over NTP', response);
            })
            .catch((error) => {
                console.error('Failed to synchronize Kindle time', error);
            });
    },

    onTick(event) {
        debug.log('Tock', event.detail.tickCount);

        // Update sunset data
        this.store.sun.isNight = sun.isNight(this.tap);

        if (canRunOnTick(event.detail.tickCount, 1, 'minute')) {
            this.setAutoBrightness();
        }

        if (canRunOnTick(event.detail.tickCount, 15, 'minute')) {
            this.refreshDisplay();
        }

        if (canRunOnTick(event.detail.tickCount, 1, 'hour')) {
            this.setKindleTime();
        }
    },

    /**
     * Tick tock! This function runs every x seconds and runs whatever is needed.
     */
    tick() {
        this.store.tick.count += 1;

        debug.log(`Tick`);

        // Set now
        this.now = dayjs();

        eventBus.fire('ui:tick', {
            tickCount: this.store.tick.count
        });

        const now = dayjs();

        // Reloading will reset the tick and help prevent memory leaks
        // Check if a new day has dawned since the last reset
        const overlayOpen = this.screenDebugOpen
            || this.widgetPickerOpen
            || this.store.toolbar.open;

        if (now.diff(this.store.tick.lastReset, 'day') >= 1 && !overlayOpen) {
            this.store.tick.lastReset = now;

            // Reload after a short delay just to ensure localstorage is set
            // I probably don't need to delay this but whatever
            window.setTimeout(() => {
                this.reload();
            }, 500);

            // Early return to prevent the timer restarting
            return;
        }

        // Set up next tick
        setTimeout(this.tick.bind(this), window.config.tick);
    },

    /**
     * Force an e-ink redraw by momentarily placing a single colour overlay of
     * the currently opposing colour on top of the content.
     */
    refreshDisplay() {
        this.store.ui.refresh = true;

        setTimeout(() => {
            this.store.ui.refresh = false
        }, 500);
    },

    /**
     * Update the front light brightness based on the real Kindle data
     */
    getFrontLightBrightness() {
        axios.get('/kindle/frontlight')
            .then((response) => {
                this.store.ui.brightness = response.data;
            });
    },

    async setAutoBrightness() {
        if (!window.config.brightness.auto.enabled)
            return;

        if (window.config.brightness.auto.mode === 'sun') {
            this.setAutoBrightnessForSun();
        } else if (window.config.brightness.auto.mode === 'lux') {
            this.setAutoBrightnessForLux();
        }
    },

    async setAutoBrightnessForSun() {
        // Night time
        if (
            this.store.sun.isNight &&
            this.store.ui.brightness !== window.config.brightness.auto.sun.night
        ) {
            return await this.brightness(window.config.brightness.auto.sun.night, true);
        }

        // Day time
        if (
            !this.store.sun.isNight &&
            this.store.ui.brightness !== window.config.brightness.auto.sun.day
        ) {
            return await this.brightness(window.config.brightness.auto.sun.day, true);
        }
    },

    async setAutoBrightnessForLux() {
        // Get brightness level from lux
        const response = await axios.get('/kindle/brightness-for-lux');

        if (response.data) {
            this.store.ui.lux = response.data.lux
            return await this.brightness(response.data.brightness, true);
        }
    },

    async brightness(brightness, force = false) {
        if (this.store.ui.brightness === brightness && !force) {
            return Promise.resolve();
        }

        debug.log(`Setting brightness level to ${brightness}`);

        return axios.patch(`/kindle/brightness/${brightness}`)
            .then(() => {
                this.store.ui.brightness = brightness;
            })
            .catch(console.error);
    },

    openToolbar() {
        this.store.toolbar.open = true;
    },

    closeToolbar() {
        this.store.toolbar.open = false;
    },

    openWidgetPicker() {
        this.widgetPickerOpen = true;
    },

    closeWidgetPicker() {
        this.widgetPickerOpen = false;
    },

    normalizeWidgetSlots() {
        const availableIds = this.availableWidgets.map((widget) => widget.id);
        const savedSlots = this.store.widgets.slots;
        const slots = [0, 1].map((index) => {
            const widgetId = Array.isArray(savedSlots) ? savedSlots[index] : null;
            return availableIds.includes(widgetId) ? widgetId : null;
        });

        if (slots[0] && slots[0] === slots[1]) {
            slots[1] = null;
        }

        this.store.widgets.slots = slots;
    },

    assignWidgetToSlot(slotIndex, widgetId) {
        if (
            (slotIndex !== 0 && slotIndex !== 1) ||
            !this.availableWidgets.some((widget) => widget.id === widgetId)
        ) {
            console.error('Cannot assign an unavailable widget to this slot', { slotIndex, widgetId });
            return;
        }

        const slots = [...this.store.widgets.slots];
        const otherSlot = slotIndex === 0 ? 1 : 0;

        if (slots[otherSlot] === widgetId) {
            slots[otherSlot] = null;
        }

        slots[slotIndex] = widgetId;
        this.store.widgets.slots = slots;
    },

    widgetLabel(widgetId) {
        const widget = this.availableWidgets.find((item) => item.id === widgetId);
        return widget ? widget.label : 'Empty slot';
    },

    showScreenDebug() {
        this.updateScreenDebugData();
        this.updateScreenDebugColors();
        this.screenDebugOpen = true;
    },

    selectScreenDebugTab(tab) {
        this.screenDebugTab = tab;

        if (tab === 'connectivity' && !this.connectivity.checkedAt) {
            this.checkConnectivity();
        }

        if (tab === 'palette') {
            this.updateScreenDebugColors();
        }
    },

    closeScreenDebug() {
        this.screenDebugOpen = false;
    },

    async checkConnectivity() {
        if (this.connectivity.checking) {
            return;
        }

        this.connectivity.checking = true;
        this.connectivity.browserOnline = navigator.onLine;

        try {
            const [frontLight, ambientLight] = await Promise.all([
                this.checkKindleEndpoint('/kindle/frontlight'),
                this.checkKindleEndpoint('/kindle/alslux')
            ]);

            this.connectivity.frontLight = frontLight;
            this.connectivity.ambientLight = ambientLight;
            this.connectivity.checkedAt = new Date().toLocaleTimeString();

            const backendReachable = frontLight.reachable || ambientLight.reachable;
            const successfulChecks = [frontLight, ambientLight].filter((check) => check.ok).length;

            this.connectivity.backendStatus = backendReachable ? 'Reachable' : 'Unreachable';
            this.connectivity.kindleStatus = successfulChecks === 2
                ? 'Connected'
                : successfulChecks === 1
                    ? 'Partially responding'
                    : backendReachable
                        ? 'Not responding'
                        : 'Unable to determine';
        } finally {
            this.connectivity.checking = false;
        }
    },

    async checkKindleEndpoint(path) {
        const startedAt = Date.now();

        try {
            const response = await axios.get(path, { timeout: 10000 });
            const duration = Date.now() - startedAt;
            const value = response.data;

            if (typeof value === 'number' && Number.isFinite(value)) {
                return {
                    ok: true,
                    reachable: true,
                    status: response.status,
                    duration,
                    value,
                    error: null
                };
            }

            return {
                ok: false,
                reachable: true,
                status: response.status,
                duration,
                value: null,
                error: value && value.error ? value.error : 'Unexpected response'
            };
        } catch (error) {
            const status = error.response ? error.response.status : null;

            return {
                ok: false,
                reachable: status !== null,
                status,
                duration: Date.now() - startedAt,
                value: null,
                error: status ? `HTTP ${status}` : error.message
            };
        }
    },

    formatConnectivityCheck(check) {
        if (!check) {
            return 'Not checked';
        }

        if (check.ok) {
            return `${check.value} (HTTP ${check.status}, ${check.duration} ms)`;
        }

        const status = check.status ? `, HTTP ${check.status}` : '';
        return `${check.error}${status} (${check.duration} ms)`;
    },

    updateScreenDebugData() {
        const parentWindow = window.parent;
        const parentDocument = parentWindow.document;
        const screen = parentWindow.screen;
        const devicePixelRatio = parentWindow.devicePixelRatio;
        const visualViewport = parentWindow.visualViewport;
        const orientation = screen.orientation;
        const appViewport = `${window.innerWidth} × ${window.innerHeight}`;
        const parentViewport = `${parentWindow.innerWidth} × ${parentWindow.innerHeight}`;

        this.screenDebugData = [
            { label: 'App viewport', value: `${appViewport} CSS px` },
            { label: 'Screen resolution', value: `${screen.width} × ${screen.height} CSS px` },
            {
                label: 'Available screen area',
                value: `${screen.availWidth} × ${screen.availHeight} CSS px`
            },
            { label: 'Fullscreen host viewport', value: `${parentViewport} CSS px` },
            { label: 'Device pixel ratio', value: String(devicePixelRatio) },
            {
                label: 'Estimated app viewport pixels',
                value: `${Math.round(window.innerWidth * devicePixelRatio)} × ${Math.round(window.innerHeight * devicePixelRatio)} device px`
            },
            {
                label: 'Host visual viewport',
                value: visualViewport
                    ? `${Math.round(visualViewport.width)} × ${Math.round(visualViewport.height)} CSS px at scale ${visualViewport.scale}`
                    : 'Unavailable'
            },
            {
                label: 'Screen orientation',
                value: orientation ? `${orientation.type} (${orientation.angle}°)` : 'Unavailable'
            },
            {
                label: 'Fullscreen',
                value: parentDocument.fullscreenElement
                    ? `Yes (${parentDocument.fullscreenElement.tagName.toLowerCase()})`
                    : 'No'
            }
        ];
    },

    updateScreenDebugColors() {
        const lightStyles = window.getComputedStyle(window.document.documentElement);
        const darkPreview = window.document.createElement('div');
        darkPreview.className = 'dark';
        darkPreview.style.display = 'none';
        this.$root.appendChild(darkPreview);

        try {
            const darkStyles = window.getComputedStyle(darkPreview);

            this.screenDebugColors = this.screenDebugColorVariables.map((variable) => ({
                variable: variable.replace('--color-', ''),
                light: lightStyles.getPropertyValue(variable).trim(),
                dark: darkStyles.getPropertyValue(variable).trim()
            }));
        } finally {
            this.$root.removeChild(darkPreview);
        }
    },

    setDarkMode(dark) {
        this.store.ui.darkMode = dark;
    },

    toggleDarkMode() {
        this.setDarkMode(!this.store.ui.darkMode);
    },

    requestPointerLock() {
        window.parent.document.body.requestPointerLock();
    },

    reload() {
        debug.log('Reloading!');
        location.reload();
    },

    /**
     * Toggle full screen on the parent frame
     */
    toggleFullScreen() {
        const parentDocument = window.parent.document;

        if (!parentDocument.fullscreenElement) {
            return parentDocument.documentElement.requestFullscreen()
                .then(() => this.showScreenDebug());
        } else if (parentDocument.exitFullscreen) {
            return parentDocument.exitFullscreen();
        }
    }
});

