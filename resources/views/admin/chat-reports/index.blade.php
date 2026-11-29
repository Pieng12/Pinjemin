@extends('layouts.admin')
@section('title', 'Laporan Pesan - Pinjemin')
@section('content')
<section class="page-shell">
    <h1 class="admin-page-title">Laporan Pesan</h1>
    <p class="mt-2 text-sm text-zinc-600">Periksa pesan yang dilaporkan dan catat keputusan peninjauan.</p>
    <x-workspace-tabs class="mt-6" :action="route('admin.chat-reports.index')" parameter="status" :selected="$status" label="Status laporan"
        :options="['open' => 'Menunggu Peninjauan', 'resolved' => 'Ditinjau']" :query="\App\ListPageSize::query($reports->perPage())" />
    <div class="admin-surface mt-4 divide-y divide-zinc-200">
        @forelse($reports as $report)
            @php($hasError = (int) old('report_form') === $report->id && $errors->has('resolution'))
            <details class="group" @if($hasError) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-brand-50">
                    <div class="min-w-0 flex-1">
                        <p class="wrap-anywhere font-semibold">{{ $report->message->conversation->item_name }}</p>
                        <p class="mt-1 wrap-anywhere text-sm text-zinc-600">{{ \App\Models\ChatReport::Reasons[$report->reason] }} · Dilaporkan oleh {{ $report->reporter->name }} · {{ $report->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB</p>
                    </div>
                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-brand-700">{{ $report->resolved_at ? 'Lihat Keputusan' : 'Tinjau Laporan' }} <i data-lucide="chevron-down" class="size-4 group-open:rotate-180" aria-hidden="true"></i></span>
                </summary>
                <div class="border-t border-zinc-100 px-5 pb-5">
                <p class="mt-3 break-words text-sm text-zinc-600">Pesan dari {{ $report->message->sender->name }} · {{ $report->message->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB</p>
                @if($report->message->body !== '')<blockquote class="my-3 rounded-lg bg-zinc-100 p-3 text-sm whitespace-pre-wrap wrap-anywhere">{{ $report->message->body }}</blockquote>@endif
                @if($report->message->attachments)
                    <ul class="my-3 grid gap-1" aria-label="Lampiran yang dilaporkan">
                        @foreach($report->message->attachments as $index => $attachment)
                            <li><a href="{{ route('admin.chat-reports.attachments.show', [$report, $index]) }}" class="inline-flex min-h-11 items-center wrap-anywhere rounded-md border border-zinc-200 px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">Unduh {{ $attachment['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
                @if($report->details)
                    <p class="mb-4 text-sm whitespace-pre-wrap wrap-anywhere">{{ $report->details }}</p>
                @endif
                @if($report->resolved_at)
                    <h3 class="text-sm font-semibold">Catatan Keputusan</h3>
                    <p class="mt-1 text-sm whitespace-pre-wrap wrap-anywhere">{{ $report->resolution }}</p>
                @else
                    <form method="POST" action="{{ route('admin.chat-reports.resolve', $report) }}" class="grid gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="report_form" value="{{ $report->id }}">
                        <div>
                            <label for="resolution-{{ $report->id }}" class="field-label">Catatan keputusan</label>
                            <textarea id="resolution-{{ $report->id }}" name="resolution" class="input" rows="3" maxlength="2000" required @if($hasError) aria-invalid="true" aria-describedby="resolution-error-{{ $report->id }}" @endif>{{ (int) old('report_form') === $report->id ? old('resolution') : '' }}</textarea>
                            @if($hasError)<p id="resolution-error-{{ $report->id }}" class="field-error">{{ $errors->first('resolution') }}</p>@endif
                        </div>
                        <x-button type="submit" class="w-fit">Catat Keputusan</x-button>
                    </form>
                @endif
                </div>
            </details>
        @empty
            <p class="rounded-lg border border-zinc-200 bg-white p-5 text-sm text-zinc-600">{{ $status === 'open' ? 'Tidak ada laporan yang menunggu peninjauan.' : 'Belum ada laporan yang ditinjau.' }}</p>
        @endforelse
    </div>
    <x-list-pagination :paginator="$reports" class="mt-6" />
</section>
@endsection
