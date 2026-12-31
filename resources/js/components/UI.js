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
        '--color-eink-gray-900',
        '--color-eink-gray-700',
        '--color-eink-gray-500',
        '--color-eink-gray-400',
        '--color-eink-gray-300',
        '--color-eink-gray-100'
    ],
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
        return this.now ? this.now.format('dddd, MMM Do') : '';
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
        this.normalizeWidgetLayout();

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

        if (window.config.darkMode.mode === DarkMode.sun) {
            this.store.ui.darkMode = this.store.sun.isNight;
        }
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
        const lastReset = dayjs(this.store.tick.lastReset);

        // Reloading will reset the tick and help prevent memory leaks
        // Check if a new day has dawned since the last reset
        const overlayOpen = this.screenDebugOpen
            || this.widgetPickerOpen
            || this.store.toolbar.open;

        if (!now.isSame(lastReset, 'day') && !overlayOpen) {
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

    get widgetSizeOptions() {
        return [
            { value: 1, label: 'Small' },
            { value: 2, label: 'Medium' },
            { value: 3, label: 'Large' }
        ];
    },

    normalizeWidgetLayout() {
        const savedLayout = this.store.widgets.layout;
        const isLegacyLayout = Array.isArray(savedLayout)
            && savedLayout.length === 2
            && savedLayout.every((widgetId) => widgetId === null || typeof widgetId === 'string');
        const columns = isLegacyLayout
            ? savedLayout.map((widgetId) => widgetId ? [{ id: widgetId, size: 3 }] : [])
            : savedLayout;
        const availableIds = new Set(this.availableWidgets.map((widget) => widget.id));
        const assignedIds = new Set();

        if (!Array.isArray(columns)) {
            console.warn('Discarding invalid saved widget layout.', savedLayout);
            this.store.widgets.layout = [[], []];
            return;
        }

        const layout = [0, 1].map((columnIndex) => {
            const savedColumn = columns[columnIndex];

            if (!Array.isArray(savedColumn)) {
                if (savedColumn !== undefined) {
                    console.warn('Discarding invalid saved widget column.', { columnIndex, savedColumn });
                }

                return [];
            }

            let usedSize = 0;

            return savedColumn.filter((placement) => {
                const validPlacement = placement
                    && typeof placement === 'object'
                    && typeof placement.id === 'string'
                    && Number.isInteger(placement.size)
                    && placement.size >= 1
                    && placement.size <= 3
                    && availableIds.has(placement.id)
                    && !assignedIds.has(placement.id)
                    && usedSize + placement.size <= 3;

                if (!validPlacement) {
                    console.warn('Discarding invalid saved widget placement.', placement);
                    return false;
                }

                assignedIds.add(placement.id);
                usedSize += placement.size;
                return true;
            }).map(({ id, size }) => ({ id, size }));
        });

        this.store.widgets.layout = layout;
    },

    widgetSizeName(size) {
        return ({ 1: 'small', 2: 'medium', 3: 'large' })[size] || 'large';
    },

    widgetSizeLabel(size) {
        return this.widgetSizeOptions.find((option) => option.value === size)?.label || 'Unknown size';
    },

    columnSizeUsed(columnIndex) {
        const column = this.store.widgets.layout[columnIndex];
        return Array.isArray(column)
            ? column.reduce((total, placement) => total + placement.size, 0)
            : 0;
    },

    widgetsForColumn(columnIndex) {
        const assignedInColumn = new Set(
            (this.store.widgets.layout[columnIndex] || []).map((placement) => placement.id)
        );

        return this.availableWidgets.filter((widget) => !assignedInColumn.has(widget.id));
    },

    isWidgetInOtherColumn(widgetId, columnIndex) {
        return this.store.widgets.layout.some((column, index) => (
            index !== columnIndex && column.some((placement) => placement.id === widgetId)
        ));
    },

    canPlaceWidget(columnIndex, widgetId, size) {
        if (
            (columnIndex !== 0 && columnIndex !== 1)
            || !Number.isInteger(size)
            || size < 1
            || size > 3
            || !this.availableWidgets.some((widget) => widget.id === widgetId)
        ) {
            return false;
        }

        const existing = this.store.widgets.layout[columnIndex]
            .find((placement) => placement.id === widgetId);

        return this.columnSizeUsed(columnIndex) - (existing?.size || 0) + size <= 3;
    },

    placeWidget(columnIndex, widgetId, size) {
        if (
            (columnIndex !== 0 && columnIndex !== 1)
            || !Number.isInteger(size)
            || size < 1
            || size > 3
            || !this.availableWidgets.some((widget) => widget.id === widgetId)
        ) {
            console.error('Cannot place an unavailable widget or invalid size.', { columnIndex, widgetId, size });
            return;
        }

        const layout = this.store.widgets.layout.map((column) => (
            column.filter((placement) => placement.id !== widgetId)
        ));

        if (this.columnSizeUsedAfterRemoval(layout, columnIndex) + size > 3) {
            console.warn('Widget placement exceeds the column size limit.', { columnIndex, widgetId, size });
            return;
        }

        layout[columnIndex] = [...layout[columnIndex], { id: widgetId, size }];
        this.store.widgets.layout = layout;
    },

    resizeWidget(columnIndex, widgetId, size) {
        if (!this.canPlaceWidget(columnIndex, widgetId, size)) {
            console.warn('Widget resize exceeds the column size limit.', { columnIndex, widgetId, size });
            return;
        }

        this.store.widgets.layout = this.store.widgets.layout.map((column, index) => (
            index === columnIndex
                ? column.map((placement) => (
                    placement.id === widgetId ? { ...placement, size } : placement
                ))
                : column
        ));
    },

    columnSizeUsedAfterRemoval(layout, columnIndex) {
        return layout[columnIndex].reduce((total, placement) => total + placement.size, 0);
    },

    removeWidgetFromColumn(columnIndex, widgetId) {
        if (columnIndex !== 0 && columnIndex !== 1) {
            console.error('Cannot remove a widget from an invalid column.', { columnIndex, widgetId });
            return;
        }

        this.store.widgets.layout = this.store.widgets.layout.map((column, index) => (
            index === columnIndex
                ? column.filter((placement) => placement.id !== widgetId)
                : column
        ));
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

