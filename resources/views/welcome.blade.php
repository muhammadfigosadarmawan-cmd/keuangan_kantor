<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keuangan Kantor</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800">
    <header class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 p-5">
        <strong class="text-lg">Keuangan Kantor</strong>
        <nav class="flex gap-2 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg px-4 py-2">Masuk</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Daftar</a>
            @endauth
        </nav>
    </header>
    <main class="mx-auto max-w-5xl px-5 py-12">
        <h1 class="max-w-2xl text-3xl font-bold sm:text-5xl">Catat pemasukan dan pengeluaran kantor dengan rapi</h1>
        <p class="mt-4 max-w-xl text-slate-600">Pantau transaksi, simpan bukti, dan unduh laporan keuangan dari satu tempat.</p>
        <div class="mt-10 grid gap-4 sm:grid-cols-3">
            @foreach ([['Transaksi', 'Catat uang masuk dan keluar beserta buktinya.'], ['Pencarian', 'Temukan transaksi langsung saat mengetik.'], ['Laporan', 'Lihat ringkasan, cetak, atau ekspor.']] as [$judul, $isi])
                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="font-semibold">{{ $judul }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $isi }}</p>
                </section>
            @endforeach
        </div>
    </main>
</body>
</html>
