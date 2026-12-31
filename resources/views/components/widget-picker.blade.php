<div
    x-show="widgetPickerOpen"
    x-transition.opacity
    @click.self="closeWidgetPicker"
    @keyup.escape.window="closeWidgetPicker"
    class="absolute inset-0 z-40 flex items-center justify-center bg-foreground/60 p-5"
    role="dialog"
    aria-modal="true"
    aria-labelledby="widget-picker-title"
>
    <div class="relative w-full max-w-5xl">
        <button
            type="button"
            class="absolute -right-3 -top-3 z-10 flex size-9 items-center justify-center rounded-full border border-foreground bg-background text-foreground"
            aria-label="Close widget picker"
            title="Close"
            @click="closeWidgetPicker"
        >
            <x-heroicon-o-x-mark class="size-5"/>
        </button>

        <section class="max-h-[calc(100vh-2.5rem)] overflow-auto rounded-xl border border-foreground bg-background p-5 text-foreground">
            <h2 id="widget-picker-title" class="mb-4 pr-8 text-xl font-medium">Choose widgets</h2>

            <div class="flex">
                <template x-for="slotIndex in [0, 1]" :key="slotIndex">
                    <section
                        class="flex min-w-0 flex-1 flex-col rounded-xl border border-panel-border p-3"
                        :class="{
                            'ml-4': slotIndex > 0
                        }"
                    >
                        {{-- <h3 class="text-center text-lg font-medium" x-text="slotIndex === 0 ? 'Left column' : 'Right column'"></h3>
                        <p class="mb-3 text-center text-sm text-foreground-muted">
                            <span x-text="columnSizeUsed(slotIndex)"></span>/3 height units used
                        </p> --}}

                        <div class="space-y-2">
                            <template x-for="placement in store.widgets.layout[slotIndex]" :key="placement.id">
                                <article class="rounded-lg border border-panel-border p-2">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <span class="truncate font-medium" x-text="widgetLabel(placement.id)"></span>
                                        <button
                                            type="button"
                                            class="shrink-0 rounded border border-panel-border px-2 py-1 text-sm"
                                            :aria-label="`Remove ${widgetLabel(placement.id)} from this column`"
                                            @click="removeWidgetFromColumn(slotIndex, placement.id)"
                                        >
                                            Remove
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-3 gap-1">
                                        <template x-for="sizeOption in widgetSizeOptions" :key="sizeOption.value">
                                            <button
                                                type="button"
                                                class="rounded border px-1 py-1 text-sm"
                                                :class="!canPlaceWidget(slotIndex, placement.id, sizeOption.value)
                                                    ? 'cursor-not-allowed opacity-40'
                                                    : (placement.size === sizeOption.value
                                                        ? 'border-foreground bg-foreground text-background'
                                                        : 'border-panel-border bg-background text-foreground')"
                                                :disabled="!canPlaceWidget(slotIndex, placement.id, sizeOption.value)"
                                                :aria-pressed="placement.size === sizeOption.value"
                                                @click="resizeWidget(slotIndex, placement.id, sizeOption.value)"
                                                x-text="sizeOption.label"
                                            ></button>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>

                        <div class="mt-4 border-t border-panel-divider pt-3">
                            <h4 class="mb-2 font-medium">Add a widget</h4>
                            <p
                                x-show="widgetsForColumn(slotIndex).length === 0"
                                class="text-sm text-foreground-muted"
                            >
                                All available widgets are already placed.
                            </p>
                            <div class="space-y-2">
                                <template x-for="widget in widgetsForColumn(slotIndex)" :key="widget.id">
                                    <article class="rounded-lg border border-panel-border p-2">
                                        <div class="mb-2 flex items-center gap-2">
                                            <template x-if="widget.id === 'artwork'">
                                                <x-heroicon-m-photo class="size-5 shrink-0"/>
                                            </template>
                                            <template x-if="widget.id === 'weather'">
                                                <x-heroicon-m-cloud class="size-5 shrink-0"/>
                                            </template>
                                            <template x-if="widget.id === 'calendar'">
                                                <x-heroicon-m-calendar-days class="size-5 shrink-0"/>
                                            </template>
                                            <span class="truncate font-medium" x-text="widget.label"></span>
                                            <span
                                                x-show="isWidgetInOtherColumn(widget.id, slotIndex)"
                                                class="ml-auto shrink-0 text-xs text-foreground-muted"
                                            >
                                                Move from other column
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-3 gap-1">
                                            <template x-for="sizeOption in widgetSizeOptions" :key="sizeOption.value">
                                                <button
                                                    type="button"
                                                    class="rounded border border-panel-border px-1 py-1 text-sm"
                                                    :disabled="!canPlaceWidget(slotIndex, widget.id, sizeOption.value)"
                                                    :class="canPlaceWidget(slotIndex, widget.id, sizeOption.value)
                                                        ? 'bg-background text-foreground'
                                                        : 'cursor-not-allowed opacity-40'"
                                                    :aria-label="`${isWidgetInOtherColumn(widget.id, slotIndex) ? 'Move' : 'Add'} ${widget.label} as ${sizeOption.label.toLowerCase()}`"
                                                    @click="placeWidget(slotIndex, widget.id, sizeOption.value)"
                                                    x-text="sizeOption.label"
                                                ></button>
                                            </template>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>
                    </section>
                </template>
            </div>
        </section>
    </div>
</div>
