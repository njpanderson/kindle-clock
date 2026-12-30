@inject('weather', 'App\Services\WeatherService')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Kindle Clock</title>

        <script>
            window.config = {
                tick: 20000, //ms
                ...{!! json_encode(config('kindle')) !!}
            }
        </script>

        @vite(['resources/css/app.css'])
    </head>

    <body
        class="font-sans antialiased"
    >
        <main
            x-data="UI('{{ config('kindle.location.lat') }}', '{{ config('kindle.location.lng') }}')"
            class="absolute select-none overflow-hidden inset-0 bg-background text-foreground max-h-full"
            :class="{
                'dark': store.ui.darkMode
            }"
            @touchstart="onUIClick"
            @keyup.window.ctrl.r="reload"
        >
            <!-- Main UI -->
            <div
                class="grid w-full h-full p-3"
                :class="{
                    'grid-cols-[45%_1fr]': store.ui.mode === UIMode.full,
                    'grid-cols-1': store.ui.mode === UIMode.clock,
                }"
            >
                <!-- Image -->
                <x-potd-image :$potd/>

                <div class="flex flex-col items-center justify-center">
                    <!-- Clock -->
                    <x-clock/>

                    <!-- Weather -->
                    <div class="mx-auto mt-4" x-show="store.ui.mode === UIMode.full">
                        <x-weather/>
                    </div>
                </div>
            </div>

            <div class="absolute z-10 right-0 top-0 p-2 flex">
                <span x-show="store.ui.lux !== null" class="flex items-center">
                    <x-heroicon-s-sun class="size-6"/>
                    <span x-text="store.ui.lux"></span>
                </span>

                <span x-show="store.ui.brightness !== null" class="flex items-center ml-2">
                    <x-heroicon-s-light-bulb class="size-6"/>
                    <span x-text="store.ui.brightness"></span>
                </span>

                <x-button
                    @click="toggleUIMode"
                    :bordered="false"
                >
                    <x-heroicon-s-clock class="size-6" x-show="store.ui.mode === UIMode.full" title="Full"/>
                    <x-heroicon-s-photo class="size-6" x-show="store.ui.mode === UIMode.clock" title="Clock"/>
                </x-button>
            </div>

            <div class="absolute z-10 right-0 bottom-0 p-2">
                <x-button
                    @click="openToolbar"
                    :bordered="false"
                    icon="heroicon-o-arrow-left"
                />
            </div>

            {{-- Toolbar --}}
            <x-toolbar/>

            <div
                x-show="screenDebugOpen"
                x-transition.opacity
                class="absolute inset-0 z-[60] flex items-center justify-center bg-black/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="screen-debug-title"
            >
                <section class="max-h-full w-full max-w-xl overflow-auto rounded-lg border border-foreground bg-background p-4 shadow-xl">
                    <header class="mb-4 flex items-center justify-between">
                        <h2 id="screen-debug-title" class="text-2xl font-medium">Screen debug</h2>
                        <x-button @click="closeScreenDebug" aria-label="Close screen debug">
                            Close
                        </x-button>
                    </header>

                    <p class="mb-3">
                        Dimensions are in CSS pixels unless otherwise noted. Device-pixel sizes are estimates.
                    </p>

                    <dl class="space-y-2">
                        <template x-for="item in screenDebugData" :key="item.label">
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium" x-text="item.label"></dt>
                                <dd class="break-words text-right" x-text="item.value"></dd>
                            </div>
                        </template>
                    </dl>
                </section>
            </div>

            {{-- refresh layer, nothing to see here --}}
            <div
                class="absolute bg-foreground left-0 top-0 bottom-0 right-0 z-50"
                :class="{
                    'invisible': !store.ui.refresh
                }"
            ></div>
        </main>

        @vite(['resources/js/app.js'])

        <svg hidden class="hidden">
            @stack('bladeicons')
        </svg>
    </body>
</html>
