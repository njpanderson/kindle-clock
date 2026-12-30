<div x-data="Weather" class="flex h-full w-full min-w-0 items-center justify-center overflow-hidden">
    <ul
        class="flex w-full items-start justify-center"
    >
        <template x-for="day, index in store.weather.daily" x-key="day.time">
            <li
                class="flex w-1/2 shrink-0 flex-col items-center px-3"
                x-show="index <= 1">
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
</div>
