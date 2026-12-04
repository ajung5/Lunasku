@extends('layout')
@section('title', 'Profil saya')
@section('content')
    <div class="heading">
        <div><h1>Profil saya</h1><p>Kelola identitas dan keamanan akun LunasKU.</p></div>
    </div>
    <div class="profile-layout">
        <section class="panel profile-summary" aria-label="Ringkasan akun">
            <div class="profile-identity">
                <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div><h2>{{ $user->name }}</h2><p class="profile-muted">{{ $user->email }}</p></div>
            </div>
            <dl class="profile-meta">
                <div><dt>Role</dt><dd>{{ ucfirst($user->role) }}</dd></div>
                <div><dt>Email</dt><dd>{{ $user->email_verified_at ? 'Terverifikasi' : 'Belum terverifikasi' }}</dd></div>
                <div><dt>Bergabung</dt><dd>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</dd></div>
            </dl>
            <p class="hint">Role dan tanggal akun tidak dapat diubah melalui profil.</p>
        </section>
        <div class="profile-forms">
            <section class="panel profile-section">
                <h2><x-icon name="users" /> Informasi pribadi</h2>
                <p class="sub">Nama yang ditampilkan pada aplikasi.</p>
                <form method="post" action="{{ route('profile.update') }}">@csrf @method('PATCH')
                    <label>Nama lengkap<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required></label>
                    <div class="formfoot"><button class="btn primary" type="submit">Simpan nama</button></div>
                </form>
            </section>
            <section class="panel profile-section">
                <h2><x-icon name="edit" /> Alamat email</h2>
                <p class="sub">Email dipakai untuk login, pemulihan akun, dan pengingat cicilan.</p>
                <form method="post" action="{{ route('profile.email.request') }}">@csrf
                    <label>Email saat ini<input value="{{ $user->email }}" readonly type="email" aria-readonly="true"></label>
                    <label>Email baru<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required></label>
                    <label>Password saat ini<input name="current_password" type="password" autocomplete="current-password" maxlength="255" required></label>
                    <p class="hint">Email lama tetap aktif sampai alamat baru diverifikasi. Tautan berlaku 30 menit.</p>
                    <div class="formfoot"><button class="btn primary" type="submit">Kirim verifikasi</button></div>
                </form>
            </section>
            <section class="panel profile-section">
                <h2><x-icon name="lock" /> Keamanan akun</h2>
                <p class="sub">Gunakan password unik dan segera ganti jika diduga bocor.</p>
                <form method="post" action="{{ route('profile.password.update') }}">@csrf @method('PATCH')
                    <label>Password saat ini<input name="current_password" type="password" autocomplete="current-password" maxlength="255" required></label>
                    <label>Password baru<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="64" required><span class="hint">Minimal 12 karakter, maksimal 64 karakter dan 72 byte.</span></label>
                    <label>Konfirmasi password baru<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="64" required></label>
                    <p class="hint">Perubahan password mencabut sesi lain dan tautan pemulihan sebelumnya.</p>
                    <div class="formfoot"><button class="btn primary" type="submit">Perbarui password</button></div>
                </form>
            </section>
        </div>
    </div>
@endsection
