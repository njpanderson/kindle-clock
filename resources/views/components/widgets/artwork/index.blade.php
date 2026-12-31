<div
    x-data="{ size: widgetSize }"
    :data-size="size"
    class="flex h-full items-center justify-center"
>
    <div class="grid grid-rows-[1fr_max-content] w-full h-full">
        <span
            style="background-image: url('/images/{{ $potd['src'] }}')"
            class="block w-full h-full rounded-lg overflow-hidden bg-contain bg-no-repeat bg-eink-gray-300 bg-center"
        ></span>

        @if ($potd['title'] || $potd['artist'] || $potd['year'])
            <p
                class="mt-2 leading-5"
                :class="{ 'text-sm leading-4': size === 'medium', 'text-xs leading-3': size === 'small' }"
            >
                @if ($potd['title'])
                    <b>{{ $potd['title'] }}</b>
                @endif
                @if ($potd['artist'] || $potd['year'])
                    @if ($potd['title'])
                        <br>
                    @endif
                    <i>{{ $potd['artist'] }}@if ($potd['artist'] && $potd['year']) — @endif{{ $potd['year'] }}</i>
                @endif
            </p>
        @endif
    </div>
</div>
