@props(['title' => 'Hamana'])

@php
    $navUser = auth()->user();
    $navEmployee = $navUser?->employee;
    $navPhoto = $navEmployee?->profile?->foto_path
        ? route('api.profil.foto', $navEmployee).'?v='.($navEmployee->profile->updated_at?->timestamp ?? time())
        : null;
    $navNotif = $navUser
        ? app(\App\Services\Notifikasi\GetJumlahNotifikasiService::class)->handle($navUser)
        : 0;
@endphp

<header>
    <button class="ib" id="menu" aria-label="Buka/tutup sidebar" aria-expanded="true">
        <svg class="i" viewBox="0 0 16 16"><path d="M2 4h12M2 8h12M2 12h12"/></svg>
    </button>
    <img class="logo" src="{{ asset('assets/logo-hamana-works.svg') }}" alt="Hamana Works">
    <div class="sp"></div>
    <div class="nt" id="notif">
        <button class="ib" id="bell" type="button" aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel">
            <x-master-komponen::icon name="bell" />
            <span class="nb" id="notif-badge" @if ($navNotif === 0) hidden @endif>{{ $navNotif > 99 ? '99+' : $navNotif }}</span>
        </button>
        <div class="np" id="notif-panel" role="region" aria-label="Daftar notifikasi" hidden>
            <div class="nh">Notifikasi</div>
            <ul class="nl" id="notif-list"></ul>
            <p class="nn" id="notif-empty" hidden>Belum ada notifikasi.</p>
            <div class="nf">
                <button class="nbtn" id="notif-aktifkan" type="button" aria-pressed="false">Aktifkan notifikasi browser</button>
                <p class="nst" id="notif-status" aria-live="polite"></p>
            </div>
        </div>
    </div>
    @if ($navPhoto)
        <img class="avatar" src="{{ $navPhoto }}" alt="Foto {{ $navUser->name }}" width="40" height="40">
    @else
        <svg class="avatar" id="av1" width="40" height="40" viewBox="0 0 5 5" aria-hidden="true"></svg>
    @endif
</header>
