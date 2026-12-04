{{-- Screen colours: light / dark / same as the computer, inside the account menu (layouts/topbar), in words
     rather than a mystery icon in the top bar. Saved in this browser (localStorage); resources/js/theme.js applies it. --}}
<div x-data="themeSwitch" role="group" aria-labelledby="theme-label" class="border-t border-line py-1">
    <p id="theme-label" class="px-4 pb-1 pt-2 text-xs font-semibold text-muted">Screen colours</p>
    @foreach (['light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark'], 'auto' => ['theme-auto', 'Same as my computer']] as $value => [$icon, $text])
        <button type="button" role="menuitemradio" :aria-checked="(choice === '{{ $value }}').toString()" @click="choose('{{ $value }}')"
                class="flex w-full items-center gap-2.5 px-4 py-2 text-start text-sm text-ink transition hover:bg-tint focus:bg-tint focus:outline-none">
            <x-icon :name="$icon" class="h-4 w-4 text-muted" />
            {{ $text }}
            <span x-show="choice === '{{ $value }}'" class="ms-auto text-brand-text" style="display: none;"><x-icon name="check" class="h-4 w-4" /></span>
        </button>
    @endforeach
</div>
