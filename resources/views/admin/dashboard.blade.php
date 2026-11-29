@extends('layouts.admin')

@section('title', 'Dasbor Administrator - Pinjemin')

@section('content')
    <section class="page-shell">
        <header class="page-header">
            <div>
                <h1 class="admin-page-title">Dasbor Administrator</h1>
                <p class="mt-2 text-sm text-zinc-600">Pantau aktivitas marketplace, pencairan, dan pekerjaan yang perlu ditangani.</p>
            </div>
            <x-workspace-tabs :action="route('admin.dashboard')" parameter="period" :selected="$report['days']" :options="[7 => '7 hari', 30 => '30 hari', 90 => '90 hari']" label="Periode dasbor" />
        </header>

        <p class="mt-4 text-sm text-zinc-600">
            {{ $report['from']->locale('id')->translatedFormat('d M Y') }} – {{ $report['through']->locale('id')->translatedFormat('d M Y') }} WIB
        </p>
        <dl class="admin-metrics mt-3 sm:grid-cols-4">
            <div><dt>Pemesanan Masuk</dt><dd>{{ number_format($report['bookings'], 0, ',', '.') }}</dd></div>
            <div><dt>Pengguna Baru</dt><dd>{{ number_format($report['users'], 0, ',', '.') }}</dd></div>
            <div><dt>Barang Aktif Saat Ini</dt><dd>{{ number_format($report['activeItems'], 0, ',', '.') }}</dd></div>
            <div><dt>Komisi Tercatat</dt><dd><x-price :amount="$report['commissionMinor'] / 100" suffix="" /></dd></div>
        </dl>

        <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(16rem,22rem)]">
            <section class="admin-surface xl:col-start-2 xl:row-start-1" aria-labelledby="admin-queue-title" data-activity-list>
                <div class="border-b border-zinc-200 p-5">
                    <h2 id="admin-queue-title" class="text-lg font-semibold">Perlu Ditangani</h2>
                    <p class="mt-1 text-sm leading-5 text-zinc-600">{{ $activity['bookingCount'] }} pemesanan · {{ $activity['identityCount'] }} pengajuan identitas</p>
                </div>
                @forelse($activity['tasks'] as $task)
                    <a href="{{ $task['href'] }}" class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3.5 last:border-b-0 hover:bg-brand-50 focus-visible:outline-offset-[-3px]">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">{{ $task['title'] }}</h3>
                            <p class="mt-1 wrap-anywhere text-xs text-zinc-600">{{ $task['context'] }}</p>
                            @if($task['deadline'])
                                <p class="mt-1 text-xs font-medium text-amber-800">Batas {{ $task['deadline']->copy()->timezone(\App\Models\Booking::RentalTimezone)->locale('id')->translatedFormat('d M H:i') }} WIB</p>
                            @endif
                        </div>
                        <i data-lucide="arrow-right" class="size-4 shrink-0 text-brand-700" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="px-5 py-6 text-sm text-zinc-600">Tidak ada tindakan yang perlu diselesaikan saat ini.</p>
                @endforelse
                @if($activity['bookingCount'] + $activity['identityCount'] > count($activity['tasks']))
                    <p class="border-t border-zinc-200 px-5 py-3 text-xs text-zinc-600">Menampilkan {{ count($activity['tasks']) }} tugas prioritas.</p>
                @endif
            </section>

            <div class="min-w-0 xl:col-start-1 xl:row-start-1">
                @include('admin.partials.dashboard-chart', [
                    'chartKey' => 'bookings',
                    'chartTable' => $bookingTable,
                    'chartSizeName' => 'bookings_per_page',
                    'chartTitle' => 'Tren Pemesanan',
                    'chartDescription' => 'Jumlah pengajuan yang masuk berdasarkan tanggal pemesanan.',
                    'chartEmpty' => 'Belum ada pemesanan pada periode ini.',
                    'chartType' => 'line',
                ])
            </div>
        </div>

        <div class="mt-6">
            @include('admin.partials.dashboard-chart', [
                'chartKey' => 'transferredMinor',
                'chartTable' => $transferTable,
                'chartSizeName' => 'transfers_per_page',
                'chartTitle' => 'Pencairan ke Pemilik',
                'chartDescription' => 'Nominal yang sudah ditransfer berdasarkan tanggal transfer.',
                'chartEmpty' => 'Belum ada transfer pencairan pada periode ini.',
                'chartType' => 'bar',
                'chartAction' => route('admin.finance', ['tab' => 'paid']),
            ])
        </div>
    </section>
@endsection

