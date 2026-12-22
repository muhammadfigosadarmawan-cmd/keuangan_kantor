@extends('layouts.app')

@section('topbar_title', 'Pengaturan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
@endpush

@section('content')
@php
    $selectedCurrency = old('currency', $user->currency ?: 'IDR') ?: 'IDR';
    $selectedDateFormat = old('date_format', $user->date_format ?: 'D_MMMM_YYYY') ?: 'D_MMMM_YYYY';
@endphp
<div class="settings-page">
    <section class="settings-heading">
        <div>
            <div class="settings-heading-icon"><i class="fa-solid fa-gear"></i></div>
            <div>
                <h1>Pengaturan</h1>
                <p>Kelola profil dan preferensi aplikasi.</p>
            </div>
        </div>
    </section>
    @if(session('status') === 'profile-updated')
        <div class="settings-alert success"><i class="fa-solid fa-circle-check"></i> Pengaturan berhasil disimpan.</div>
    @elseif(session('status') === 'password-updated')
        <div class="settings-alert success"><i class="fa-solid fa-circle-check"></i> Kata sandi berhasil diperbarui.</div>
    @endif
    @if($errors->has('confirmation'))
        <div class="settings-alert error" role="alert">{{ $errors->first('confirmation') }}</div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}" class="settings-stack" id="settingsForm" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <section class="settings-card">
            <div class="settings-card-heading">
                <h2>Profil</h2>
                <p>Nama dan email akun Anda.</p>
            </div>
            <div class="settings-profile-row">
                <div class="settings-avatar" id="settingsAvatar">
                    <img id="settingsAvatarImage" src="{{ $user->avatar_path ? route('profile.avatar') : '' }}" alt="" @if(!$user->avatar_path) hidden @endif>
                    <span id="settingsAvatarInitial" @if($user->avatar_path) hidden @endif>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                </div>
                <div>
                    <input type="file" id="avatarFile" name="avatar" accept="image/png,image/jpeg" hidden>
                    <button type="button" class="settings-outline-button" onclick="document.getElementById('avatarFile').click()">Ganti foto</button>
                    <p class="settings-help">Format JPG atau PNG, maksimal 2 MB. Foto tersimpan setelah menekan Simpan perubahan.</p>
                    @error('avatar') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
            </div>
            <div class="settings-grid">
                <div class="settings-field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                    @error('name') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
                <div class="settings-field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                    @error('email') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card-heading">
                <h2>Preferensi</h2>
                <p>Nominal transaksi tetap tersimpan dalam Rupiah. Masukkan nilai IDR untuk setiap 1 unit mata uang asing agar tampilan dapat dikonversi.</p>
            </div>
            <div class="settings-grid">
                <div class="settings-field">
                    <label for="currency">Mata uang</label>
                    <select id="currency" name="currency">
                        <option value="IDR" @selected($selectedCurrency === 'IDR')>Rupiah (Rp)</option>
                        <option value="USD" @selected($selectedCurrency === 'USD')>Dolar AS ($)</option>
                        <option value="SGD" @selected($selectedCurrency === 'SGD')>Dolar Singapura (S$)</option>
                        <option value="EUR" @selected($selectedCurrency === 'EUR')>Euro (€)</option>
                    </select>
                    @error('currency') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
                <div class="settings-field">
                    <label for="date_format">Format tanggal</label>
                    <select id="date_format" name="date_format">
                        <option value="D_MMMM_YYYY" @selected($selectedDateFormat === 'D_MMMM_YYYY')>{{ now()->locale('id')->translatedFormat('d F Y') }}</option>
                        <option value="DD_MM_YYYY" @selected($selectedDateFormat === 'DD_MM_YYYY')>{{ now()->format('d/m/Y') }}</option>
                        <option value="YYYY_MM_DD" @selected($selectedDateFormat === 'YYYY_MM_DD')>{{ now()->format('Y-m-d') }}</option>
                        <option value="DD_MMM_YYYY" @selected($selectedDateFormat === 'DD_MMM_YYYY')>{{ now()->locale('id')->translatedFormat('d M Y') }}</option>
                    </select>
                    @error('date_format') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
            </div>
            <div class="settings-grid">
                <div class="settings-field">
                    <label for="usd_to_idr_rate">Kurs 1 USD = IDR</label>
                    <input id="usd_to_idr_rate" name="usd_to_idr_rate" type="number" step="0.0001" min="0.0001" value="{{ old('usd_to_idr_rate', $user->usd_to_idr_rate) }}">
                    @error('usd_to_idr_rate') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
                <div class="settings-field">
                    <label for="sgd_to_idr_rate">Kurs 1 SGD = IDR</label>
                    <input id="sgd_to_idr_rate" name="sgd_to_idr_rate" type="number" step="0.0001" min="0.0001" value="{{ old('sgd_to_idr_rate', $user->sgd_to_idr_rate) }}">
                    @error('sgd_to_idr_rate') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
                <div class="settings-field">
                    <label for="eur_to_idr_rate">Kurs 1 EUR = IDR</label>
                    <input id="eur_to_idr_rate" name="eur_to_idr_rate" type="number" step="0.0001" min="0.0001" value="{{ old('eur_to_idr_rate', $user->eur_to_idr_rate) }}">
                    @error('eur_to_idr_rate') <small class="settings-error">{{ $message }}</small> @enderror
                </div>
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card-heading">
                <h2>Keamanan</h2>
                <p>Ganti kata sandi bila perlu.</p>
            </div>
            <div class="settings-password-row">
                <div class="settings-field">
                    <label>Kata sandi</label>
                    <div class="settings-password-masked"><input type="password" value="••••••••••••" readonly><i class="fa-solid fa-lock"></i></div>
                </div>
                <button type="button" class="settings-outline-button" onclick="openPasswordModal()">Ubah kata sandi</button>
            </div>
        </section>

        <section class="settings-danger-card">
            <div>
                <h2>Zona berbahaya</h2>
                <p>Hapus seluruh data transaksi. Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <button type="button" class="settings-danger-button" onclick="openDangerModal()">Hapus semua data</button>
        </section>

        <div class="settings-actions">
            <a class="settings-cancel-button" href="{{ route('dashboard') }}">Batal</a>
            <button type="submit" class="settings-primary-button">Simpan perubahan</button>
        </div>
    </form>
