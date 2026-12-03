@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg bg-good-soft px-3 py-2 text-sm font-medium text-good']) }}>
        {{ $status }}
    </div>
@endif
