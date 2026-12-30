<header class="flex h-9 shrink-0 items-center border-b border-foreground/20 bg-background px-2 text-base">
    <div class="flex min-w-0 flex-1 items-center">
        <span class="shrink-0 font-medium" x-text="currentTime"></span>

        <div
            class="relative ml-2 flex h-7 w-36 shrink-0 items-center overflow-hidden rounded-full border border-foreground bg-fore-back"
            role="progressbar"
            aria-label="Current day progress"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="Math.round(dayProgress)"
            :style="`--fore-width: ${dayProgress}%`"
        >
            <span
                class="relative z-10 w-full px-2 text-center font-medium text-white mix-blend-difference"
                x-text="currentDate"
            ></span>
        </div>
    </div>

    <div class="ml-2 flex shrink-0 items-center">
        <span x-show="store.ui.lux !== null" class="flex items-center">
            <x-heroicon-s-sun class="size-5"/>
            <span class="ml-1" x-text="store.ui.lux"></span>
        </span>

        <span x-show="store.ui.brightness !== null" class="ml-1 flex items-center">
            <x-heroicon-s-light-bulb class="size-5"/>
            <span class="ml-1" x-text="store.ui.brightness"></span>
        </span>

        <button
            type="button"
            class="ml-1 flex size-9 items-center justify-center rounded bg-transparent text-foreground"
            aria-label="Choose widgets"
            title="Choose widgets"
            @click="openWidgetPicker"
        >
            <x-heroicon-m-squares-plus class="size-[22px]"/>
        </button>

        <button
            type="button"
            class="ml-1 flex size-9 items-center justify-center rounded bg-transparent text-foreground"
            aria-label="Open toolbar"
            title="Open toolbar"
            @click="openToolbar"
        >
            <x-heroicon-o-arrow-left class="size-[22px]"/>
        </button>
    </div>
</header>
