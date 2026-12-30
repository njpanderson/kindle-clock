<header class="flex h-9 shrink-0 items-center gap-2 border-b border-foreground/20 bg-background px-2 text-base">
    <div class="flex min-w-0 flex-1 items-center gap-2">
        <span class="shrink-0 font-medium" x-text="currentTime"></span>

        <div
            class="relative flex h-7 w-36 shrink-0 items-center overflow-hidden rounded-full border border-foreground bg-fore-back"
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

    <div class="flex shrink-0 items-center gap-1">
        <span x-show="store.ui.lux !== null" class="flex items-center gap-1">
            <x-heroicon-s-sun class="size-5"/>
            <span x-text="store.ui.lux"></span>
        </span>

        <span x-show="store.ui.brightness !== null" class="ml-1 flex items-center gap-1">
            <x-heroicon-s-light-bulb class="size-5"/>
            <span x-text="store.ui.brightness"></span>
        </span>

        <button
            type="button"
            class="flex size-8 items-center justify-center rounded text-foreground hover:bg-background-300"
            aria-label="Choose widgets"
            title="Choose widgets"
            @click="openWidgetPicker"
        >
            <x-heroicon-m-squares-plus class="size-5"/>
        </button>

        <button
            type="button"
            class="flex size-8 items-center justify-center rounded text-foreground hover:bg-background-300"
            aria-label="Open toolbar"
            title="Open toolbar"
            @click="openToolbar"
        >
            <x-heroicon-o-arrow-left class="size-5"/>
        </button>
    </div>
</header>
