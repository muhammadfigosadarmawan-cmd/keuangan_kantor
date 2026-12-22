<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cari Transaksi</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800">
<main class="mx-auto max-w-4xl p-4 sm:p-8">
    <a href="{{ route('dashboard') }}" class="text-sm text-blue-600 hover:underline">&larr; Kembali ke dashboard</a>
    <h1 class="mt-2 mb-4 text-2xl font-bold">Cari Transaksi</h1>
    <div class="mb-4 flex flex-col gap-2 sm:flex-row">
        <input id="q" type="search" placeholder="Cari deskripsi..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
        <select id="jenis" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua</option><option value="masuk">Pemasukan</option><option value="keluar">Pengeluaran</option>
        </select>
    </div>
    <div id="status" class="mb-2 text-sm text-slate-500"></div>
    <div class="overflow-x-auto rounded-lg border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100"><tr><th class="p-3">Tanggal</th><th class="p-3">Deskripsi</th><th class="p-3">Jenis</th><th class="p-3 text-right">Jumlah</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>
    <div class="mt-4 flex items-center justify-between text-sm">
        <button id="prev" class="rounded border px-3 py-1 disabled:opacity-40">Sebelumnya</button>
        <span id="page"></span>
        <button id="next" class="rounded border px-3 py-1 disabled:opacity-40">Berikutnya</button>
    </div>
</main>
<script>
const $ = id => document.getElementById(id);
const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
let page = 1, controller, timer;

async function load() {
    controller?.abort();                       // batalkan request lama (anti race condition)
    controller = new AbortController();
    $('status').textContent = 'Memuat...';
    const params = new URLSearchParams({ q: $('q').value, jenis: $('jenis').value, page });
    try {
        const res = await fetch('{{ route('cari.data') }}?' + params, {
            headers: { Accept: 'application/json' }, signal: controller.signal,
        });
        if (res.status === 401) return location.href = '{{ route('login') }}';
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Gagal memuat data.');
        const d = json.data;
        $('rows').innerHTML = d.data.map(t => `<tr class="border-t">
            <td class="p-3">${t.tanggal.slice(0, 10)}</td><td class="p-3"></td>
            <td class="p-3">${t.jenis === 'masuk' ? 'Pemasukan' : 'Pengeluaran'}</td>
            <td class="p-3 text-right">${rupiah(t.jumlah)}</td></tr>`).join('') ||
            '<tr><td colspan="4" class="p-6 text-center text-slate-400">Tidak ada data.</td></tr>';
        [...$('rows').rows].forEach((tr, i) => { if (d.data[i]) tr.cells[1].textContent = d.data[i].deskripsi; }); // textContent: anti XSS
        $('page').textContent = `Halaman ${d.current_page} dari ${d.last_page}`;
        $('prev').disabled = d.current_page <= 1; $('next').disabled = d.current_page >= d.last_page;
        $('status').textContent = `${d.total} transaksi ditemukan`;
    } catch (e) {
        if (e.name !== 'AbortError') $('status').textContent = e.message;
    }
}
const debounced = () => { clearTimeout(timer); timer = setTimeout(() => { page = 1; load(); }, 400); };
$('q').addEventListener('input', debounced);
$('jenis').addEventListener('change', debounced);
$('prev').onclick = () => { page--; load(); };
$('next').onclick = () => { page++; load(); };
$('q').value = new URLSearchParams(location.search).get('q') || '';
load();
</script>
</body>
</html>
