{{-- Tombol ganti mode terang/gelap. Memakai $store.theme dari BlatUI (resources/js/blatui-core.js). --}}
<x-ui.button
    type="button"
    variant="outline"
    size="icon"
    x-data
    x-on:click="$store.theme.toggle()"
    x-bind:aria-label="$store.theme.isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
    x-bind:title="$store.theme.isDark ? 'Mode terang' : 'Mode gelap'"
    aria-label="Ganti mode tampilan"
    {{ $attributes }}
>
    <x-lucide-moon class="size-4 dark:hidden" />
    <x-lucide-sun class="hidden size-4 dark:block" />
</x-ui.button>
