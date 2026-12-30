import dayjs from 'dayjs';
import eventBus from '@lib/event-bus';

export default () => ({
    now: dayjs(),
    displayMonth: dayjs().startOf('month'),
    selectedDate: dayjs(),
    selectedDateKey: '',
    calendarTitle: '',
    eventMarkers: {},
    eventMarkersMonth: null,
    eventMarkersPromise: null,
    eventMarkersLoaded: false,
    dayEvents: [],
    eventsLoading: false,
    eventsError: false,
    eventListHasMoreBelow: false,
    weekdays: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    weeks: [],
    calendarCellSize: 0,

    get selectedDateLabel() {
        return this.selectedDate.isSame(this.now, 'day')
            ? `Today, ${this.selectedDate.format('MMM D')}`
            : this.selectedDate.format('ddd, MMM D');
    },

    init() {
        this.now = dayjs();
        this.displayMonth = this.now.startOf('month');
        this.selectedDate = this.now;
        this.selectedDateKey = this.now.format('YYYY-MM-DD');
        this.buildCalendar();
        this.loadSelectedDayEvents(this.selectedDateKey);

        this.onClockTick = () => {
            const now = dayjs();
            const dayChanged = !now.isSame(this.now, 'day');
            const wasFollowingToday = this.selectedDate.isSame(this.now, 'day')
                && this.displayMonth.isSame(this.now, 'month');

            this.now = now;

            if (dayChanged) {
                if (wasFollowingToday) {
                    this.selectedDate = now;
                    this.selectedDateKey = now.format('YYYY-MM-DD');
                    this.displayMonth = now.startOf('month');
                    this.loadSelectedDayEvents(this.selectedDateKey);
                }

                this.buildCalendar();
            }
        };
        this.onWindowResize = () => {
            this.updateCalendarLayout();
            this.updateEventListFade();
        };

        eventBus.bind('ui:tick', this.onClockTick);
        window.addEventListener('resize', this.onWindowResize);
        this.$nextTick(() => {
            this.updateCalendarLayout();
            this.updateEventListFade();
        });
    },

    destroy() {
        eventBus.unbind('ui:tick', this.onClockTick);
        window.removeEventListener('resize', this.onWindowResize);
    },

    async fetchEventMarkers(month) {
        if (this.eventMarkersMonth === month && this.eventMarkersPromise) {
            return this.eventMarkersPromise;
        }

        if (this.eventMarkersMonth === month && this.eventMarkersLoaded) {
            return true;
        }

        this.eventMarkersMonth = month;
        this.eventMarkersLoaded = false;
        this.eventMarkers = {};

        const request = (async () => {
            try {
                const response = await fetch(`/ui/calendar-events/month/${month}`, {
                    headers: { Accept: 'application/json' }
                });

                if (!response.ok) {
                    throw new Error(`Calendar event markers request failed (${response.status}).`);
                }

                const data = await response.json();

                if (!data || typeof data.markers !== 'object' || data.markers === null) {
                    throw new Error('Calendar event markers response was invalid.');
                }

                if (this.eventMarkersMonth === month) {
                    this.eventMarkers = data.markers;
                }

                return true;
            } catch (error) {
                if (this.eventMarkersMonth === month) {
                    console.error('Unable to load calendar event markers.', error);
                }

                return false;
            }
        })();
        this.eventMarkersPromise = request;

        const loaded = await request;

        if (this.eventMarkersPromise === request) {
            this.eventMarkersPromise = null;
            this.eventMarkersLoaded = loaded;
        }

        return loaded;
    },

    async loadSelectedDayEvents(day) {
        this.eventsLoading = true;
        this.eventsError = false;
        this.dayEvents = [];
        this.$nextTick(() => this.updateEventListFade());

        const markersLoaded = await this.fetchEventMarkers(day.slice(0, 7));

        if (this.selectedDateKey !== day) {
            return;
        }

        if (!markersLoaded) {
            this.eventsLoading = false;
            this.eventsError = true;
            this.$nextTick(() => this.updateEventListFade());

            return;
        }

        try {
            const response = await fetch(`/ui/calendar-events/day/${day}`, {
                headers: { Accept: 'application/json' }
            });

            if (!response.ok) {
                throw new Error(`Calendar day events request failed (${response.status}).`);
            }

            const data = await response.json();

            if (!data || !Array.isArray(data.events)) {
                throw new Error('Calendar day events response was invalid.');
            }

            if (this.selectedDateKey === day) {
                this.dayEvents = data.events;
            }
        } catch (error) {
            if (this.selectedDateKey === day) {
                this.eventsError = true;
                console.error('Unable to load calendar day events.', error);
            }
        } finally {
            if (this.selectedDateKey === day) {
                this.eventsLoading = false;
                this.$nextTick(() => this.updateEventListFade());
            }
        }
    },

    selectDate(day) {
        const selectedDate = dayjs(day);

        if (!selectedDate.isValid()) {
            return;
        }

        const previousDisplayMonth = this.displayMonth;
        this.selectedDate = selectedDate;
        this.selectedDateKey = selectedDate.format('YYYY-MM-DD');
        this.displayMonth = selectedDate.startOf('month');

        if (!this.displayMonth.isSame(previousDisplayMonth, 'month')) {
            this.eventMarkersLoaded = false;
        }

        this.buildCalendar();
        this.loadSelectedDayEvents(this.selectedDateKey);
    },

    selectToday() {
        this.now = dayjs();
        this.selectDate(this.now.format('YYYY-MM-DD'));
    },

    previousMonth() {
        this.selectDate(this.selectedDate.subtract(1, 'month').format('YYYY-MM-DD'));
    },

    nextMonth() {
        this.selectDate(this.selectedDate.add(1, 'month').format('YYYY-MM-DD'));
    },

    formatEventTime(event) {
        if (event.all_day) {
            return 'All day';
        }

        const start = dayjs(event.start);

        if (!event.end) {
            return start.format('h:mm a');
        }

        const end = dayjs(event.end);

        if (start.isSame(end, 'day')) {
            return `${start.format('h:mm a')} - ${end.format('h:mm a')}`;
        }

        return `${start.format('MMM D, h:mm a')} - ${end.format('MMM D, h:mm a')}`;
    },

    updateEventListFade() {
        const eventList = this.$refs.eventsList;

        if (!eventList) {
            return;
        }

        this.eventListHasMoreBelow = eventList.scrollTop + eventList.clientHeight
            < eventList.scrollHeight - 1;
    },

    eventDots(dayKey) {
        const marker = this.eventMarkers[dayKey];

        if (!marker) {
            return [];
        }

        const dots = [];

        for (let index = 0; index < marker.solid; index++) {
            dots.push('solid');
        }

        for (let index = 0; index < marker.hollow; index++) {
            dots.push('hollow');
        }

        return dots;
    },

    buildCalendar() {
        const monthStart = this.displayMonth.startOf('month');
        const leadingDays = (monthStart.day() + 6) % 7;
        const dayCount = Math.ceil((leadingDays + this.displayMonth.daysInMonth()) / 7) * 7;
        const calendarStart = monthStart.subtract(leadingDays, 'day');

        const selectedDay = this.selectedDate.date();
        let ordinalSuffix = 'th';

        if (selectedDay % 100 < 11 || selectedDay % 100 > 13) {
            if (selectedDay % 10 === 1) {
                ordinalSuffix = 'st';
            } else if (selectedDay % 10 === 2) {
                ordinalSuffix = 'nd';
            } else if (selectedDay % 10 === 3) {
                ordinalSuffix = 'rd';
            }
        }

        this.calendarTitle = `${this.selectedDate.format('MMMM')} ${selectedDay}${ordinalSuffix}, ${this.selectedDate.year()}`;

        const days = Array.from({ length: dayCount }, (_, index) => {
            const date = calendarStart.add(index, 'day');

            return {
                key: date.format('YYYY-MM-DD'),
                number: date.date(),
                isCurrentMonth: date.isSame(this.displayMonth, 'month'),
                isWeekend: date.day() === 0 || date.day() === 6,
                isToday: date.isSame(this.now, 'day')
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
        }
    }
});
