import dayjs from 'dayjs';
import eventBus from '@lib/event-bus';

const HOUR_ROW_HEIGHT = 40;

export default () => ({
    now: dayjs(),
    monthLabel: '',
    weekdays: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    hours: [],
    weeks: [],
    calendarCellSize: 0,
    hourListTopInset: 0,

    get currentHour() {
        return this.now.hour();
    },

    init() {
        this.now = dayjs();
        this.buildCalendar(this.now);
        this.hours = Array.from({ length: 24 }, (_, hour) => ({
            hour,
            label: this.now.hour(hour).minute(0).format('h:mm a')
        }));

        this.onClockTick = () => {
            const now = dayjs();
            const dayChanged = !now.isSame(this.now, 'day');

            this.now = now;

            if (dayChanged) {
                this.buildCalendar(now);
                this.$nextTick(() => this.updateHourListTopInset());
            } else {
                this.$nextTick(() => this.centerCurrentHour());
            }
        };
        this.onWindowResize = () => this.updateCalendarLayout();

        eventBus.bind('ui:tick', this.onClockTick);
        window.addEventListener('resize', this.onWindowResize);
        this.$nextTick(() => {
            this.updateCalendarLayout();
            window.requestAnimationFrame(() => this.centerCurrentHour());
        });
    },

    destroy() {
        eventBus.unbind('ui:tick', this.onClockTick);
        window.removeEventListener('resize', this.onWindowResize);
    },

    buildCalendar(today) {
        const monthStart = today.startOf('month');
        const leadingDays = (monthStart.day() + 6) % 7;
        const dayCount = Math.ceil((leadingDays + today.daysInMonth()) / 7) * 7;
        const calendarStart = monthStart.subtract(leadingDays, 'day');

        this.monthLabel = today.format('MMMM YYYY');

        const days = Array.from({ length: dayCount }, (_, index) => {
            const date = calendarStart.add(index, 'day');

            return {
                key: date.format('YYYY-MM-DD'),
                number: date.date(),
                isCurrentMonth: date.isSame(today, 'month'),
                isWeekend: date.day() === 0 || date.day() === 6,
                isToday: date.isSame(today, 'day')
            };
        });

        this.weeks = Array.from({ length: dayCount / 7 }, (_, index) => (
            days.slice(index * 7, index * 7 + 7)
        ));
    },

    updateCalendarLayout() {
        const calendarGrid = this.$refs.calendarGrid;

        if (!calendarGrid) {
            return;
        }

        const cellSize = Math.floor(calendarGrid.clientWidth / 7);

        if (cellSize && cellSize !== this.calendarCellSize) {
            this.calendarCellSize = cellSize;
            this.$nextTick(() => this.updateHourListTopInset());
            return;
        }

        this.updateHourListTopInset();
    },

    updateHourListTopInset() {
        const hoursList = this.$refs.hoursList;

        if (!hoursList) {
            return;
        }

        this.hourListTopInset = Math.max(
            0,
            Math.floor((hoursList.clientHeight - HOUR_ROW_HEIGHT) / 2)
        );
        this.$nextTick(() => this.centerCurrentHour());
    },

    centerCurrentHour() {
        const hoursList = this.$refs.hoursList;

        if (!hoursList) {
            return;
        }

        const currentHour = hoursList.querySelector(`[data-hour="${this.currentHour}"]`);

        if (!currentHour) {
            return;
        }

        const targetScrollTop = currentHour.offsetTop
            - (hoursList.clientHeight - currentHour.offsetHeight) / 2;
        const maxScrollTop = hoursList.scrollHeight - hoursList.clientHeight;

        hoursList.scrollTop = Math.max(0, Math.min(targetScrollTop, maxScrollTop));
    }
});
