<div>
    <label for="name" class="field-label">Nama kategori</label>
    <input id="name" name="name" value="{{ old('name', $category?->name) }}" required class="input mt-1" @error('name') aria-invalid="true" aria-describedby="category-name-error" @enderror>
    @error('name')<p id="category-name-error" class="field-error">{{ $message }}</p>@enderror
</div>

<div>
    <label for="icon" class="field-label">Nama ikon</label>
    <input id="icon" name="icon" value="{{ old('icon', $category?->icon) }}" class="input mt-1" @error('icon') aria-invalid="true" aria-describedby="category-icon-error" @enderror>
    @error('icon')<p id="category-icon-error" class="field-error">{{ $message }}</p>@enderror
</div>

<div>
    <label for="description" class="field-label">Deskripsi</label>
    <textarea id="description" name="description" rows="4" class="input mt-1" @error('description') aria-invalid="true" aria-describedby="category-description-error" @enderror>{{ old('description', $category?->description) }}</textarea>
    @error('description')<p id="category-description-error" class="field-error">{{ $message }}</p>@enderror
</div>

<label class="flex items-center gap-2 text-sm font-medium text-zinc-700">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category?->is_active ?? true)) class="rounded border-zinc-300 text-blue-700 focus:ring-blue-600">
    Kategori aktif
</label>
