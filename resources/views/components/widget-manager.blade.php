<div class="flex min-h-0 w-full flex-1 p-3">
    <template x-for="(column, columnIndex) in store.widgets.layout" :key="columnIndex">
        <section
            class="grid min-h-0 min-w-0 flex-1 grid-rows-[repeat(3,minmax(0,1fr))]"
            :class="{
                'ml-3': columnIndex > 0
            }"
            :aria-label="columnIndex === 0 ? 'Left widget column' : 'Right widget column'"
        >
            <template x-for="(placement, rowIndex) in column" :key="`${placement.id}-${placement.size}`">
                <div
                    x-data="{ widgetSize: widgetSizeName(placement.size) }"
                    class="min-h-0 min-w-0 overflow-hidden"
                    :class="{
                        'mt-2': rowIndex > 0
                    }"
                    :style="`grid-row: span ${placement.size}`"
                    :data-widget-size="widgetSize"
                >
                    <template x-if="placement.id === 'artwork'">
                        <x-widgets.artwork.index :$potd/>
                    </template>
                    <template x-if="placement.id === 'weather'">
                        <x-widgets.weather.index/>
                    </template>
                    <template x-if="placement.id === 'calendar'">
                        <x-widgets.calendar.index/>
                    </template>
                </div>
            </template>
        </section>
    </template>
</div>
