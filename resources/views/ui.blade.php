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
                ...{!! json_encode(config('kindle')) !!},
                widgets: {!! json_encode(config('widgets')) !!}
            }
        </script>

        @vite(['resources/css/app.css'])
    </head>

    <body
        class="font-sans antialiased"
    >
        <main
            x-data="UI('{{ config('kindle.location.lat') }}', '{{ config('kindle.location.lng') }}')"
            class="absolute inset-0 flex select-none flex-col overflow-hidden bg-background text-foreground"
            :class="{
                'dark': store.ui.darkMode
            }"
            @keyup.window.ctrl.r="reload"
        >
            <x-system-bar/>
            <x-widget-manager :$potd/>

            {{-- Toolbar --}}
            <x-toolbar/>
            <x-widget-picker/>

            <div
                x-show="screenDebugOpen"
                x-transition.opacity
                @click.self="closeScreenDebug"
                @keyup.escape.window="closeScreenDebug"
                class="absolute inset-0 z-[60] flex items-center justify-center bg-black/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="screen-debug-title"
            >
                <div class="relative max-h-full w-full max-w-xl">
                    <button
                        type="button"
                        class="absolute -right-3 -top-3 z-10 flex size-9 items-center justify-center rounded-full border border-foreground bg-background text-foreground shadow-lg"
                        aria-label="Close debug"
                        title="Close"
                        @click="closeScreenDebug"
                    >
                        <x-heroicon-o-x-mark class="size-5"/>
                    </button>

                    <section class="max-h-[calc(100vh-2rem)] overflow-auto rounded-xl border border-foreground bg-background p-5 text-foreground shadow-xl">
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
                            <button
                                type="button"
                                role="tab"
                                id="screen-debug-tab-palette"
                                aria-controls="screen-debug-panel-palette"
                                :aria-selected="screenDebugTab === 'palette'"
                                :class="{
                                    'border-b-2 border-foreground bg-foreground text-background font-medium': screenDebugTab === 'palette',
                                    'border-b-2 border-transparent bg-background text-foreground': screenDebugTab !== 'palette'
                                }"
                                class="px-4 py-2"
                                @click="selectScreenDebugTab('palette')"
                            >
                                Palette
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
                                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                        <dt class="pr-3 font-medium" x-text="item.label"></dt>
                                        <dd class="break-words text-right" x-text="item.value"></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>

                        <div
                            x-show="screenDebugTab === 'palette'"
                            id="screen-debug-panel-palette"
                            role="tabpanel"
                            aria-labelledby="screen-debug-tab-palette"
                        >
                            <p class="mb-3">CSS color variables in light and dark themes.</p>

                            <dl>
                                <div class="mb-1 grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)] text-sm font-medium">
                                    <dt>Variable</dt>
                                    <dd class="text-center">Light</dd>
                                    <dd class="text-center">Dark</dd>
                                </div>
                                <template x-for="item in screenDebugColors" :key="item.variable">
                                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)] items-center border-b border-foreground/20 py-1">
                                        <dt class="break-words pr-1 text-sm font-medium" x-text="item.variable"></dt>
                                        <dd class="flex min-w-0 items-center justify-center">
                                            <span
                                                class="mr-1 size-7 shrink-0 border border-foreground/30"
                                                :style="`background-color: ${item.light}`"
                                                aria-hidden="true"
                                            ></span>
                                            <span class="truncate text-xs" x-text="item.light"></span>
                                        </dd>
                                        <dd class="flex min-w-0 items-center justify-center">
                                            <span
                                                class="mr-1 size-7 shrink-0 border border-foreground/30"
                                                :style="`background-color: ${item.dark}`"
                                                aria-hidden="true"
                                            ></span>
                                            <span class="truncate text-xs" x-text="item.dark"></span>
                                        </dd>
                                    </div>
                                </template>
                            </dl>

                            <div class="mt-4 p-2" style="background-color: rgb(128, 128, 128)">
                                <h3 class="mb-1 font-medium">16-level grayscale test</h3>
                                <p class="mb-2 text-xs">Fixed RGB swatches on a neutral gray backing.</p>
                                <div class="grid grid-cols-8">
                                    <template x-for="item in screenDebugGrayLevels" :key="item.level">
                                        <div class="p-1 text-center" :title="`${item.level}: ${item.hex}`">
                                            <div
                                                class="h-6"
                                                :style="`background-color: ${item.color}`"
                                                aria-hidden="true"
                                            ></div>
                                            <span class="block text-xs" x-text="item.level"></span>
                                            <span class="block text-[10px] text-foreground/70" x-text="item.hex"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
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
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Backend origin</dt>
                                    <dd class="break-words text-right" x-text="connectivity.backendOrigin"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Browser network</dt>
                                    <dd class="text-right" x-text="connectivity.browserOnline === null ? 'Not checked' : (connectivity.browserOnline ? 'Online' : 'Offline')"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Backend API</dt>
                                    <dd class="text-right" x-text="connectivity.backendStatus"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Kindle connection</dt>
                                    <dd class="text-right" x-text="connectivity.kindleStatus"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Kindle address</dt>
                                    <dd class="text-right" x-text="connectivity.kindleIp"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Front light</dt>
                                    <dd class="break-words text-right" x-text="formatConnectivityCheck(connectivity.frontLight)"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Ambient light</dt>
                                    <dd class="break-words text-right" x-text="formatConnectivityCheck(connectivity.ambientLight)"></dd>
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)] border-b border-foreground/20 pb-2">
                                    <dt class="pr-3 font-medium">Last checked</dt>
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
