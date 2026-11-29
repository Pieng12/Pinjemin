@extends('layouts.admin')

@section('title', 'Pemesanan - Administrator Pinjemin')

@section('content')
    <section class="page-shell">
        <div class="page-header">
            <div>
                <h1 class="admin-page-title">Pemesanan</h1>
                <p class="mt-2 text-zinc-600">Daftar pemesanan dari seluruh pengguna Pinjemin.</p>
            </div>
        </div>

        @php
            $filterSelects = ['status' => ['label' => 'Status', 'all' => 'Semua status', 'options' => $statuses]];
        @endphp
        <x-list-filters :action="route('admin.bookings.index')" :filters="$filters" search-label="Cari pemesanan" placeholder="Kode, barang, pemilik, atau penyewa" :selects="$filterSelects" />
        <x-list-results :results="$bookings" :total-count="$totalCount" :filters="$filters" :selects="$filterSelects" :action="route('admin.bookings.index')" empty-title="Belum ada pemesanan" empty-description="Pemesanan pengguna akan tampil di sini." />

        @if ($bookings->isNotEmpty())
            <div class="@container mt-4 table-shell">
                <div class="hidden overflow-x-auto @min-[56rem]:block">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-4 py-3">Pemesanan</th>
                                <th class="px-4 py-3">Penyewa dan pemilik</th>
                                <th class="px-4 py-3">Periode sewa</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="min-w-44 px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200">
                            @foreach ($bookings as $booking)
                                <tr class="table-row">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <x-item-image :item="$booking->item" class="h-14 max-w-20" />
                                            <div class="min-w-0">
                                                <p class="wrap-anywhere font-medium text-zinc-950">{{ $booking->item->name }}</p>
                                                <p class="mt-1 wrap-anywhere text-xs text-zinc-600">{{ $booking->booking_code }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="wrap-anywhere"><span class="sr-only">Penyewa</span>{{ $booking->renter->name }}</p>
                                        <p class="mt-1 wrap-anywhere text-xs text-zinc-600">Pemilik {{ $booking->item->user->name }}</p>
                                    </td>
                                    <td class="min-w-28 px-4 py-3">
                                        <p>{{ $booking->start_date->locale('id')->translatedFormat('d M Y') }} – {{ $booking->end_date->locale('id')->translatedFormat('d M Y') }}</p>
                                        <p class="mt-1 text-xs text-zinc-600">{{ $booking->quantity }} unit</p>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        <x-price :amount="$booking->total_amount" suffix="" />
                                        @if($booking->accepted_at || $booking->payments->isNotEmpty())
                                            <p class="mt-1 text-xs text-zinc-600">Terverifikasi <x-price :amount="$booking->verifiedAmount()" suffix="" /><br>Sisa <x-price :amount="$booking->remainingAmount()" suffix="" /></p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center"><x-booking-status-badge :status="$booking->status" :booking="$booking" /></td>
                                    <td class="px-4 py-3 text-right"><x-button href="{{ route('admin.bookings.show', $booking) }}" variant="outline">Detail</x-button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="divide-y divide-zinc-200 @min-[56rem]:hidden">
                    @foreach ($bookings as $booking)
                        <article class="space-y-4 p-4">
                            <div class="flex items-start gap-3">
                                <x-item-image :item="$booking->item" class="h-20 max-w-24 shrink-0" />
                                <div class="min-w-0 space-y-2">
                                    <p class="break-all text-xs font-semibold text-zinc-500">{{ $booking->booking_code }}</p>
                                    <h2 class="break-words font-semibold text-zinc-950">{{ $booking->item->name }}</h2>
                                    <x-booking-status-badge :status="$booking->status" :booking="$booking" />
                                </div>
                            </div>
                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div class="min-w-0"><dt class="text-zinc-500">Pemilik</dt><dd class="break-words text-zinc-700">{{ $booking->item->user->name }}</dd></div>
                                <div class="min-w-0"><dt class="text-zinc-500">Penyewa</dt><dd class="break-words text-zinc-700">{{ $booking->renter->name }}</dd></div>
                                <div class="col-span-2"><dt class="text-zinc-500">Tanggal</dt><dd class="text-zinc-700">{{ $booking->start_date->format('d M Y') }} - {{ $booking->end_date->format('d M Y') }}</dd></div>
                                <div><dt class="text-zinc-500">Jumlah</dt><dd class="text-zinc-700">{{ $booking->quantity }} unit</dd></div>
                                <div><dt class="text-zinc-500">Total</dt><dd><x-price :amount="$booking->total_amount" suffix="" /></dd></div>
                            </dl>
                            @if ($booking->accepted_at || $booking->payments->isNotEmpty())
                                <p class="text-xs text-zinc-500">Terverifikasi <x-price :amount="$booking->verifiedAmount()" suffix="" /> / sisa <x-price :amount="$booking->remainingAmount()" suffix="" /></p>
                            @endif
                            <x-button :href="route('admin.bookings.show', $booking)" variant="outline">Detail</x-button>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif

        <x-list-pagination :paginator="$bookings" class="mt-6" />
    </section>
@endsection
