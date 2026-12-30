import dayjs from 'dayjs';

export default () => ({
    monthLabel: '',
    weekdays: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    weeks: [],

    init() {
        const today = dayjs();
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
                isToday: date.isSame(today, 'day')
            };
        });
        this.weeks = Array.from({ length: dayCount / 7 }, (_, index) => (
            days.slice(index * 7, index * 7 + 7)
        ));
    }
});
