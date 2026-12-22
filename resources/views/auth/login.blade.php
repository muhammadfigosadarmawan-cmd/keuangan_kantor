<x-guest-layout>

    <div class="auth-card">

        <div class="auth-icon">
            <i class="fa-solid fa-lock"></i>
        </div>

        <h1 class="auth-title">Selamat Datang</h1>
        <p class="auth-subtitle">Masuk untuk melanjutkan ke sistem keuangan</p>

        {{-- Session Status --}}
        @if (session('status'))
            <div class="auth-status">
                <i class="fa-solid fa-circle-check"></i> {{ session('status') }}
            </div>
        @endif

        {{-- Error Global --}}
        @if ($errors->any())
            <div class="auth-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="auth-form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
                <input id="email" type="email" name="email"
                       value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="nama@email.com">
            </div>

            <div class="auth-form-group">
                <label for="password"><i class="fa-solid fa-key"></i> Password</label>
                <input id="password" type="password" name="password"
                       required autocomplete="current-password"
                       placeholder="••••••••">
            </div>

            <label class="auth-remember">
                <input type="checkbox" name="remember">
                <span>Ingat saya</span>
            </label>

            <button type="submit" class="auth-btn">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk
            </button>
        </form>

        <p class="auth-link">
            Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
        </p>

        @if (Route::has('password.request'))
        <p class="auth-link" style="margin-top:10px;">
            <a href="{{ route('password.request') }}" style="font-size:12px;font-weight:500;color:#94a3b8;">
                Lupa password?
            </a>
        </p>
        @endif

        {{-- Session Status (untuk pesan register sukses) --}}
@if (session('status'))
    <div class="auth-status">
        <i class="fa-solid fa-circle-check"></i> {{ session('status') }}
    </div>
@endif

    </div>

</x-guest-layout>
