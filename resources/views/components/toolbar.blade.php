<span>
    <nav
        class="absolute flex flex-col right-0 bottom-0 items-end justify-end h-full z-20 overflow-hidden border-l border-panel-border p-2 bg-background-subtle"
        :class="{
            'translate-x-full': !store.toolbar.open,
            'translate-x-0': store.toolbar.open
        }"
    >
        <x-button
            class="absolute right-2 top-2"
            @click="closeToolbar"
            icon="heroicon-o-arrow-right"
        />

        <x-button class="mb-2" @click="initKindle" icon="heroicon-o-cog-8-tooth">
            Init Kindle
        </x-button>

        <x-button class="mb-2" @click="showScreenDebug">
            Show debug
        </x-button>

        <x-button @click="toggleDarkMode">
            <x-heroicon-o-sun class="size-6"/>
            <x-heroicon-o-moon class="size-6 mr-2"/>
            Toggle dark mode
        </x-button>

        <x-button class="mt-2" @click="requestPointerLock" icon="heroicon-o-cursor-arrow-rays">
            Hide pointer
        </x-button>

        {{-- <x-button class="mt-2" @click="showSettings" icon="heroicon-o-cog">
            Settings
        </x-button> --}}

        <div class="flex mt-2">
            <x-button class="mr-2" @click="toggleFullScreen" icon="heroicon-o-arrows-pointing-out"/>
            <x-button @click="reload" icon="heroicon-o-arrow-path"/>
        </div>

        <div class="mt-2 w-full text-right px-2 pb-4">
            <label class="block mb-2 text-xl">Brightness</label>

            <div class="flex items-center">
                <input
                    type="range"
                    step="1"
                    min="{{ config('kindle.brightness.min') }}"
                    max="{{ config('kindle.brightness.max') }}"
                    class="basis-full bg-foreground rounded-lg appearance-none cursor-pointer h-2"
                    x-model="store.ui.fields.brightness"
                    @change.throttle.1000ms="brightness(parseInt(store.ui.fields.brightness, 10), true)"
                >
                <span class="grow-0 ml-2 text-xl w-[3ch]" x-text="store.ui.fields.brightness"></span>
            </div>
        </div>
    </nav>
    <div
        class="absolute inset-0 bg-eink-gray-400 z-0 opacity-90"
        :class="{
            'hidden': !store.toolbar.open
        }"
    ></div>
</span>