</div>

<div class="settings-modal-backdrop" id="passwordModal" aria-hidden="true">
    <div class="settings-modal" role="dialog" aria-modal="true" aria-labelledby="passwordModalTitle">
        <div class="settings-modal-heading">
            <div><h2 id="passwordModalTitle">Ubah Kata Sandi</h2><p>Perbarui kredensial masuk akun Anda</p></div>
            <button type="button" class="settings-modal-close" onclick="closePasswordModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('put')
            <div class="settings-field">
                <label for="current_password">Kata sandi lama</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password', 'updatePassword') <small class="settings-error">{{ $message }}</small> @enderror
            </div>
            <div class="settings-field">
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password', 'updatePassword') <small class="settings-error">{{ $message }}</small> @enderror
            </div>
            <div class="settings-field">
                <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <div class="settings-modal-actions">
                <button type="button" class="settings-cancel-button" onclick="closePasswordModal()">Batal</button>
                <button type="submit" class="settings-primary-button">Simpan Kata Sandi</button>
            </div>
        </form>
    </div>
</div>

<div class="settings-modal-backdrop" id="dangerModal" aria-hidden="true">
    <div class="settings-modal settings-danger-modal" role="dialog" aria-modal="true" aria-labelledby="dangerModalTitle">
        <div class="settings-danger-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h2 id="dangerModalTitle">Konfirmasi Hapus Semua Data</h2>
        <p>Tindakan ini menghapus transaksi Keuangan Umum saja; data Direktur dan Komisaris tetap tersimpan. Ketik <strong>HAPUS</strong> untuk mengonfirmasi.</p>
        <input type="text" id="confirmDeleteInput" placeholder="Ketik HAPUS untuk konfirmasi" oninput="checkDeleteConfirmation(this.value)">
        @error('confirmation') <small class="settings-error">{{ $message }}</small> @enderror
        <div class="settings-modal-actions">
            <button type="button" class="settings-cancel-button" onclick="closeDangerModal()">Batal</button>
            <form method="POST" action="{{ route('transaksi.destroyAll') }}" id="deleteAllForm">
                @csrf
                @method('delete')
                <input type="hidden" name="confirmation" id="deleteAllConfirmation">
                <button type="submit" id="confirmDeleteButton" class="settings-danger-confirm" disabled>Hapus Permanen</button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openPasswordModal() {
        document.getElementById('passwordModal').classList.add('show');
    }
    function closePasswordModal() {
        document.getElementById('passwordModal').classList.remove('show');
    }
    function openDangerModal() {
        document.getElementById('dangerModal').classList.add('show');
        document.getElementById('confirmDeleteInput').value = '';
        checkDeleteConfirmation('');
    }
    function closeDangerModal() {
        document.getElementById('dangerModal').classList.remove('show');
    }
    function checkDeleteConfirmation(value) {
        document.getElementById('deleteAllConfirmation').value = value;
        document.getElementById('confirmDeleteButton').disabled = value !== 'HAPUS';
    }
    document.getElementById('avatarFile').addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = event => {
                const avatarImage = document.getElementById('settingsAvatarImage');
                avatarImage.src = event.target.result;
                avatarImage.hidden = false;
                document.getElementById('settingsAvatarInitial').hidden = true;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    const currencySelect = document.getElementById('currency');
    const exchangeRateInputs = {
        USD: document.getElementById('usd_to_idr_rate'),
        SGD: document.getElementById('sgd_to_idr_rate'),
        EUR: document.getElementById('eur_to_idr_rate')
    };
    function updateExchangeRateRequirement() {
        Object.keys(exchangeRateInputs).forEach(currency => {
            exchangeRateInputs[currency].required = currencySelect.value === currency;
        });
    }
    currencySelect.addEventListener('change', updateExchangeRateRequirement);
    updateExchangeRateRequirement();
    @if($errors->updatePassword->any())
        openPasswordModal();
    @endif
</script>
@endpush
@endsection
