import axios from 'axios';
import Alpine from 'alpinejs'
import persist from '@alpinejs/persist'
import UI from './components/UI.js';
import Weather from './widgets/weather/Weather.js';
import Calendar from './widgets/calendar/Calendar.js';
import store from './store.js';

window.axios = axios;
window.Alpine = Alpine;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

Alpine.plugin(persist);

Alpine.data('UI', UI);
Alpine.data('Weather', Weather);
Alpine.data('Calendar', Calendar);

Alpine.store('state', store());

Alpine.start();
