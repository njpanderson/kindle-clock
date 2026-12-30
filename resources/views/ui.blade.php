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
                        <h2 id="screen-debug-title" class="text-2xl font-medium">Debug</h2>
                        <x-button @click="closeScreenDebug" aria-label="Close screen debug">
                            Close
                        </x-button>
                    </header>

                    <div class="mb-4 flex border-b border-foreground/30" role="tablist" aria-label="Debug information">
                        <button
                            type="button"
                            role="tab"
                            id="screen-debug-tab-screen"
                            aria-controls="screen-debug-panel-screen"
                            :aria-selected="screenDebugTab === 'screen'"
                            :class="{
                                'border-b-2 border-foreground bg-foreground text-background font-medium': screenDebugTab === 'screen',
                                'border-b-2 border-transparent bg-background text-foreground': screenDebugTab !== 'screen'
                            }"
                            class="px-4 py-2"
                            @click="selectScreenDebugTab('screen')"
                        >
                            Screen
                        </button>
                        <button
                            type="button"
                            role="tab"
                            id="screen-debug-tab-connectivity"
                            aria-controls="screen-debug-panel-connectivity"
                            :aria-selected="screenDebugTab === 'connectivity'"
                            :class="{
                                'border-b-2 border-foreground bg-foreground text-background font-medium': screenDebugTab === 'connectivity',
                                'border-b-2 border-transparent bg-background text-foreground': screenDebugTab !== 'connectivity'
                            }"
                            class="px-4 py-2"
                            @click="selectScreenDebugTab('connectivity')"
                        >
                            Connectivity
                        </button>
                    </div>

                    <div
                        x-show="screenDebugTab === 'screen'"
                        id="screen-debug-panel-screen"
                        role="tabpanel"
                        aria-labelledby="screen-debug-tab-screen"
                    >
                        <p class="mb-3">
                            Dimensions are in CSS pixels unless noted. Device-pixel size is an estimate.
                        </p>

                        <dl class="space-y-2">
                            <template x-for="item in screenDebugData" :key="item.label">
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                    <dt class="font-medium" x-text="item.label"></dt>
                                    <dd class="break-words text-right" x-text="item.value"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>

                    <div
                        x-show="screenDebugTab === 'connectivity'"
                        id="screen-debug-panel-connectivity"
                        role="tabpanel"
                        aria-labelledby="screen-debug-tab-connectivity"
                    >
                        <p class="mb-3">
                            Requests go to the app backend, which checks the Kindle over SSH. These checks only read device status.
                        </p>

                        <dl class="space-y-2">
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Backend origin</dt>
                                <dd class="break-words text-right" x-text="connectivity.backendOrigin"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Browser network</dt>
                                <dd class="text-right" x-text="connectivity.browserOnline === null ? 'Not checked' : (connectivity.browserOnline ? 'Online' : 'Offline')"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Backend API</dt>
                                <dd class="text-right" x-text="connectivity.backendStatus"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Kindle connection</dt>
                                <dd class="text-right" x-text="connectivity.kindleStatus"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Kindle address</dt>
                                <dd class="text-right" x-text="connectivity.kindleIp"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Front light</dt>
                                <dd class="break-words text-right" x-text="formatConnectivityCheck(connectivity.frontLight)"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Ambient light</dt>
                                <dd class="break-words text-right" x-text="formatConnectivityCheck(connectivity.ambientLight)"></dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] gap-3 border-b border-foreground/20 pb-2">
                                <dt class="font-medium">Last checked</dt>
                                <dd class="text-right" x-text="connectivity.checkedAt || 'Not checked'"></dd>
                            </div>
                        </dl>

                        <x-button
                            class="mt-4"
                            @click="checkConnectivity"
                            ::disabled="connectivity.checking"
                        >
                            <span x-text="connectivity.checking ? 'Checking...' : 'Check again'"></span>
                        </x-button>
                    </div>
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
