@php
    $isCurrency = $metric === 'transferredCents';
    $values = array_column($report['periods'], $metric);
    $peak = max($values);
    $interval = (int) $report['periods'][0]['from']->diffInDays($report['periods'][0]['through']) + 1;
@endphp

<article class="card card-pad min-w-0" aria-labelledby="{{ $id }}">
    <h3 id="{{ $id }}" class="text-lg font-semibold text-zinc-950">{{ $title }}</h3>
    <p class="mt-1 text-sm leading-6 text-zinc-600">{{ $description }}</p>

    @if ($peak > 0)
        @php
            $labels = array_map(function (array $period): string {
                $start = $period['from']->locale('id')->translatedFormat('j M');

                return $period['from']->eq($period['through'])
                    ? $start
                    : $start.' – '.$period['through']->locale('id')->translatedFormat('j M');
            }, $report['periods']);
        @endphp
        <div class="mt-5 flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-xs text-zinc-600">
            <span>{{ $interval === 1 ? 'Per hari' : 'Per '.$interval.' hari' }}</span>
            <span>Nilai tertinggi <strong class="text-zinc-950 tabular-nums">@if ($isCurrency)<x-price :amount="$peak / 100" suffix="" />@else{{ number_format($peak, 0, ',', '.') }}@endif</strong></span>
        </div>
        <x-dashboard-chart-plot :type="$isCurrency ? 'bar' : 'line'" :labels="$labels" :values="$values"
            :labelled-by="$id" :currency="$isCurrency" class="mt-3" />
        <details class="group mt-3 border-t border-zinc-200">
            <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-2 text-sm font-semibold text-brand-800">
                Lihat data per interval
                <i data-lucide="chevron-down" class="size-4 group-open:rotate-180 motion-safe:transition-transform" aria-hidden="true"></i>
            </summary>
            <table class="w-full text-sm">
                <caption class="sr-only">{{ $title }} per interval</caption>
                <thead><tr class="border-b border-zinc-200 text-zinc-600"><th scope="col" class="py-2 text-left font-medium">Tanggal</th><th scope="col" class="py-2 text-right font-medium">{{ $isCurrency ? 'Dana ditransfer' : 'Pengajuan' }}</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($values as $index => $value)
                        <tr>
                            <th scope="row" class="py-2 pe-2 text-left font-medium text-zinc-700">{{ $labels[$index] }}</th>
                            <td class="py-2 text-right text-zinc-950 tabular-nums">
                                @if ($isCurrency) <x-price :amount="$value / 100" suffix="" />
                                @else {{ number_format($value, 0, ',', '.') }} @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @else
        <p class="mt-5 rounded-md bg-zinc-50 p-4 text-sm text-zinc-600">{{ $emptyText }}</p>
    @endif

    @if ($isCurrency)
        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-t border-zinc-100 pt-3 text-sm">
            <p class="text-zinc-600">Komisi pada transfer <x-price :amount="$report['commissionCents'] / 100" suffix="" class="font-semibold text-zinc-950" /></p>
            <a href="{{ route('owner.payouts') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-800 hover:underline">Lihat Pencairan</a>
        </div>
    @endif
</article>
