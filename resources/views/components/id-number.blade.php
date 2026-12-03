@props(['customer'])
{{--
    A customer's IC or passport number. Admins (gate view-sensitive-data) see it in full; everyone
    else sees only the last 4 characters. Screen readers hear "hidden, ends in 5678", not a row of dots.
--}}
@if (blank($customer->id_number))
    —
@else
    @can('view-sensitive-data')
        <span class="tabular-nums">{{ $customer->id_number }}</span>
    @else
        @php($masked = $customer->maskedIdNumber())
        <span class="tabular-nums" aria-hidden="true" title="Only an admin can see the full ID number">{{ $masked }}</span>
        <span class="sr-only">Hidden, ends in {{ preg_replace('/[^A-Za-z0-9]/', '', $masked) }}</span>
    @endcan
@endif
