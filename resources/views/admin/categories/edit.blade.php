@extends('layouts.admin')

@section('title', 'Edit Kategori - Administrator Pinjemin')

@section('content')
    <section class="page-shell max-w-3xl">
        <x-breadcrumb :items="[
            'Administrator' => route('admin.dashboard'),
            'Kategori' => route('admin.categories.index'),
            'Edit' => null,
        ]" />

        <h1 class="admin-page-title mt-5">Edit Kategori</h1>
        <div class="admin-surface mt-5 p-5 sm:p-6">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-5">
                @csrf
                @method('PUT')
                @include('admin.categories.partials.form', ['category' => $category])
                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">Simpan perubahan</x-button>
                    <x-button href="{{ route('admin.categories.index') }}" variant="outline">Batal</x-button>
                </div>
            </form>
        </div>
    </section>
@endsection
