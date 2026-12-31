import Alpine from 'alpinejs';
import dayjs from 'dayjs';
import axios from 'axios';

export default () => ({
    tick: {
        count: 0,
        lastReset: Alpine.$persist(dayjs()).as('store.tick.lastReset')
    },

    ui: {
        brightness: null,
        darkMode: false,
        refresh: false,
        fields: {
            brightness: 0
        },
        lux: null
    },

    sun: {
        isNight: false,
    },

    weather: {
        daily: [],
    },

    widgets: {
        layout: Alpine.$persist([
            [{ id: 'artwork', size: 3 }],
            [{ id: 'weather', size: 3 }]
        ]).as('store.widgets.slots')
    },

    toolbar: {
        open: false
    },

    async fetchWeather() {
        try {
            const response = await axios.get('/ui/weather');

            // replace the array atomically to ensure Alpine reactivity
            this.weather.daily = response.data.daily || response.data || [];
        } catch (e) {
            // swallow — debug/logging handled elsewhere
            console.error('fetchWeather error', e);
        }
    }
});
