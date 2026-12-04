{{-- "← Back to interactions": a real button with words, above the page title, on every page that sits
     inside another. Many people don't know the browser's own Back button, so the page has its own.
     Where it goes is decided in app/View/Components/BackLink.php.
     data-back: resources/js/back.js steps back in the browser's history instead, so you land at the same
     scroll position; without JavaScript it is an ordinary link to the same page. --}}
<a href="{{ $url }}" data-back class="btn btn-secondary mb-4 !px-3">
    <x-icon name="arrow-left" class="h-5 w-5" />Back to {{ $label }}</a>
