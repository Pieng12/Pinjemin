@extends('layouts.admin')

@section('title', 'Detail Pemesanan - Administrator Pinjemin')

@section('content')
    <section class="page-shell">
        <x-breadcrumb :items="[
            'Administrator' => route('admin.dashboard'),
            'Pemesanan' => route('admin.bookings.index'),
            'Detail' => null,
        ]" />

        <div class="page-header mt-6">
            <div>
                <x-booking-status-badge :status="$booking->status" :booking="$booking" />
                <h1 class="admin-page-title mt-3 wrap-anywhere">Pemesanan #{{ $booking->booking_code }}</h1>
                <p class="mt-2 text-zinc-600">{{ $booking->item->name }} / {{ $booking->created_at->copy()->timezone(\App\Models\Booking::RentalTimezone)->format('d M Y H:i') }} WIB</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('admin.bookings.index') }}" variant="outline">Kembali ke Daftar</x-button>
            </div>
        </div>

        <x-booking-next-action :action="$nextAction" />
        <div class="admin-surface mt-6 grid divide-y divide-zinc-200 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
            <div class="min-w-0 p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-zinc-950">Barang dan Pihak Terkait</h2>
                <div class="mt-4 flex gap-4">
                    <x-item-image :item="$booking->item" class="h-28 max-w-36" />
                    <div>
                        <p class="font-semibold text-zinc-950">{{ $booking->item->name }}</p>
                        <p class="mt-1 text-sm text-zinc-600">{{ $booking->item->category->name }} / {{ $booking->item->city }}</p>
                    </div>
                </div>
                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium text-zinc-500">Pemilik</dt><dd class="mt-1 text-zinc-950">{{ $booking->item->user->name }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Penyewa</dt><dd class="mt-1 text-zinc-950">{{ $booking->renter->name }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Email pemilik</dt><dd class="mt-1 break-all text-zinc-950">{{ $booking->item->user->email }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Email penyewa</dt><dd class="mt-1 break-all text-zinc-950">{{ $booking->renter->email }}</dd></div>
                </dl>
            </div>

            <div class="min-w-0 p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-zinc-950">Rincian Pemesanan</h2>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium text-zinc-500">Tanggal mulai</dt><dd class="mt-1 text-zinc-950">{{ $booking->start_date->format('d M Y') }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Tanggal Pengembalian</dt><dd class="mt-1 text-zinc-950">{{ $booking->end_date->format('d M Y') }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Durasi</dt><dd class="mt-1 text-zinc-950">{{ $booking->rental_days }} hari</dd></div>
                    <div><dt class="font-medium text-zinc-500">Jumlah</dt><dd class="mt-1 text-zinc-950">{{ $booking->quantity }} unit</dd></div>
                    <div><dt class="font-medium text-zinc-500">Subtotal</dt><dd class="mt-1 text-zinc-950"><x-price :amount="$booking->subtotal" suffix="" /></dd></div>
                    @if($booking->promo_discount > 0)
                        <div><dt class="font-medium text-zinc-500">Diskon promo</dt><dd class="mt-1 font-semibold text-brand-700">−<x-price :amount="$booking->promo_discount" suffix="" /></dd></div>
                    @endif
                    <div><dt class="font-medium text-zinc-500">Uang muka (DP)</dt><dd class="mt-1 text-zinc-950"><x-price :amount="$booking->deposit_amount" suffix="" /></dd></div>
                    <div><dt class="font-medium text-zinc-500">Total</dt><dd class="mt-1 font-bold text-blue-700"><x-price :amount="$booking->total_amount" suffix="" /></dd></div>
                    <div><dt class="font-medium text-zinc-500">Biaya Pengiriman</dt><dd class="mt-1"><x-price :amount="$booking->delivery_fee" suffix="" /></dd></div>
                    <div><dt class="font-medium text-zinc-500">Status</dt><dd class="mt-1"><x-booking-status-badge :status="$booking->status" :booking="$booking" /></dd></div>
                </dl>
                @include('bookings.partials.fulfillment', ['booking' => $booking, 'showPickup' => true])
            </div>
        </div>
        @include('bookings.partials.payment', ['booking' => $booking, 'viewer' => 'admin'])
        @include('bookings.partials.payout', ['booking' => $booking, 'viewer' => 'admin'])
        @include('bookings.partials.inspections', ['booking' => $booking])
        @canany(['downloadInvoice', 'downloadPaymentReceipt'], $booking)
            <section class="mt-6 border-t border-zinc-200 pt-4" aria-labelledby="admin-booking-documents">
                <h2 id="admin-booking-documents" class="text-sm font-semibold">Dokumen Pemesanan</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @can('downloadInvoice', $booking)<x-button :href="route('bookings.invoice', $booking)" variant="outline">Unduh Tagihan</x-button>@endcan
                    @can('downloadPaymentReceipt', $booking)<x-button :href="route('bookings.payment-receipt', $booking)" variant="outline">Unduh Konfirmasi Pembayaran</x-button>@endcan
                </div>
            </section>
        @endcanany
    </section>
@endsection
