@extends('layouts.admin')

@section('title', 'Tambah Kategori - Administrator Pinjemin')

@section('content')
    <section class="page-shell max-w-3xl">
        <x-breadcrumb :items="[
            'Administrator' => route('admin.dashboard'),
            'Kategori' => route('admin.categories.index'),
            'Tambah' => null,
        ]" />

        <h1 class="admin-page-title mt-5">Tambah Kategori</h1>
        <div class="admin-surface mt-5 p-5 sm:p-6">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-5">
                @csrf
                @include('admin.categories.partials.form', ['category' => null])
                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">Simpan</x-button>
                    <x-button href="{{ route('admin.categories.index') }}" variant="outline">Batal</x-button>
                </div>
            </form>
        </div>
    </section>
@endsection
