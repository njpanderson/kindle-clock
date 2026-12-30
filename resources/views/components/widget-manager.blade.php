<div class="grid min-h-0 w-full flex-1 grid-cols-2 gap-3 p-3">
    <section class="min-h-0 min-w-0" aria-label="Left widget slot">
        <template x-if="store.widgets.slots[0] === 'artwork'">
            <x-widgets.artwork.index :$potd/>
        </template>
        <template x-if="store.widgets.slots[0] === 'weather'">
            <x-widgets.weather.index/>
        </template>
        <template x-if="store.widgets.slots[0] === 'calendar'">
            <x-widgets.calendar.index/>
        </template>
    </section>

    <section class="min-h-0 min-w-0" aria-label="Right widget slot">
        <template x-if="store.widgets.slots[1] === 'artwork'">
            <x-widgets.artwork.index :$potd/>
        </template>
        <template x-if="store.widgets.slots[1] === 'weather'">
            <x-widgets.weather.index/>
        </template>
        <template x-if="store.widgets.slots[1] === 'calendar'">
            <x-widgets.calendar.index/>
        </template>
    </section>
</div>
