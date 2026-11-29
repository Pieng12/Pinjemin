@props(['paginator', 'sizeName' => 'per_page', 'links' => true])

@if($paginator->total() > 0)
    <div {{ $attributes->class(['@container/list']) }} @if($links) data-list-pagination @endif>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
            <form method="GET" action="{{ request()->url() }}{{ $paginator->fragment() ? '#'.$paginator->fragment() : '' }}" class="flex flex-wrap items-center gap-2.5 text-sm text-zinc-600" data-list-page-size>
                @foreach(request()->query() as $key => $value)
                    @if(is_scalar($value) && $key !== $paginator->getPageName() && $key !== $sizeName)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="list-size-{{ $sizeName }}" class="font-medium">Per halaman</label>
                <select id="list-size-{{ $sizeName }}" name="{{ $sizeName }}" class="input mt-0 w-auto min-w-20">
                    @foreach(\App\ListPageSize::Options as $size)
                        <option value="{{ $size }}" @selected($paginator->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <x-button type="submit" variant="outline">Terapkan</x-button>
            </form>
            @if($links)
                @if($paginator->hasPages() && $paginator->count())
                    <p class="text-sm text-zinc-600">
                        Menampilkan <span class="font-medium text-zinc-900">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> dari {{ $paginator->total() }} hasil
                    </p>
                @endif
                {{ $paginator->onEachSide(1)->links('components.list-pagination-links') }}
            @endif
        </div>
    </div>
@endif
