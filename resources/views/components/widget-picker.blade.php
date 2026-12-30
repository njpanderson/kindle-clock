<div
    x-show="widgetPickerOpen"
    x-transition.opacity
    @click.self="closeWidgetPicker"
    @keyup.escape.window="closeWidgetPicker"
    class="absolute inset-0 z-40 flex items-center justify-center bg-black/60 p-5"
    role="dialog"
    aria-modal="true"
    aria-labelledby="widget-picker-title"
>
    <div class="relative w-full max-w-3xl">
        <button
            type="button"
            class="absolute -right-3 -top-3 z-10 flex size-9 items-center justify-center rounded-full border border-foreground bg-background text-foreground shadow-lg"
            aria-label="Close widget picker"
            title="Close"
            @click="closeWidgetPicker"
        >
            <x-heroicon-o-x-mark class="size-5"/>
        </button>

        <section class="max-h-[calc(100vh-2.5rem)] overflow-auto rounded-xl border border-foreground bg-background p-5 text-foreground shadow-xl">
            <h2 id="widget-picker-title" class="mb-4 pr-8 text-xl font-medium">Choose widgets</h2>

            <div class="flex">
                <template x-for="slotIndex in [0, 1]" :key="slotIndex">
                    <section
                        class="aspect-square min-w-0 flex-1 rounded-xl border border-foreground/30 p-3"
                        :class="slotIndex === 0 ? 'mr-4' : ''"
                    >
                        <h3
                            class="mb-1 text-center text-lg font-medium"
                            x-text="slotIndex === 0 ? 'Left widget' : 'Right widget'"
                        ></h3>
                        <p
                            class="mb-3 truncate text-center text-sm"
                            x-text="widgetLabel(store.widgets.slots[slotIndex])"
                        ></p>

                        <div class="-m-1 grid grid-cols-2">
                            <template x-for="widget in availableWidgets" :key="widget.id">
                                <button
                                    type="button"
                                    class="m-1 flex min-h-24 min-w-0 flex-col items-center justify-center rounded-lg border p-2 text-center"
                                    :class="store.widgets.slots[slotIndex] === widget.id
                                        ? 'border-foreground bg-foreground text-background'
                                        : 'border-foreground/30 bg-background text-foreground'"
                                    @click="assignWidgetToSlot(slotIndex, widget.id)"
                                >
                                    <template x-if="widget.id === 'artwork'">
                                        <x-heroicon-m-photo class="mb-2 size-8"/>
                                    </template>
                                    <template x-if="widget.id === 'weather'">
                                        <x-heroicon-m-cloud class="mb-2 size-8"/>
                                    </template>
                                    <template x-if="widget.id === 'calendar'">
                                        <x-heroicon-m-calendar-days class="mb-2 size-8"/>
                                    </template>
                                    <span class="truncate" x-text="widget.label"></span>
                                </button>
                            </template>
                        </div>
                    </section>
                </template>
            </div>
        </section>
    </div>
</div>
