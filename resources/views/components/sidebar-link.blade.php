{{-- One sidebar link ($link comes from App\View\Components\Sidebar).
     aria-current="page" marks the page you're on: screen readers say "current page",
     and the CSS draws the red bar from the same attribute (.side-link in resources/css/app.css). --}}
@props(['link'])
<a href="{{ route($link['route']) }}" class="side-link" @if (request()->routeIs($link['active'])) aria-current="page" @endif>
    <x-icon :name="$link['icon']" />
    <span>{{ $link['label'] }}</span>
    @if (($link['count'] ?? 0) > 0)
        <span class="side-count {{ ($link['alert'] ?? false) ? 'side-count-alert' : '' }}" title="{{ $link['count'] }} {{ $link['hint'] }}">
            {{ $link['count'] }}<span class="sr-only"> {{ $link['hint'] }}</span>
        </span>
    @endif
</a>
