<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\FinancialReportDocument;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PengeluaranController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
        $bulan = $filters['bulan'] ?? now()->format('Y-m');
        $search = $filters['search'] ?? '';
        $metode = $filters['metode'] ?? '';

        $pengeluaranQuery = Transaksi::query()->where('lingkup', 'kantor')->where('jenis', 'keluar');
        $totalPengeluaran = (clone $pengeluaranQuery)->sum('jumlah');
        $jumlahTransaksi = (clone $pengeluaranQuery)->count();
        $pengeluaranBulanIni = (clone $pengeluaranQuery)
            ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('jumlah');

        $transaksi = $this->filteredExpenses($bulan, $search, $metode)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $trendStart = now()->startOfMonth()->subMonths(5);
        $trendEnd = now()->endOfMonth();
        $monthlyExpenses = collect();

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $trendStart->copy()->addMonths($offset);
            $monthlyExpenses->put($month->format('Y-m'), [
                'label' => $month->locale('id')->translatedFormat('M'),
                'amount' => 0,
            ]);
        }

        DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal')
            ->selectRaw('SUM(jumlah) as total')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'keluar')
            ->whereBetween('tanggal', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->each(function ($row) use ($monthlyExpenses) {
                $monthKey = Carbon::parse($row->tanggal)->format('Y-m');
                $month = $monthlyExpenses->get($monthKey);

                if ($month !== null) {
                    $month['amount'] += (int) $row->total;
                    $monthlyExpenses->put($monthKey, $month);
                }
            });

        $paymentMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'kantor')
            ->select('bentuk')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(jumlah) as amount')
            ->where('jenis', 'keluar')
            ->groupBy('bentuk')
            ->orderByDesc('amount')
            ->limit(5)
            ->get();
        $expenseMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'keluar')
            ->distinct()
            ->orderBy('bentuk')
            ->pluck('bentuk');

        return view('pengeluaran.index', [
            'transaksi' => $transaksi,
            'bulan' => $bulan,
            'search' => $search,
            'metode' => $metode,
            'totalPengeluaran' => $totalPengeluaran,
            'pengeluaranBulanIni' => $pengeluaranBulanIni,
            'jumlahTransaksi' => $jumlahTransaksi,
            'rataRataPengeluaran' => $jumlahTransaksi > 0 ? (int) round($totalPengeluaran / $jumlahTransaksi) : 0,
            'monthlyExpenses' => $monthlyExpenses,
            'paymentMethods' => $paymentMethods,
            'expenseMethods' => $expenseMethods,
        ]);
    }

    public function update(Request $request, Transaksi $transaksi)
    {
        abort_unless($transaksi->lingkup === 'kantor' && $transaksi->jenis === 'keluar', 404);

        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'bentuk' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string', 'max:1000'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ]);

        $receipt = $validated['bukti'] ?? null;
        unset($validated['bukti']);

        if ($receipt instanceof UploadedFile) {
            $newReceiptPath = $receipt->store('bukti-pengeluaran', 'local');
            if ($newReceiptPath === false) {
                abort(500, 'Bukti transaksi gagal disimpan.');
            }

            $oldReceiptPath = $transaksi->bukti;
            $validated['bukti'] = $newReceiptPath;
        }

        $validated['jenis'] = 'keluar';
        $validated['lingkup'] = 'kantor';
        $transaksi->update($validated);

        if (isset($oldReceiptPath) && $oldReceiptPath) {
            Storage::disk('local')->delete($oldReceiptPath);
        }

        $redirectFilters = ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')];
        foreach (['search', 'metode'] as $filter) {
            if (($filters[$filter] ?? '') !== '') {
                $redirectFilters[$filter] = $filters[$filter];
            }
        }

        return redirect()
            ->route('pengeluaran.index', $redirectFilters)
            ->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $query = $this->filteredExpenses(
            $month,
            $filters['search'] ?? '',
            $filters['metode'] ?? ''
        );
        $transactions = $query->orderBy('tanggal')->orderBy('id')->get();
        $documents = app(FinancialReportDocument::class);

        return $documents->excel(
            $transactions,
            $documents->monthTitle('PENGELUARAN', $month),
            $documents->monthLabel($month),
            'pengeluaran.xls'
        );
    }

    public function print(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $transactions = $this->filteredExpenses(
            $month,
            $filters['search'] ?? '',
            $filters['metode'] ?? ''
        )->orderBy('tanggal')->orderBy('id')->get();
        $documents = app(FinancialReportDocument::class);

        return $documents->print(
            $transactions,
            $documents->monthTitle('PENGELUARAN', $month),
            $documents->monthLabel($month)
        );
    }

    public function downloadReceipt(Transaksi $transaksi)
    {
        abort_unless($transaksi->lingkup === 'kantor' && $transaksi->jenis === 'keluar', 404);
        abort_unless($transaksi->bukti && Storage::disk('local')->exists($transaksi->bukti), 404);

        return Storage::disk('local')->download($transaksi->bukti, basename($transaksi->bukti));
    }

    private function filteredExpenses(string $bulan, string $search, string $metode): Builder
    {
        $query = Transaksi::query()->where('lingkup', 'kantor')->where('jenis', 'keluar');

        if ($bulan !== 'all') {
            $month = Carbon::createFromFormat('Y-m', $bulan);
            $query->whereBetween('tanggal', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%');
            });
        }

        if ($metode !== '') {
            $query->where('bentuk', $metode);
        }

        return $query;
    }

}
