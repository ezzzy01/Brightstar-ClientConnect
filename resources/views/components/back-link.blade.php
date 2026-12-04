{{-- "← Back to interactions": when to show it is decided in app/View/Components/BackLink.php.
     data-back: resources/js/back.js goes back in the browser's history instead, so you land at the same
     scroll position; without JavaScript it is an ordinary link to the same page. --}}
<a href="{{ $url }}" data-back class="mb-3 inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
    <x-icon name="arrow-left" class="h-4 w-4" />Back to {{ $label }}
</a>
