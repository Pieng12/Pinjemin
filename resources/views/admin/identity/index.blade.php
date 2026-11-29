@extends('layouts.admin')
@section('title', 'Verifikasi Identitas - Administrator Pinjemin')
@section('content')
<section class="page-shell">
    <h1 class="admin-page-title">Verifikasi Identitas</h1>
    <p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-600">Periksa identitas sesuai pengajuan. Dokumen tidak boleh dibagikan kepada pemilik barang; setiap akses administrator dicatat.</p>
    <x-workspace-tabs class="mt-6" :action="route('admin.identity.index')" parameter="status" :selected="$status" label="Filter identitas"
        :options="['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Perlu Perbaikan', 'revoked' => 'Dicabut', 'expired' => 'Kedaluwarsa', 'retention' => 'Tinjau Retensi']"
        :query="\App\ListPageSize::query($verifications->perPage())" />
    <p class="mt-5 text-sm text-zinc-600" role="status">{{ $verifications->total() }} pengajuan pada filter ini.</p>
    <div @class(['mt-4', 'admin-surface divide-y divide-zinc-200' => $verifications->isNotEmpty()])>
        @forelse($verifications as $verification)
            <article class="flex flex-wrap items-center justify-between gap-3 p-5">
                <div class="min-w-0">
                    <p class="break-words font-semibold">{{ $verification->user->name }}</p>
                    <p class="mt-1 text-sm text-zinc-600">{{ strtoupper($verification->document_type) }} · {{ $verification->created_at->copy()->timezone(\App\Models\Booking::RentalTimezone)->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
                    @if($verification->hold_review_at?->lte(now()))
                        <p class="mt-1 text-sm font-semibold text-amber-800">Peninjauan penundaan penghapusan sudah jatuh tempo.</p>
                    @endif
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-3">
                    <span class="badge bg-brand-50 text-brand-800">{{ $verification->statusLabel() }}</span>
                    <x-button :href="route('identity.show', $verification)" variant="outline">Periksa Pengajuan</x-button>
                </div>
            </article>
        @empty
            <x-empty-state :show-mark="false" title="Tidak ada pengajuan pada filter ini" description="Pilih filter lain untuk melihat pengajuan yang tersedia." action-label="Lihat antrean menunggu" :action-url="route('admin.identity.index')" />
        @endforelse
    </div>
    <x-list-pagination :paginator="$verifications" class="mt-6" />
</section>
@endsection
