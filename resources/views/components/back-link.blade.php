{{-- The ← button left of a page title (Shopify-style). When to show it and where it goes are decided in
     app/View/Components/BackLink.php. It is only an arrow, so aria-label gives screen readers its words
     and title shows them on hover.
     data-back: resources/js/back.js steps back in the browser's history instead, so you land at the same
     scroll position; without JavaScript it is an ordinary link to the same page. --}}
<a href="{{ $url }}" data-back aria-label="Back to {{ $label }}" title="Back to {{ $label }}"
   class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-muted shadow-sm transition hover:bg-tint hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
    <x-icon name="arrow-left" class="h-5 w-5" />
</a>
