@extends('layouts.admin')
@section('title', 'Keuangan & Pencairan - Pinjemin')
@section('content')
<section class="page-shell">
    <div class="page-header"><div><h1 class="admin-page-title">Keuangan &amp; Pencairan</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600">Periksa mutasi rekening sebelum memverifikasi pembayaran. Pencairan manual tersedia setelah pengembalian terkonfirmasi.</p></div><x-button :href="route('admin.payment-methods.index')" variant="outline">Rekening Pinjemin</x-button></div>
    <dl class="admin-metrics mt-6 xl:grid-cols-5">
        @foreach(['Dana Masuk Terverifikasi' => $received, 'Dana Masih Ditahan' => $held, 'Ditransfer ke Pemilik' => $paid, 'Pengembalian Dana Tercatat' => $refunded, 'Komisi Tercatat' => $commission] as $label => $value)
            <div class="last:col-span-2 xl:last:col-span-1"><dt>{{ $label }}</dt><dd><x-price :amount="$value" suffix="" /></dd></div>
        @endforeach
    </dl>
    @if($fundedDiscounts > 0)
        <p class="mt-3 text-sm text-zinc-700">Subsidi diskon pada pencairan yang sudah ditransfer <strong><x-price :amount="$fundedDiscounts" suffix="" /></strong>.</p>
    @endif
    <p class="mt-3 text-xs leading-5 text-zinc-500">Ringkasan berdasarkan catatan pemesanan baru melalui Pinjemin, bukan saldo bank langsung. Dana ditahan mencakup DP, kewajiban pengembalian dana, hak pemilik, dan komisi yang belum dicairkan. Komisi ditampilkan sebelum biaya operasional.</p>
    <x-workspace-tabs class="mt-6" :action="route('admin.finance')" parameter="tab" :selected="$tab" label="Filter keuangan"
        :options="['all' => 'Semua', 'review' => 'Periksa Bukti', 'refund' => 'Pengembalian Dana', 'ready' => 'Siap Dicairkan', 'hold' => 'Ditahan / Diproses', 'paid' => 'Sudah Ditransfer']"
        :query="\App\ListPageSize::query($bookings->perPage())" />
    <div @class(['mt-4', 'admin-surface divide-y divide-zinc-200' => $bookings->isNotEmpty()])>
        @forelse($bookings as $booking)
            <article class="flex flex-wrap items-center justify-between gap-4 p-5">
                <div class="min-w-0">
                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-brand">{{ $booking->booking_code }}</a>
                    <p class="mt-1 break-words text-sm">{{ $booking->item->name }} / {{ $booking->item->user->name }}</p>
                    <dl class="mt-3 flex flex-wrap gap-x-4 gap-y-2">
                        <div>
                            <dt class="mb-1 text-xs text-zinc-600">Pemesanan</dt>
                            <dd><x-booking-status-badge :status="$booking->effectiveStatus()" /></dd>
                        </div>
                        <div>
                            <dt class="mb-1 text-xs text-zinc-600">Pencairan</dt>
                            <dd><span class="badge bg-zinc-100 text-zinc-700">{{ $booking->payout->statusLabel() }}</span></dd>
                        </div>
                    </dl>
                    @if($booking->refund_status === 'pending' && !$booking->refund_destination)
                        <p class="mt-2 text-sm text-amber-800">Menunggu rekening tujuan pengembalian dana dari penyewa.</p>
                    @elseif($booking->payout->status === 'on_hold')
                        <p class="mt-2 wrap-anywhere text-sm text-amber-800">{{ $booking->payout->hold_reason ?: 'Menunggu penyelesaian pemeriksaan.' }}</p>
                    @endif
                </div>
                <div class="text-sm tabular-nums sm:text-right"><p>Hak pemilik <strong><x-price :amount="$booking->payout->amount" suffix="" /></strong></p><p class="mt-1 text-zinc-600">Komisi <x-price :amount="$booking->payout->commission_amount" suffix="" /></p><x-button :href="route('admin.bookings.show', $booking)" variant="outline" class="mt-3">Periksa Pemesanan</x-button></div>
            </article>
        @empty
            <x-empty-state :show-mark="false" title="Tidak ada transaksi pada filter ini" description="Pilih filter lain untuk memeriksa transaksi yang tersedia." action-label="Lihat semua transaksi" :action-url="route('admin.finance')" />
        @endforelse
    </div>
    <x-list-pagination :paginator="$bookings" class="mt-6" />
</section>
@endsection
