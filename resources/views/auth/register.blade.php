<x-guest-layout>

    <div class="auth-card">

        <div class="auth-icon" style="background:linear-gradient(135deg,#10b981,#059669);">
            <i class="fa-solid fa-user-plus"></i>
        </div>

        <h1 class="auth-title">Buat Akun Baru</h1>
        <p class="auth-subtitle">Daftar untuk mengakses sistem keuangan</p>

        {{-- Error Global --}}
        @if ($errors->any())
            <div class="auth-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="auth-form-group">
                <label for="name"><i class="fa-solid fa-user"></i> Nama Lengkap</label>
                <input id="name" type="text" name="name"
                       value="{{ old('name') }}" required autofocus autocomplete="name"
                       placeholder="John Doe">
            </div>

            <div class="auth-form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
                <input id="email" type="email" name="email"
                       value="{{ old('email') }}" required autocomplete="username"
                       placeholder="nama@email.com">
            </div>

            <div class="auth-form-group">
                <label for="password"><i class="fa-solid fa-key"></i> Password</label>
                <input id="password" type="password" name="password"
                       required autocomplete="new-password"
                       placeholder="Min. 8 karakter">
            </div>

            <div class="auth-form-group">
                <label for="password_confirmation"><i class="fa-solid fa-shield-halved"></i> Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation"
                       required autocomplete="new-password"
                       placeholder="Ulangi password">
            </div>

            <button type="submit" class="auth-btn" style="background:linear-gradient(135deg,#10b981,#059669);">
                <i class="fa-solid fa-user-plus"></i> Daftar
            </button>
        </form>

        <p class="auth-link">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </p>

    </div>

</x-guest-layout>
