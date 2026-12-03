{{-- Light / dark / auto. Saved in this browser (localStorage); resources/js/theme.js applies it. --}}
<div x-data="themeSwitch" class="relative" @click.outside="open = false" @keydown.escape.stop="open = false">
    <button type="button" @click="open = ! open" class="icon-btn" aria-haspopup="menu" :aria-expanded="open.toString()" title="Colour theme">
        <span class="sr-only">Colour theme</span>
        <span x-show="choice === 'auto'"><x-icon name="theme-auto" /></span>
        <span x-show="choice === 'light'" style="display: none;"><x-icon name="sun" /></span>
        <span x-show="choice === 'dark'" style="display: none;"><x-icon name="moon" /></span>
    </button>

    <div x-show="open" x-transition.origin.top.right role="menu" aria-label="Colour theme"
         class="absolute end-0 z-50 mt-2 w-60 rounded-lg bg-surface py-1 shadow-lg ring-1 ring-line" style="display: none;">
        @foreach (['auto' => ['theme-auto', 'Auto: same as computer'], 'light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark']] as $value => [$icon, $text])
            <button type="button" role="menuitemradio" :aria-checked="(choice === '{{ $value }}').toString()" @click="choose('{{ $value }}')"
                    class="flex w-full items-center gap-2.5 px-3 py-2 text-start text-sm text-ink transition hover:bg-tint focus:bg-tint focus:outline-none">
                <x-icon :name="$icon" class="h-4 w-4 text-muted" />
                {{ $text }}
                <span x-show="choice === '{{ $value }}'" class="ms-auto text-brand-text"><x-icon name="check" class="h-4 w-4" /></span>
            </button>
        @endforeach
    </div>
</div>
