@props(['active'])

@php
// Active page: Brightstar blue underline. Others: muted until hovered.
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-brand text-sm font-semibold leading-5 text-ink focus:outline-none focus-visible:text-brand-text transition'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-muted hover:text-ink hover:border-line-strong focus:outline-none focus-visible:text-ink focus-visible:border-line-strong transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
