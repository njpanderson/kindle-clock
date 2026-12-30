<div
    x-data="Calendar"
    class="flex h-full min-h-0 w-full flex-col items-center justify-center overflow-hidden rounded-lg border border-foreground/30 p-2"
>
    <h2 id="calendar-month" class="mb-2 text-center text-2xl font-medium" x-text="monthLabel"></h2>

    <div class="flex w-full flex-col" role="grid" aria-labelledby="calendar-month">
        <div class="grid h-8 grid-cols-7 border-l border-t border-foreground/30" role="row">
            <template x-for="weekday in weekdays" :key="weekday">
                <div
                    class="flex items-center justify-center border-b border-r border-foreground/30 text-sm font-medium"
                    role="columnheader"
                    x-text="weekday"
                ></div>
            </template>
        </div>

        <template x-for="week in weeks" :key="week[0].key">
            <div class="grid h-10 grid-cols-7 border-l border-foreground/30" role="row">
                <template x-for="day in week" :key="day.key">
                    <div
                        class="flex items-center justify-center border-b border-r border-foreground/30"
                        role="gridcell"
                        :aria-current="day.isToday ? 'date' : null"
                        :class="{ 'bg-background-300': day.isToday }"
                    >
                        <span
                            class="flex size-8 items-center justify-center"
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
</div>
