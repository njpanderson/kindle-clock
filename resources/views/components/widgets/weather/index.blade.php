<div x-data="Weather(widgetSize)" class="flex h-full w-full min-w-0 flex-col items-center justify-center overflow-hidden rounded-lg border border-theme bg-eink-gray-200">
    <ul
        x-show="size !== 'small'"
        class="flex w-full items-start justify-center"
    >
        <template x-for="(day, index) in store.weather.daily.slice(0, 2)" :key="day.time">
            <li
                class="flex w-1/2 shrink-0 flex-col items-center px-3 pb-3">
                <span class="block w-full text-center text-3xl" x-text="day.dayName"></span>

                <span
                    class="flex size-24 justify-center"
                    x-html="(index === 0 && store.sun.isNight) ? day.night_icon : day.day_icon"
                ></span>

                <span class="w-full flex flex-wrap justify-center items-center mt-1 text-2xl">
                    <span class="weather-temperature-split flex items-center rounded-full ring-2 ring-foreground">
                        <span x-text="`${Math.round(day.temperature_2m_min)}°`" class="px-[10px] min-w-[70px] text-center text-foreground"></span>
                        <span x-text="`${Math.round(day.temperature_2m_max)}°`" class="pr-[10px] min-w-[60px] text-center text-background"></span>
                    </span>

                    <span class="flex items-center justify-center mt-1 w-full" x-show="day.precipitation_probability > 3">
                        <x-wi-showers class="size-10"/>
                        <span x-text="`${day.precipitation_probability}%`"></span>
                    </span>
                </span>
            </li>
        </template>
    </ul>

    <ul
        x-show="size === 'large' && store.weather.daily.length > 2"
        class="flex w-full items-start justify-center overflow-hidden border-t border-panel-divider pt-3"
    >
        <template x-for="day in store.weather.daily.slice(2, 5)" :key="day.time">
            <li class="flex min-w-0 flex-1 flex-col items-center px-0.5 pb-1">
                <span class="whitespace-nowrap text-base font-medium" x-text="day.short_day_name"></span>

                <span
                    class="flex size-14 shrink-0 justify-center"
                    x-html="day.day_icon"
                ></span>

                <span class="weather-temperature-split flex items-center rounded-full ring-1 ring-foreground text-sm">
                    <span
                        class="min-w-[2rem] px-1 text-center text-foreground"
                        x-text="`${Math.round(day.temperature_2m_min)}°`"
                    ></span>
                    <span
                        class="min-w-[2rem] px-1 text-center text-background"
                        x-text="`${Math.round(day.temperature_2m_max)}°`"
                    ></span>
                </span>

                <span class="mt-1 flex items-center text-sm" x-show="day.precipitation_probability > 0">
                    <x-wi-showers class="size-5 shrink-0"/>
                    <span x-text="`${day.precipitation_probability}%`"></span>
                </span>
            </li>
        </template>
    </ul>

    <ul
        x-show="size === 'small'"
        class="flex w-full items-center justify-center"
    >
        <template x-for="day in store.weather.daily.slice(0, 3)" :key="day.time">
            <li class="flex min-w-0 flex-1 flex-col items-center px-0.5 pb-1">
                <span class="whitespace-nowrap text-lg font-medium" x-text="day.short_day_name"></span>

                <span
                    class="flex size-20 shrink-0 justify-center"
                    x-html="day.day_icon"
                ></span>

                <span class="weather-temperature-split flex items-center rounded-full ring-1 ring-foreground">
                    <span
                        class="min-w-[2rem] px-1 text-center text-foreground"
                        x-text="`${Math.round(day.temperature_2m_min)}°`"
                    ></span>
                    <span
                        class="min-w-[2rem] px-1 text-center text-background"
                        x-text="`${Math.round(day.temperature_2m_max)}°`"
                    ></span>
                </span>

                <span
                    class="mt-1 flex items-center"
                    :class="{
                        'opacity-0': day.precipitation_probability == 0
                    }"
                >
                    <x-wi-showers class="size-6 shrink-0"/>
                    <span x-text="`${day.precipitation_probability}%`"></span>
                </span>
            </li>
        </template>
    </ul>
</div>
