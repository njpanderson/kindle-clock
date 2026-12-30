<div
    x-data="Calendar"
    class="flex h-full min-h-0 w-full flex-col overflow-hidden rounded-lg border calendar-border"
>
    <header class="flex h-10 shrink-0 items-center justify-center border-b calendar-border calendar-header">
        <h2 id="calendar-month" class="text-xl font-medium" x-text="monthLabel"></h2>
    </header>

    <div
        x-ref="hoursList"
        class="scrollbar-hidden relative min-h-0 flex-1 overflow-y-auto"
        role="region"
        aria-label="Today's hours"
    >
        <div :style="`height: ${hourListTopInset}px`" aria-hidden="true"></div>

        <template x-for="hour in hours" :key="hour.hour">
            <div
                :data-hour="hour.hour"
                class="flex h-10 shrink-0 items-center border-b calendar-hour-divider px-2"
                :class="hour.hour === currentHour ? 'calendar-current font-medium' : 'text-foreground/70'"
                :aria-current="hour.hour === currentHour ? 'time' : null"
            >
                <span x-text="hour.label"></span>
            </div>
        </template>
    </div>

    <section class="mt-2 shrink-0">
        <div
            x-ref="calendarGrid"
            class="flex w-full flex-col"
            role="grid"
            aria-labelledby="calendar-month"
        >
            <div class="grid h-8 grid-cols-7 border-t calendar-border" role="row">
                <template x-for="weekday in weekdays" :key="weekday">
                    <div
                        class="last:border-r-0 flex items-center justify-center border-b border-r calendar-border text-sm font-medium"
                        role="columnheader"
                        x-text="weekday"
                    ></div>
                </template>
            </div>

            <template x-for="week, weekIndex in weeks" :key="week[0].key">
                <div
                    class="grid grid-cols-7"
                    role="row"
                    :style="`height: ${calendarCellSize}px`"
                >
                    <template x-for="day in week" :key="day.key">
                        <div
                            class="last:border-r-0 flex items-center justify-center border-b border-r calendar-border"
                            role="gridcell"
                            :aria-current="day.isToday ? 'date' : null"
                            :class="{
                                'border-b-0': weekIndex === weeks.length - 1,
                                'calendar-current': day.isToday,
                                'calendar-weekend': day.isWeekend && !day.isToday
                            }"
                        >
                            <span
                                class="flex size-8 items-center justify-center text-lg"
                                :class="{
                                    'text-foreground/40': !day.isCurrentMonth,
                                    'font-medium': day.isToday
                                }"
                                x-text="day.number"
                            ></span>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </section>
</div>
