<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Griya Daksinapati Asri') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/premium-app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fintech-theme.css') }}">
</head>
<body class="dashboard-body">
    <aside class="sidebar" id="appSidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark"><img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="Logo Griya Daksinapati Asri"></span>
            <span class="brand-copy">
                <strong>Griya Daksinapati<br>Asri</strong>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="fa-solid fa-house"></i><span>Dashboard</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('pemasukan.*') ? 'active' : '' }}"
               href="{{ route('pemasukan.index') }}">
                <i class="fa-solid fa-arrow-trend-up"></i><span>Pemasukan</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('pengeluaran.*') ? 'active' : '' }}" href="{{ route('pengeluaran.index') }}">
                <i class="fa-solid fa-arrow-trend-down"></i><span>Pengeluaran</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}" href="{{ route('laporan.index') }}">
                <i class="fa-solid fa-chart-pie"></i><span>Laporan Keuangan</span>
            </a>
            <div class="sidebar-label">OTORITAS FISKAL</div>
            <a class="sidebar-link {{ request()->routeIs('direktur.*') ? 'active' : '' }}" href="{{ route('direktur.index') }}">
                <i class="fa-solid fa-user-tie"></i><span>Keuangan Direktur</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('komisaris.*') ? 'active' : '' }}" href="{{ route('komisaris.index') }}">
                <i class="fa-solid fa-scale-balanced"></i><span>Keuangan Komisaris</span>
            </a>
            <a class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                <i class="fa-solid fa-gear"></i><span>Pengaturan</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="sidebar-link logout-link" type="submit">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Keluar</span>
                </button>
            </form>
            <small class="sidebar-copyright">© 2026 Griya Daksinapati Asri v1.0.0</small>
        </div>
        <span class="sidebar-leaf" aria-hidden="true"></span>
    </aside>

    <div class="dashboard-main">
        <header class="topbar" aria-label="Akses akun">
            @php
                $topSearchRoute = null;
                if (request()->routeIs('transaksi.*')) {
                    $topSearchRoute = 'transaksi.index';
                } elseif (request()->routeIs('dashboard')) {
                    $topSearchRoute = 'dashboard';
                } elseif (request()->routeIs('laporan.*')) {
                    $topSearchRoute = 'laporan.index';
                } elseif (request()->routeIs('pemasukan.*')) {
                    $topSearchRoute = 'pemasukan.index';
                } elseif (request()->routeIs('pengeluaran.*')) {
                    $topSearchRoute = 'pengeluaran.index';
                } elseif (request()->routeIs('direktur.*')) {
                    $topSearchRoute = 'direktur.index';
                } elseif (request()->routeIs('komisaris.*')) {
                    $topSearchRoute = 'komisaris.index';
                }
            @endphp
            @if($topSearchRoute)
                <div class="transaction-search-bar">
                    <form class="app-search-top" method="GET" action="{{ route($topSearchRoute) }}">
                        <label class="app-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" name="search" id="topSearch" autocomplete="off" value="{{ request('search') }}" placeholder="Cari transaksi..." aria-label="Cari transaksi di menu ini">
                        </label>
                        @if(request()->routeIs('transaksi.*'))
                            <input type="hidden" name="mode" value="{{ request('mode', 'harian') }}">
                            <input type="hidden" name="tanggal" value="{{ request('tanggal', now()->toDateString()) }}">
                            <input type="hidden" name="jenis" value="{{ request('jenis', 'semua') }}">
                        @elseif(request()->routeIs('pemasukan.*'))
                            <input type="hidden" name="bulan" value="{{ request('bulan') }}">
                            <input type="hidden" name="metode" value="{{ request('metode') }}">
                        @elseif(request()->routeIs('pengeluaran.*'))
                            <input type="hidden" name="bulan" value="{{ request('bulan') }}">
                            <input type="hidden" name="metode" value="{{ request('metode') }}">
                        @elseif(request()->routeIs('direktur.*') || request()->routeIs('komisaris.*'))
                            <input type="hidden" name="bulan" value="{{ request('bulan') }}">
                            <input type="hidden" name="jenis" value="{{ request('jenis', 'semua') }}">
                            <input type="hidden" name="metode" value="{{ request('metode') }}">
                        @elseif(request()->routeIs('laporan.*'))
                            <input type="hidden" name="periode" value="{{ request('periode') }}">
                            <input type="hidden" name="tanggal" value="{{ request('tanggal') }}">
                            <input type="hidden" name="mulai" value="{{ request('mulai') }}">
                            <input type="hidden" name="akhir" value="{{ request('akhir') }}">
                            <input type="hidden" name="entitas" value="{{ request('entitas') }}">
                            <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                            <input type="hidden" name="grafik" value="{{ request('grafik') }}">
                        @endif
                        <button class="search-submit" type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
                        <div class="live-results" id="liveResults" hidden></div>
                    </form>
                </div>
            @endif
            <div class="topbar-user">
                @php
                    $tglPilihan = (request()->routeIs('transaksi.*') || request()->routeIs('dashboard')) && request('tanggal') ? \Illuminate\Support\Carbon::parse(request('tanggal')) : now();
                    $tglTujuan = request()->routeIs('dashboard') ? route('dashboard').'?tanggal=' : route('transaksi.index').'?mode=harian&tanggal=';
                @endphp
                <label class="topbar-date" title="Pilih tanggal untuk melihat transaksi harian">
                    <i class="fa-regular fa-calendar"></i>
                    <span>@userDate($tglPilihan)</span>
                    <i class="fa-solid fa-chevron-down"></i>
                    <input type="date" id="topDate" value="{{ $tglPilihan->toDateString() }}" aria-label="Pilih tanggal">
                </label>
                @php $adaBaru = \App\Models\Transaksi::where('created_at', '>', now()->subDay())->exists(); @endphp
                <div class="topbar-notif">
                    <button class="topbar-bell {{ $adaBaru ? 'has-new' : '' }}" type="button" aria-label="Notifikasi" aria-expanded="false" id="notifBtn">
                        <i class="fa-regular fa-bell"></i>
                        <span aria-hidden="true"></span>
                    </button>
                    <div class="notif-panel" id="notifPanel" hidden>
                        <h4>Transaksi terbaru</h4>
                        <div id="notifList"></div>
                    </div>
                </div>
                <a class="topbar-profile" href="{{ route('profile.edit') }}" aria-label="Buka pengaturan profil">
                    <span class="avatar">
                        @if(auth()->user()->avatar_path)
                            <img src="{{ route('profile.avatar') }}" alt="">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </span>
                    <span class="user-copy">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->email }}</small>
                    </span>
                    <i class="fa-solid fa-chevron-down"></i>
                </a>
            </div>
        </header>
        <script>
            (() => {
                const tgl = document.getElementById('topDate');
                if (tgl) {
                    tgl.addEventListener('click', () => tgl.showPicker?.());
                    tgl.addEventListener('change', () => { if (tgl.value) location.href = '{{ $tglTujuan }}' + tgl.value; });
                }

                const q = document.getElementById('topSearch'), box = document.getElementById('liveResults');
                if (q && box) {
                    let timer, ctl;
                    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
                    const cari = async () => {
                        const v = q.value.trim();
                        if (v.length < 2) { box.hidden = true; return; }
                        ctl?.abort(); ctl = new AbortController();
                        try {
                            const res = await fetch('{{ route('cari.data') }}?q=' + encodeURIComponent(v), { headers: { Accept: 'application/json' }, signal: ctl.signal });
                            const d = (await res.json()).data;
                            box.innerHTML = '';
                            d.data.slice(0, 6).forEach(t => {
                                const row = document.createElement('div'); row.className = 'live-item';
                                const a = document.createElement('span'); a.textContent = t.deskripsi;
                                const b = document.createElement('strong'); b.textContent = rp(t.jumlah); b.className = t.jenis === 'masuk' ? 'notif-in' : 'notif-out';
                                row.append(a, b); box.appendChild(row);
                            });
                            if (!d.data.length) box.innerHTML = '<div class="notif-empty">Tidak ada hasil.</div>';
                            const more = document.createElement('a'); more.className = 'live-more'; more.href = '{{ route('cari') }}?q=' + encodeURIComponent(v);
                            more.textContent = d.total + ' hasil, lihat semua'; box.appendChild(more);
                            box.hidden = false;
                        } catch (e) { if (e.name !== 'AbortError') box.hidden = true; }
                    };
                    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cari, 400); });
                    document.addEventListener('click', e => { if (!box.contains(e.target) && e.target !== q) box.hidden = true; });
                }

                const btn = document.getElementById('notifBtn'), panel = document.getElementById('notifPanel');
                if (!btn) return;
                const list = document.getElementById('notifList');
                const rp = n => Number(n).toLocaleString('id-ID');
                async function muat() {
                    list.innerHTML = '<div class="notif-empty">Memuat...</div>';
                    try {
                        const res = await fetch('{{ route('notifikasi') }}', { headers: { Accept: 'application/json' } });
                        const rows = (await res.json()).data;
                        list.innerHTML = '';
                        if (!rows.length) { list.innerHTML = '<div class="notif-empty">Belum ada transaksi.</div>'; return; }
                        rows.forEach(r => {
                            const el = document.createElement('div'); el.className = 'notif-item';
                            const l = document.createElement('div'); l.textContent = r.deskripsi;
                            const w = document.createElement('small'); w.textContent = r.waktu; l.appendChild(w);
                            const v = document.createElement('span'); v.className = r.jenis === 'masuk' ? 'notif-in' : 'notif-out';
                            v.textContent = (r.jenis === 'masuk' ? '+' : '−') + rp(r.jumlah);
                            el.append(l, v); list.appendChild(el);
                        });
                    } catch (e) { list.innerHTML = '<div class="notif-empty">Gagal memuat notifikasi.</div>'; }
                }
                btn.addEventListener('click', e => { e.stopPropagation(); panel.hidden = !panel.hidden; btn.setAttribute('aria-expanded', !panel.hidden); btn.classList.remove('has-new'); if (!panel.hidden) muat(); });
                document.addEventListener('click', e => { if (!panel.contains(e.target)) panel.hidden = true; });
            })();
        </script>
        <main class="dashboard-content">
            @yield('content')
        </main>
    </div>

    @if(session('success'))
        <div class="toast show" id="toast" role="status">
            <i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span>
        </div>
    @endif

    <script>
        window.setTimeout(() => {
            const toast = document.getElementById('toast');
            if (toast) toast.classList.remove('show');
        }, 3500);
    </script>
    <script src="{{ asset('js/format-amount-input.js') }}" defer></script>
    <div id="page-scripts">@stack('scripts')</div>
    <script src="{{ asset('js/ajax-forms.js') }}" defer></script>
</body>
</html>
