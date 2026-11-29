@extends('layouts.admin')
@section('title', 'Promo Pinjemin - Administrator')

@section('content')
<section class="page-shell">
    <h1 class="admin-page-title">Promo Pinjemin</h1>
    <p class="mt-2 text-sm text-zinc-600">Diskon sewa 10% untuk penyewa dan pengembalian komisi sewa pertama untuk pemilik. Batas Rp10.000 per manfaat.</p>

    <div class="mt-6 grid items-start gap-4 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="admin-surface p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Jadwal Promo</h2>
            <p class="mt-2 text-sm text-zinc-600">{{ $active ? 'Sedang berlangsung' : ($startsAt ? ($canSchedule ? 'Terjadwal' : 'Sudah berakhir') : 'Belum dijadwalkan') }}</p>
            @if($startsAt)
                <p class="mt-1 text-sm font-medium">{{ $startsAt->format('d/m/Y H:i') }} sampai {{ $endsAt->format('d/m/Y H:i') }} WIB</p>
            @endif
            @if($canSchedule)
                <form method="POST" action="{{ route('admin.launch-promo.update') }}" class="mt-4 grid gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="field-label" for="starts_at">Mulai promo (WIB)</label>
                        <input id="starts_at" name="starts_at" type="datetime-local" required class="input" value="{{ old('starts_at', $startsAt?->format('Y-m-d\TH:i')) }}" aria-describedby="promo-schedule-help @error('starts_at') promo-schedule-error @enderror" @error('starts_at') aria-invalid="true" @enderror>
                        @error('starts_at')<p id="promo-schedule-error" class="field-error">{{ $message }}</p>@enderror
                        <p id="promo-schedule-help" class="field-help">Promo berakhir tujuh hari setelah waktu mulai.</p>
                    </div>
                    <x-button class="w-fit" type="submit">Simpan Jadwal</x-button>
                </form>
            @endif
        </section>
        <section class="admin-surface p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Kuota Promo</h2>
            <dl class="my-3 divide-y divide-zinc-100 text-sm">
                <div class="flex justify-between gap-4 py-2"><dt>Penyewa</dt><dd class="font-semibold tabular-nums">{{ $quota - $renters->total() }} dari {{ $quota }} slot tersisa</dd></div>
                <div class="flex justify-between gap-4 py-2"><dt>Pemilik</dt><dd class="font-semibold tabular-nums">{{ $quota - $owners->total() }} dari {{ $quota }} slot tersisa</dd></div>
            </dl>
            <details class="border-t border-zinc-200 pt-2">
            <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-brand-700">Caption Instagram</summary>
            @if($caption)
                <label for="promo-caption" class="sr-only">Caption dengan jadwal WIB</label>
                <textarea id="promo-caption" readonly rows="7" class="input mt-3 resize-y text-sm">{{ $caption }}</textarea>
            @else
                <p class="mt-2 text-sm text-zinc-600">Simpan jadwal untuk menyiapkan caption dengan tanggal yang sesuai.</p>
            @endif
            </details>
        </section>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="admin-surface p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Klaim Penyewa</h2>
            <ul class="mt-3 divide-y divide-zinc-200">
                @forelse($renters as $renter)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                        <div>
                            <p class="font-medium">{{ $renter->user_name }}</p>
                            @if($renter->booking_code)
                                <a class="text-brand-700 underline" href="{{ route('admin.bookings.show', $renter->booking_code) }}">{{ $renter->booking_code }}</a>
                            @endif
                        </div>
                        <x-price :amount="$renter->promo_discount" suffix="" />
                    </li>
                @empty
                    <li class="py-3 text-sm text-zinc-600">Belum ada penyewa yang menggunakan promo.</li>
                @endforelse
            </ul>
            <x-list-pagination :paginator="$renters" size-name="renters_per_page" class="mt-3" />
        </section>
        <section class="admin-surface p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Klaim Pemilik</h2>
            <p class="mt-2 text-sm text-zinc-600">Catat Story setelah pemilik menyetujui penggunaan foto dan unggahan sudah tayang.</p>
            <ul class="mt-3 divide-y divide-zinc-200">
                @forelse($owners as $owner)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $owner->user_name }}</p>
                            @if($owner->item_slug && $owner->item_active)
                                <a class="text-brand-700 underline" href="{{ route('items.show', $owner->item_slug) }}">{{ $owner->item_name }}</a>
                            @else
                                <p>{{ $owner->item_name ?? 'Barang sudah dihapus' }}</p>
                            @endif
                            @if($owner->booking_code)
                                <p><a class="text-brand-700 underline" href="{{ route('admin.bookings.show', $owner->booking_code) }}">{{ $owner->booking_code }}</a> · Komisi kembali <x-price :amount="$owner->promo_commission_return" suffix="" /></p>
                            @endif
                        </div>
                        @if($owner->story_published_at)
                            <span class="badge bg-emerald-50 text-emerald-700">Story tayang</span>
                        @else
                            <form method="POST" action="{{ route('admin.launch-promo.story', $owner->id) }}">
                                @csrf
                                @method('PATCH')
                                <x-button variant="outline" type="submit">Tandai Story Tayang</x-button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-sm text-zinc-600">Belum ada pemilik yang memperoleh slot.</li>
                @endforelse
            </ul>
            <x-list-pagination :paginator="$owners" size-name="owners_per_page" class="mt-3" />
        </section>
    </div>
</section>
@endsection
