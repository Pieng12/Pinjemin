@extends('layouts.app')

@section('title', 'Ringkasan Akun - Pinjemin')

@section('content')
    <section class="account-shell">
        <x-account-navigation />
        <h1 class="admin-page-title">Ringkasan Akun</h1>
        <p class="mt-2 text-zinc-600">Pilih area kerja sesuai aktivitas yang ingin Anda lakukan.</p>

        <x-activity-list :activity="$activity" />
        <div class="mt-8 grid gap-5 md:grid-cols-2">
            <a href="{{ route('my-bookings.index') }}" class="admin-surface p-5 transition-colors hover:border-brand-300 sm:p-6">
                <p class="text-sm font-semibold text-blue-700">Sebagai Penyewa</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight text-zinc-950">Penyewaan Saya</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-600">Pantau permintaan dan riwayat penyewaan barang Anda.</p>
                <p class="mt-6 text-sm font-semibold text-zinc-950">{{ $rentalBookingsCount }} pemesanan tercatat</p>
            </a>

            <a href="{{ route('owner.dashboard') }}" class="admin-surface p-5 transition-colors hover:border-brand-300 sm:p-6">
                <p class="text-sm font-semibold text-blue-700">Sebagai Pemilik</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight text-zinc-950">Dasbor Pemilik</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-600">Kelola barang dan permintaan sewa dari ruang kerja khusus pemilik.</p>
                <p class="mt-6 text-sm font-semibold text-zinc-950">{{ $activeItemsCount }} barang aktif / {{ $activity['ownerCount'] }} perlu tindakan</p>
            </a>
        </div>
    </section>
@endsection
