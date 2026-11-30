<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\ItemStatus;
use App\ListPageSize;
use App\Models\Category;
use App\Models\Item;
use App\Services\AvailabilityService;
use App\Services\ItemPhotoStorage;
use App\Services\LaunchPromo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MyItemController extends Controller
{
    public function index(Request $request): View
    {
        if (is_string($request->query('q'))) {
            $request->merge(['q' => trim($request->query('q'))]);
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')],
        ]);

        $items = $request->user()->items()
            ->with(['category', 'primaryPhoto'])
            ->withExists('bookings')
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->marketplace())
            ->when(($filters['status'] ?? null) === 'inactive', function ($query): void {
                $query->where(fn ($query) => $query->where('is_active', false)->orWhere('status', ItemStatus::Inactive));
            })
            ->when(filled($filters['category'] ?? null), fn ($query) => $query->whereHas('category', fn ($query) => $query->where('slug', $filters['category'])))
            ->when(filled($filters['q'] ?? null), fn ($query) => $query->where('name', 'like', '%'.$filters['q'].'%'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(ListPageSize::resolve($request))
            ->withQueryString();

        return view('my-items.index', [
            'items' => $items,
            'totalCount' => $request->user()->items()->count(),
            'categories' => Category::query()
                ->whereHas('items', fn ($query) => $query->where('user_id', $request->user()->id))
                ->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Item::class);

        return view('my-items.create', [
            'categories' => Category::active()->orderBy('name')->get(),
            'item' => null,
        ]);
    }

    public function store(StoreItemRequest $request, ItemPhotoStorage $photoStorage, LaunchPromo $promo): RedirectResponse
    {
        $item = DB::transaction(function () use ($request, $photoStorage, $promo): Item {
            $item = $request->user()->items()->create($this->itemData($request->validated()));
            $this->storePhotos($item, $request->file('photos', []), $photoStorage);
            $promo->recordPublication($item);

            return $item;
        });

        return redirect()->route('my-items.show', $item)->with('status', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item, LaunchPromo $promo): View
    {
        Gate::authorize('view', $item);

        $item->load(['category', 'photos', 'user']);

        return view('my-items.show', [
            'item' => $item,
            'promoClaimedAt' => $promo->ownerClaimedAt($item),
        ]);
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        $item->load(['photos', 'category']);

        return view('my-items.edit', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orWhereKey($item->category_id)
                ->orderBy('name')
                ->get(),
            'item' => $item,
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item, AvailabilityService $availability, ItemPhotoStorage $photoStorage, LaunchPromo $promo): RedirectResponse
    {
        $item = DB::transaction(function () use ($request, $item, $availability, $photoStorage, $promo): Item {
            $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($request->integer('quantity') < $item->quantity && $request->integer('quantity') < $availability->minimumStockRequired($item)) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah unit tidak boleh kurang dari stok yang sedang direservasi.']);
            }
            $item->update($this->itemData($request->validated(), $item));
            $this->storePhotos($item, $request->file('photos', []), $photoStorage);
            if ($item->wasChanged('is_active') || $item->wasChanged('status')) {
                $promo->recordPublication($item);
            }

            return $item;
        });

        return redirect()->route('my-items.show', $item)->with('status', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        if ($item->bookings()->exists()) {
            return back()->withErrors([
                'item' => 'Barang ini disimpan untuk menjaga riwayat pemesanan, termasuk pemesanan yang dibatalkan.',
            ]);
        }

        $paths = $item->photos()->pluck('path')->all();

        DB::transaction(function () use ($item): void {
            $item->delete();
        });

        Storage::disk('public')->delete($paths);

        return redirect()->route('my-items.index')->with('status', 'Barang berhasil dihapus.');
    }

    public function toggleStatus(Item $item, LaunchPromo $promo): RedirectResponse
    {
        Gate::authorize('manage', $item);

        $willActivate = ! ($item->is_active && $item->status === ItemStatus::Available);

        if ($willActivate && $item->photos()->count() === 0) {
            return back()->withErrors(['photos' => 'Barang aktif harus memiliki minimal satu foto.']);
        }

        DB::transaction(function () use ($item, $willActivate, $promo): void {
            $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($willActivate && ! filled($item->address)) {
                throw ValidationException::withMessages(['address' => 'Lengkapi lokasi pengambilan sebelum mengaktifkan barang.']);
            }
            $item->update([
                'is_active' => $willActivate,
                'status' => $willActivate ? ItemStatus::Available : ItemStatus::Inactive,
            ]);
            $promo->recordPublication($item);
        });

        return back()->with('status', $willActivate ? 'Barang berhasil diaktifkan.' : 'Barang berhasil dinonaktifkan.');
    }

    /** @param  array<string, mixed>  $validated */
    private function itemData(array $validated, ?Item $item = null): array
    {
        $isActive = (bool) ($validated['is_active'] ?? false);
        $data = Arr::only($validated, [
            'category_id',
            'name',
            'description',
            'condition',
            'daily_price',
            'deposit_amount',
            'quantity',
            'city',
            'address',
            'rules',
        ]);

        $data['slug'] = $this->uniqueSlug($validated['name'], $item);
        $data['delivery_enabled'] = (bool) ($validated['delivery_enabled'] ?? false);
        $data['free_delivery'] = $data['delivery_enabled'] && (bool) ($validated['free_delivery'] ?? false);
        $data['allow_deposit_payment'] = (bool) ($validated['allow_deposit_payment'] ?? false);
        $data['requires_condition_photos'] = (bool) ($validated['requires_condition_photos'] ?? false);
        $data['requires_identity_verification'] = (bool) ($validated['requires_identity_verification'] ?? false);
        $data['allow_cash_balance'] = $data['allow_deposit_payment'] && (bool) ($validated['allow_cash_balance'] ?? false);
        $data['is_active'] = $isActive;
        $data['status'] = $isActive ? ItemStatus::Available : ItemStatus::Inactive;

        return $data;
    }

    public function updateRequirements(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);
        $data = $request->validate(['requires_condition_photos' => ['required', 'boolean'], 'requires_identity_verification' => ['required', 'boolean']]);
        DB::transaction(function () use ($item, $data): void {
            $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $item->update($data);
        });

        return back()->with('status', 'Persyaratan diperbarui untuk pemesanan berikutnya. Pemesanan yang sudah diajukan tidak berubah.');
    }

    /** @param  array<int, UploadedFile>  $photos */
    private function storePhotos(Item $item, array $photos, ItemPhotoStorage $photoStorage): void
    {
        if ($photos === []) {
            return;
        }

        $sortOrder = (int) $item->photos()->max('sort_order');
        $hasPrimary = $item->photos()->where('is_primary', true)->exists();
        if ($item->photos()->count() + count($photos) > 5) {
            throw ValidationException::withMessages(['photos' => 'Total foto barang maksimal 5.']);
        }

        foreach ($photos as $upload) {
            $photo = $item->photos()->create([
                'path' => $upload->hashName('items/'.now()->format('Y/m')),
                'is_primary' => ! $hasPrimary,
                'sort_order' => ++$sortOrder,
            ]);
            $contents = $upload->get();
            if (! is_string($contents) || ! $photoStorage->persist($photo, $contents)) {
                throw ValidationException::withMessages(['photos' => 'Foto barang gagal disimpan. Silakan coba kembali.']);
            }

            $hasPrimary = true;
        }
    }

    private function uniqueSlug(string $name, ?Item $except = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while (Item::query()
            ->where('slug', $slug)
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
