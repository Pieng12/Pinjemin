@extends('layouts.app')

@section('title', 'Profil - Pinjemin')

@section('content')
    <section class="account-shell">
        <x-account-navigation />
        <header class="mb-6">
            <h1 class="admin-page-title">Profil</h1>
            <p class="mt-2 text-sm text-zinc-600">Kelola informasi kontak dan foto yang digunakan di Pinjemin.</p>
        </header>
        <form id="profile-form" data-form-id="profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-profile-photo-upload>
            @csrf
            @method('PUT')
            <x-validation-summary bag="default" form-id="profile-form" :field-ids="['name' => 'name', 'phone' => 'phone', 'city' => 'city', 'address' => 'address', 'profile_photo' => 'profile_photo', 'remove_profile_photo' => 'remove_profile_photo']" />
            <div class="account-columns">
                <section class="admin-surface grid gap-5 p-5 sm:p-6" aria-labelledby="profile-details-title">
                    <h2 id="profile-details-title" class="text-lg font-semibold">Informasi Akun</h2>
                    <div>
                        <label for="name" class="field-label">Nama</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="name-error" @enderror>
                        @error('name')<p id="name-error" data-error-field="name" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input id="email" type="email" autocomplete="email" value="{{ $user->email }}" disabled class="input bg-zinc-100 text-zinc-500" aria-describedby="email-help">
                        <p id="email-help" class="field-help">Email menjadi identitas akun dan tidak dapat diubah dari halaman ini.</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="field-label">Telepon</label>
                            <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="{{ old('phone', $user->phone) }}" class="input" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" @error('phone') aria-describedby="phone-error" @enderror>
                            @error('phone')<p id="phone-error" data-error-field="phone" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="city" class="field-label">Kota</label>
                            <input id="city" name="city" autocomplete="address-level2" maxlength="255" value="{{ old('city', $user->city) }}" class="input" aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}" @error('city') aria-describedby="city-error" @enderror>
                            @error('city')<p id="city-error" data-error-field="city" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="address" class="field-label">Alamat</label>
                        <textarea id="address" name="address" rows="4" maxlength="1000" autocomplete="street-address" class="input" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}" @error('address') aria-describedby="address-error" @enderror>{{ old('address', $user->address) }}</textarea>
                        @error('address')<p id="address-error" data-error-field="address" class="field-error">{{ $message }}</p>@enderror
                    </div>
                </section>
                <aside class="grid min-w-0 gap-5">
                    <section class="admin-surface p-5 sm:p-6" aria-labelledby="profile-photo-title">
                        <h2 id="profile-photo-title" class="text-lg font-semibold">Foto Profil</h2>
                        <div class="my-4 flex min-w-0 items-center gap-3">
                            <x-user-avatar :user="$user" size="h-14 w-14" class="shrink-0 text-lg" data-profile-avatar />
                            <div class="min-w-0">
                                <p class="wrap-anywhere font-semibold">{{ $user->name }}</p>
                                <p class="mt-1 wrap-anywhere text-sm text-zinc-600">{{ $user->email }}</p>
                            </div>
                        </div>
                        <label for="profile_photo" class="sr-only">Foto profil</label>
                        <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full min-w-0 text-sm text-zinc-600 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-blue-100 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100" aria-describedby="profile-photo-help profile-photo-error" aria-invalid="{{ $errors->has('profile_photo') ? 'true' : 'false' }}" data-profile-photo-input>
                        <p id="profile-photo-help" class="field-help">JPG, PNG, atau WebP. Maksimal 5 MB.</p>
                        <p id="profile-photo-error" class="field-error" role="alert" data-error-field="profile_photo" data-profile-photo-error>@error('profile_photo'){{ $message }}@enderror</p>
                        <p class="field-help" aria-live="polite" data-profile-photo-status></p>
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <button type="button" class="text-sm font-semibold text-blue-700 hover:underline" data-profile-photo-reset hidden>Batalkan pemilihan foto</button>
                            @if($user->profile_photo)
                                <label class="flex items-center gap-2 text-sm text-zinc-600">
                                    <input id="remove_profile_photo" type="checkbox" name="remove_profile_photo" value="1" @checked(old('remove_profile_photo')) class="h-4 w-4 accent-blue-700" aria-invalid="{{ $errors->has('remove_profile_photo') ? 'true' : 'false' }}" @error('remove_profile_photo') aria-describedby="remove-profile-photo-error" @enderror data-profile-photo-remove>
                                    Hapus foto saat disimpan
                                </label>
                                @error('remove_profile_photo')<p id="remove-profile-photo-error" data-error-field="remove_profile_photo" class="field-error">{{ $message }}</p>@enderror
                            @endif
                        </div>
                    </section>
                    <section class="border-t border-zinc-200 pt-4" aria-labelledby="profile-settings-title">
                        <h2 id="profile-settings-title" class="text-sm font-semibold">Pengaturan terkait</h2>
                        <div class="mt-2 grid justify-items-start gap-1 text-sm text-brand-700">
                            <a href="{{ route('payment-methods.index') }}" class="py-2 hover:underline">Rekening Pencairan</a>
                            <x-legal-links />
                        </div>
                        @if($user->terms_accepted_at)
                            <p class="mt-2 text-xs leading-5 text-zinc-600">Persetujuan akun {{ $user->terms_version }}, {{ $user->terms_accepted_at->copy()->timezone(\App\Models\Booking::RentalTimezone)->locale('id')->translatedFormat('d M Y H:i') }} WIB.</p>
                        @endif
                    </section>
                </aside>
            </div>
            <div class="mt-5">
                <x-button type="submit">Simpan Profil</x-button>
            </div>
        </form>
    </section>
@endsection
