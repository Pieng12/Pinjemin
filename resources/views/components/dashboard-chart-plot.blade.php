@props(['type', 'labels', 'values', 'labelledBy', 'currency' => false])

<div {{ $attributes->class(['relative h-56 min-w-0 overflow-hidden sm:h-64']) }} hidden
    data-dashboard-chart-plot="{{ $type }}"
    data-dashboard-chart-currency="{{ $currency ? 'true' : 'false' }}"
    data-dashboard-chart-labels="{{ \Illuminate\Support\Js::encode($labels) }}"
    data-dashboard-chart-values="{{ \Illuminate\Support\Js::encode($values) }}">
    <canvas class="absolute inset-0 max-h-full max-w-full" role="img" aria-labelledby="{{ $labelledBy }}"></canvas>
</div>

@pushOnce('scripts', 'dashboard-charts')
    @vite('resources/js/dashboard-charts.js')
@endPushOnce
