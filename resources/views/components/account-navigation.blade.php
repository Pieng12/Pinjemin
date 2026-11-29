<nav class="workspace-tabs mb-6 border-b border-zinc-200 pb-2" aria-label="Pengaturan akun">
    @foreach(['dashboard' => 'Ringkasan Akun', 'profile.edit' => 'Profil', 'identity.index' => 'Verifikasi Identitas'] as $destination => $label)
        <a href="{{ route($destination) }}" @if(request()->routeIs($destination) || ($destination === 'identity.index' && request()->routeIs('identity.show'))) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
