@props([
    'options' => [],
    'wireModel',
    'id' => null,
])

<div
    x-data="{
        open: false,
        activeIndex: 0,
        value: $wire.entangle(@js($wireModel)).live,
        options: @js($options),
        get selectedOption() {
            return this.options.find((option) => option.value === this.value) ?? this.options[0];
        },
        openMenu() {
            this.activeIndex = Math.max(0, this.options.findIndex((option) => option.value === this.value));
            this.open = true;
        },
        selectOption(index) {
            this.value = this.options[index].value;
            this.activeIndex = index;
            this.open = false;
        },
        moveActive(direction) {
            this.open = true;
            this.activeIndex = Math.min(
                this.options.length - 1,
                Math.max(0, this.activeIndex + direction),
            );
        },
    }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    class="relative"
>
    <button
        type="button"
        @if ($id) id="{{ $id }}" @endif
        class="relative block h-10 w-full rounded-lg border border-stone-300 bg-white pl-3 pr-10 text-left text-sm text-slate-900 outline-none transition hover:border-stone-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10"
        x-on:click="open ? open = false : openMenu()"
        x-on:keydown.arrow-down.prevent="moveActive(1)"
        x-on:keydown.arrow-up.prevent="moveActive(-1)"
        x-on:keydown.enter.prevent="open ? selectOption(activeIndex) : openMenu()"
        x-on:keydown.space.prevent="open ? selectOption(activeIndex) : openMenu()"
        :aria-expanded="open"
        aria-haspopup="listbox"
    >
        <span class="block truncate leading-10" x-text="selectedOption.label"></span>
        <x-ui.icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 transition-transform" ::class="{ 'rotate-180': open }" />
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top
        class="absolute z-30 mt-1.5 max-h-64 w-full overflow-y-auto rounded-lg border border-stone-200 bg-white p-1.5 shadow-lg"
        role="listbox"
    >
        <template x-for="(option, index) in options" :key="option.value">
            <button
                type="button"
                class="flex w-full items-center justify-between gap-3 rounded-md px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800"
                :class="{ 'bg-emerald-50 text-emerald-800': index === activeIndex }"
                role="option"
                :aria-selected="option.value === value"
                x-on:click="selectOption(index)"
                x-on:mouseenter="activeIndex = index"
                x-on:keydown.arrow-down.prevent="moveActive(1)"
                x-on:keydown.arrow-up.prevent="moveActive(-1)"
                x-on:keydown.enter.prevent="selectOption(index)"
            >
                <span x-text="option.label"></span>
                <x-ui.icon name="check" class="h-4 w-4 shrink-0 text-emerald-700" x-show="option.value === value" />
            </button>
        </template>
    </div>
</div>
