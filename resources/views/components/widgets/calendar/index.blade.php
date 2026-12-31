<div
    x-data="Calendar(widgetSize)"
    class="flex h-full min-h-0 w-full flex-col overflow-hidden rounded-lg border calendar-border"
>
    <header
        x-show="size !== 'small'"
        class="relative flex h-10 shrink-0 items-center justify-center border-b calendar-border calendar-header"
    >
        <button
            type="button"
            class="absolute left-1 top-1 flex size-8 items-center justify-center rounded bg-transparent text-foreground"
            aria-label="Previous month"
            title="Previous month"
            @click="previousMonth"
        >
            <x-heroicon-m-chevron-left class="size-5"/>
        </button>

        <h2 id="calendar-month" class="w-full truncate px-20 text-center text-xl font-medium" x-text="calendarTitle"></h2>

        <button
            type="button"
            class="absolute right-10 top-1 flex size-8 items-center justify-center rounded bg-transparent text-foreground"
            aria-label="Next month"
            title="Next month"
            @click="nextMonth"
        >
            <x-heroicon-m-chevron-right class="size-5"/>
        </button>

        <button
            type="button"
            class="absolute right-1 top-1 flex size-8 items-center justify-center rounded bg-transparent text-foreground"
            aria-label="Go to today"
            title="Go to today"
            @click="selectToday"
        >
            <x-heroicon-m-calendar-days class="size-5"/>
        </button>
    </header>

    <header
        x-show="size === 'small'"
        class="flex h-10 shrink-0 items-center justify-center border-b calendar-border calendar-header"
    >
        <h2 class="text-lg font-medium">Next 7 days</h2>
    </header>

    <div x-show="size === 'large'" class="relative min-h-0 flex-1">
        <div
            x-ref="eventsList"
            class="scrollbar-hidden h-full overflow-y-auto px-2"
            role="region"
            :aria-label="`${selectedDateLabel} events`"
            @scroll="updateEventListFade"
        >
            <div class="py-2">
                <p x-show="eventsLoading" class="py-1 text-sm text-foreground-muted">Loading events...</p>
                <p x-show="!eventsLoading && eventsError" class="py-1 text-sm">Unable to load events.</p>
                <p x-show="!eventsLoading && !eventsError && dayEvents.length === 0" class="py-1 text-sm text-foreground-muted">No events</p>

                <template x-for="(event, index) in dayEvents" :key="`${event.start}-${event.calendar}-${index}`">
                    <article class="border-b calendar-hour-divider py-1">
                        <p class="font-medium text-foreground-muted leading-snug" x-text="formatEventTime(event)"></p>
                        <p class="text-lg leading-snug" x-text="event.summary"></p>
                        <p class="text-sm text-foreground-muted leading-0" x-text="event.calendar"></p>
                    </article>
                </template>
            </div>
        </div>

        <div
            x-show="eventListHasMoreBelow"
            class="calendar-events-fade pointer-events-none absolute inset-x-0 bottom-0 h-5"
            aria-hidden="true"
        ></div>
    </div>

    <section
        x-show="size !== 'small'"
        class="mt-2 min-h-0"
        :class="size === 'medium' ? 'flex-1' : 'shrink-0'"
    >
        <div
            x-ref="calendarGrid"
            class="flex w-full flex-col divide-y calendar-border"
            :class="{ 'h-full': size === 'medium' }"
            role="grid"
            aria-labelledby="calendar-month"
        >
            <div class="grid h-8 shrink-0 grid-cols-7 border-t calendar-border" role="row">
                <template x-for="(weekday, index) in weekdays" :key="weekday">
                    <div
                        class="last:border-r-0 flex items-center justify-center border-r calendar-border font-medium"
                        role="columnheader"
                        :class="{ 'calendar-weekend': index >= 5 }"
                        x-text="weekday"
                    ></div>
                </template>
            </div>

            <template x-for="week in weeks" :key="week[0].key">
                <div
                    class="calendar-week-row grid grid-cols-7"
                    role="row"
                    :class="{ 'min-h-0 flex-1': size === 'medium' }"
                    :style="size === 'medium' ? '' : `height: ${calendarCellSize}px`"
                >
                    <template x-for="day in week" :key="day.key">
                        <button
                            type="button"
                            class="last:border-r-0 flex h-full w-full flex-col items-center justify-center border-r calendar-border bg-transparent"
                            role="gridcell"
                            :aria-current="day.isToday ? 'date' : null"
                            :aria-selected="day.key === selectedDateKey"
                            :aria-label="`${day.key}${day.isToday ? ', today' : ''}`"
                            :class="{
                                'calendar-current': day.isToday,
                                'calendar-selected': day.key === selectedDateKey && !day.isToday,
                                'calendar-weekend': day.isWeekend && !day.isToday
                            }"
                            @click="selectDate(day.key)"
                        >
                            <span
                                class="flex size-8 items-center justify-center text-xl"
                                :class="{
                                    'text-foreground-muted': !day.isCurrentMonth,
                                    'font-medium': day.isToday
                                }"
                                x-text="day.number"
                            ></span>
                            <div class="flex h-2 w-full shrink-0 items-center justify-center overflow-hidden" aria-hidden="true">
                                <template x-for="(dot, index) in eventDots(day.key)" :key="`${day.key}-${index}`">
                                    <span
                                        class="mx-px block size-1.5 shrink-0 rounded-full"
                                        :class="dot === 'solid'
                                            ? 'bg-foreground'
                                            : 'border border-foreground bg-transparent'"
                                    ></span>
                                </template>
                            </button>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </section>

    <section
        x-show="size === 'small'"
        class="grid min-h-0 flex-1 grid-cols-7 overflow-hidden"
        role="list"
        aria-label="Upcoming week"
    >
        <template x-for="day in weekViewDays" :key="day.key">
            <div
                class="flex min-w-0 flex-col items-center justify-center gap-1 border-r calendar-border px-1 last:border-r-0"
                role="listitem"
                :class="{ 'calendar-current font-medium': day.isToday }"
            >
                <span class="text-sm" x-text="day.weekday"></span>
                <span x-show="day.dateLabel" class="text-xs text-foreground-muted" x-text="day.dateLabel"></span>
                <span class="flex max-w-full flex-wrap items-center justify-center" :aria-label="`${eventDots(day.key).length} calendar events`">
                    <template x-for="(dot, index) in eventDots(day.key)" :key="`${day.key}-${index}`">
                        <span
                            class="mx-px block size-1.5 shrink-0 rounded-full"
                            :class="dot === 'solid'
                                ? 'bg-foreground'
                                : 'border border-foreground bg-transparent'"
                            aria-hidden="true"
                        ></span>
                    </template>
                </span>
            </div>
        </template>
    </section>
</div>
