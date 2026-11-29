@extends('layouts.admin')

@section('title', 'Detail Barang - Administrator Pinjemin')

@section('content')
    <section class="page-shell">
        <x-breadcrumb :items="[
            'Administrator' => route('admin.dashboard'),
            'Barang' => route('admin.items.index'),
            'Detail' => null,
        ]" />

        <div class="page-header mt-6">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :item="$item" />
                    <x-condition-badge :condition="$item->condition" />
                </div>
                <h1 class="admin-page-title mt-3 wrap-anywhere">{{ $item->name }}</h1>
                <p class="mt-2 text-zinc-600">{{ $item->category->name }} / Pemilik: {{ $item->user->name }}</p>
            </div>
            @if ($item->is_active)
                <form
                    method="POST"
                    action="{{ route('admin.items.deactivate', $item) }}"
                    data-confirm
                    data-confirm-title="Nonaktifkan barang?"
                    data-confirm-message="Barang ini tidak akan tampil sebagai item aktif sampai diaktifkan kembali dari data."
                    data-confirm-button="Nonaktifkan"
                >
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="danger">Nonaktifkan Barang</x-button>
                </form>
            @endif
        </div>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
            <section class="min-w-0 space-y-4 lg:col-start-2 lg:row-start-1" aria-labelledby="admin-item-photos">
                <h2 id="admin-item-photos" class="text-lg font-semibold">Foto Barang</h2>
                <x-item-image :item="$item" class="h-80" />
                @if($item->photos->count() > 1)
                <div class="grid grid-cols-3 gap-3">
                    @foreach ($item->photos as $photo)
                        <img src="{{ $photo->url() }}" alt="{{ $item->name }}" class="aspect-[4/3] w-full rounded-md bg-zinc-50 object-contain" loading="lazy">
                    @endforeach
                </div>
                @endif
            </section>

            <div class="admin-surface p-5 sm:p-6 lg:col-start-1 lg:row-start-1">
                <x-price :amount="$item->daily_price" class="text-2xl font-bold text-blue-700" />
                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium text-zinc-500">Kota</dt><dd class="mt-1 text-zinc-950">{{ $item->city }}</dd></div>
                    <div><dt class="font-medium text-zinc-500">Jumlah unit</dt><dd class="mt-1 text-zinc-950">{{ $item->quantity }}</dd></div>
                    <div>
                        <dt class="font-medium text-zinc-500">DP per unit</dt>
                        <dd class="mt-1 text-zinc-950">
                            @if ($item->deposit_amount)
                                <x-price :amount="$item->deposit_amount" suffix="" />
                            @else
                                Tidak ada
                            @endif
                        </dd>
                    </div>
                    <div><dt class="font-medium text-zinc-500">Email pemilik</dt><dd class="mt-1 break-all text-zinc-950">{{ $item->user->email }}</dd></div>
                </dl>
                <div class="mt-6 space-y-5 text-sm leading-7 text-zinc-700">
                    <div>
                        <h2 class="font-semibold text-zinc-950">Deskripsi</h2>
                        <p class="mt-1 whitespace-pre-line">{{ $item->description }}</p>
                    </div>
                    @if ($item->rules)
                        <div>
                            <h2 class="font-semibold text-zinc-950">Aturan penyewaan</h2>
                            <p class="mt-1 whitespace-pre-line">{{ $item->rules }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
