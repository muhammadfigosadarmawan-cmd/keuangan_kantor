<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransaksiController extends Controller
{
    /**
     * Tampilkan halaman utama + data terfilter
     */
    public function index(Request $request)
    {
        $mode    = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', date('Y-m-d'));
        $jenis   = $request->get('jenis', 'semua');
        $search  = $request->get('search', '');

        $query = Transaksi::query()->where('lingkup', 'kantor');

        // Filter periode
        if ($mode === 'harian') {
            $query->whereDate('tanggal', $tanggal);
        } elseif ($mode === 'mingguan') {
            $start = date('Y-m-d', strtotime('sunday this week', strtotime($tanggal)));
            $end   = date('Y-m-d', strtotime('+6 days', strtotime($start)));
            $query->whereBetween('tanggal', [$start, $end]);
        } elseif ($mode === 'bulanan') {
            $query->whereYear('tanggal', date('Y', strtotime($tanggal)))
                  ->whereMonth('tanggal', date('n', strtotime($tanggal)));
        } elseif ($mode === 'tahunan') {
            $query->whereYear('tanggal', date('Y', strtotime($tanggal)));
        }

        // Filter jenis
        if (in_array($jenis, ['masuk', 'keluar'])) {
            $query->where('jenis', $jenis);
        }

        // Search
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                  ->orWhere('bentuk', 'like', "%{$search}%");
            });
        }

        $transaksi = (clone $query)->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        // Ringkasan (tanpa filter jenis/search)
        $ringkasanQuery = Transaksi::query()->where('lingkup', 'kantor');
        if ($mode === 'harian') {
            $ringkasanQuery->whereDate('tanggal', $tanggal);
        } elseif ($mode === 'mingguan') {
            $start = date('Y-m-d', strtotime('sunday this week', strtotime($tanggal)));
            $end   = date('Y-m-d', strtotime('+6 days', strtotime($start)));
            $ringkasanQuery->whereBetween('tanggal', [$start, $end]);
        } elseif ($mode === 'bulanan') {
            $ringkasanQuery->whereYear('tanggal', date('Y', strtotime($tanggal)))
                           ->whereMonth('tanggal', date('n', strtotime($tanggal)));
        } elseif ($mode === 'tahunan') {
            $ringkasanQuery->whereYear('tanggal', date('Y', strtotime($tanggal)));
        }

        $masuk  = (clone $ringkasanQuery)->where('jenis', 'masuk')->sum('jumlah');
        $keluar = (clone $ringkasanQuery)->where('jenis', 'keluar')->sum('jumlah');
        $jumlah = $ringkasanQuery->count();

        $chartStart = Carbon::now()->startOfMonth()->subMonths(5);
        $chartEnd = Carbon::now()->endOfMonth();
        $cashflow = collect();

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $chartStart->copy()->addMonths($offset);
            $cashflow->put($month->format('Y-m'), [
                'label' => $month->format('M'),
                'income' => 0,
                'expense' => 0,
            ]);
        }

        DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal', 'jenis')
            ->selectRaw('SUM(jumlah) as total')
            ->where('lingkup', 'kantor')
            ->whereBetween('tanggal', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->groupBy('tanggal', 'jenis')
            ->get()
            ->each(function ($row) use ($cashflow) {
                $monthKey = Carbon::parse($row->tanggal)->format('Y-m');
                if ($cashflow->has($monthKey)) {
                    $key = $row->jenis === 'masuk' ? 'income' : 'expense';
                    $monthData = $cashflow->get($monthKey);
                    $monthData[$key] += (int) $row->total;
                    $cashflow->put($monthKey, $monthData);
                }
            });

        $paymentMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'kantor')
            ->select('bentuk')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('bentuk')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
        $paymentTotal = Transaksi::where('lingkup', 'kantor')->count();

        return view('transaksi.index', compact(
            'transaksi', 'mode', 'tanggal', 'jenis', 'search',
            'masuk', 'keluar', 'jumlah', 'cashflow', 'paymentMethods', 'paymentTotal'
        ));
    }

    /**
     * Simpan transaksi baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis'     => 'required|in:masuk,keluar',
            'jumlah'    => 'required|integer|min:1',
            'tanggal'   => 'required|date',
            'bentuk'    => 'required|string|max:50',
            'deskripsi' => 'required|string',
            'bukti'     => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:5120',
        ]);

        $receipt = $validated['bukti'] ?? null;
        unset($validated['bukti']);

        if ($receipt instanceof UploadedFile) {
            $receiptPath = $receipt->store('bukti-pengeluaran', 'local');

            if ($receiptPath === false) {
                abort(500, 'Bukti transaksi gagal disimpan.');
            }

            $validated['bukti'] = $receiptPath;
        }

        $validated['lingkup'] = 'kantor';
        Transaksi::create($validated);

        if ($request->get('return_to') === 'pengeluaran') {
            return redirect()->route('pengeluaran.index', [
                'bulan' => $request->get('bulan', now()->format('Y-m')),
            ])->with('success', 'Pengeluaran berhasil disimpan!');
        }

        return redirect()->route('transaksi.index', [
            'mode'    => $request->get('mode', 'harian'),
            'tanggal' => $request->get('tanggal_kembali', $validated['tanggal']),
            'jenis'   => $validated['jenis'],
        ])->with('success', 'Transaksi berhasil disimpan!');
    }

    /**
     * Hapus satu transaksi
     */
    public function destroy(Transaksi $transaksi)
    {
        abort_unless($transaksi->lingkup === 'kantor', 404);
        $receiptPath = $transaksi->bukti;
        $transaksi->delete();

        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

        return redirect()->back()->with('success', 'Transaksi dihapus.');
    }

    /**
     * Hapus semua transaksi
     */
    public function destroyAll(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'in:HAPUS'],
        ], [
            'confirmation.required' => 'Ketik HAPUS untuk mengonfirmasi penghapusan.',
            'confirmation.in' => 'Konfirmasi harus berisi HAPUS.',
        ]);

        Transaksi::where('lingkup', 'kantor')->delete();
        return redirect()->route('transaksi.index')->with('success', 'Semua transaksi dihapus.');
    }
}
