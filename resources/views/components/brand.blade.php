{{-- Brightstar logo | ClientConnect. Logo files in public/img/brand (Brightstar's own logo, see README).
     on-dark: always use the white-text logo (for dark panels). Otherwise it follows light / dark mode. --}}
@props(['onDark' => false, 'size' => 'md', 'compact' => false])
{{-- compact: hide the divider + name on medium screens (top bar), show from 1280px --}}
@php($h = $size === 'lg' ? 'h-11' : 'h-8')
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    @if ($onDark)
        <img src="/img/brand/brightstar-logo-dark.svg" alt="Brightstar" class="{{ $h }} w-auto" width="83" height="32">
    @else
        <img src="/img/brand/brightstar-logo.svg" alt="Brightstar" class="{{ $h }} w-auto dark:hidden" width="83" height="32">
        <img src="/img/brand/brightstar-logo-dark.svg" alt="" class="{{ $h }} w-auto hidden dark:block" width="83" height="32">
    @endif
    <span class="{{ $compact ? 'hidden xl:block' : '' }} {{ $size === 'lg' ? 'h-8' : 'h-6' }} w-px {{ $onDark ? 'bg-white/25' : 'bg-line-strong' }}" aria-hidden="true"></span>
    <span class="{{ $compact ? 'hidden xl:inline' : '' }} {{ $size === 'lg' ? 'text-xl' : 'text-base' }} font-bold tracking-tight {{ $onDark ? 'text-white' : 'text-ink' }}">ClientConnect</span>
</span>
