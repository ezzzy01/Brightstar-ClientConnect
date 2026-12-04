{{-- "← Back to interactions": the logic is in app/View/Components/BackLink.php. --}}
<a href="{{ $url }}" class="mb-3 inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
    <x-icon name="arrow-left" class="h-4 w-4" />Back to {{ $label }}
</a>
