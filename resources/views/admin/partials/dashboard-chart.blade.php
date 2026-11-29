@php
    $isCurrency = $chartKey === 'transferredMinor';
    $values = array_column($report['buckets'], $chartKey);
@endphp

<section class="admin-surface p-5 sm:p-6" aria-labelledby="chart-title-{{ $chartKey }}">
    <h2 id="chart-title-{{ $chartKey }}" class="text-lg font-semibold">{{ $chartTitle }}</h2>
    <p class="mt-1 text-sm text-zinc-600">{{ $chartDescription }}</p>

    @if(array_sum($values) > 0)
        <x-dashboard-chart-plot :type="$chartType" :labels="array_column($report['buckets'], 'label')" :values="$values"
            :labelled-by="'chart-title-'.$chartKey" :currency="$isCurrency" class="mt-5" />
        <details id="{{ $chartTable->fragment() }}" class="mt-5 scroll-mt-24 border-t border-zinc-200 pt-2" @if(request()->hasAny([$chartTable->getPageName(), $chartSizeName])) open @endif>
            <summary class="w-fit cursor-pointer py-2 text-sm font-semibold text-brand-700" aria-label="Lihat data {{ strtolower($chartTitle) }}">Lihat Data</summary>
            <table class="mt-2 w-full text-left text-sm">
                <caption class="sr-only">{{ $chartTitle }} (WIB)</caption>
                <thead class="border-b border-zinc-200 text-zinc-600">
                    <tr><th scope="col" class="py-2 font-medium">Periode (WIB)</th><th scope="col" class="py-2 text-right font-medium">{{ $isCurrency ? 'Pencairan' : 'Pemesanan' }}</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach($chartTable as $bucket)
                        <tr>
                            <th scope="row" class="py-2 font-normal">{{ $bucket['label'] }}</th>
                            <td class="py-2 text-right tabular-nums">
                                @if($isCurrency)
                                    <x-price :amount="$bucket[$chartKey] / 100" suffix="" />
                                @else
                                    {{ number_format($bucket[$chartKey], 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <x-list-pagination :paginator="$chartTable" :size-name="$chartSizeName" class="mt-3 border-t border-zinc-200 pt-3" />
        </details>
    @else
        <p class="mt-5 rounded-md bg-zinc-50 p-4 text-sm text-zinc-600">{{ $chartEmpty }}</p>
    @endif
    @isset($chartAction)
        <a href="{{ $chartAction }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-brand-700 hover:underline">
            Riwayat Pencairan <i data-lucide="arrow-right" class="size-4" aria-hidden="true"></i>
        </a>
    @endisset
</section>
