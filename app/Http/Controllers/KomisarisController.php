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
use Illuminate\Validation\Rule;

class KomisarisController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'jenis' => ['nullable', Rule::in(['semua', 'masuk', 'keluar'])],
            'metode' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $bulan = $filters['bulan'] ?? now()->format('Y-m');
        $jenis = $filters['jenis'] ?? 'semua';
        $metode = $filters['metode'] ?? '';
        $search = $filters['search'] ?? '';

        $komisarisLedger = Transaksi::query()->where('lingkup', 'komisaris');
        $pemasukan = (clone $komisarisLedger)->where('jenis', 'masuk')->sum('jumlah');
        $pengeluaran = (clone $komisarisLedger)->where('jenis', 'keluar')->sum('jumlah');
        $jumlahMasuk = (clone $komisarisLedger)->where('jenis', 'masuk')->count();
        $jumlahKeluar = (clone $komisarisLedger)->where('jenis', 'keluar')->count();
        $saldo = $pemasukan - $pengeluaran;

        $transaksi = $this->filteredTransactions($bulan, $jenis, $metode, $search)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $trendStart = now()->startOfMonth()->subMonths(5);
        $trendEnd = now()->endOfMonth();
        $monthlyCashflow = collect();

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $trendStart->copy()->addMonths($offset);
            $monthlyCashflow->put($month->format('Y-m'), [
                'label' => $month->locale('id')->translatedFormat('M'),
                'income' => 0,
                'expense' => 0,
            ]);
        }

        DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal')
            ->selectRaw("SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as expense")
            ->where('lingkup', 'komisaris')
            ->whereBetween('tanggal', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->each(function ($row) use ($monthlyCashflow) {
                $monthKey = Carbon::parse($row->tanggal)->format('Y-m');
                $month = $monthlyCashflow->get($monthKey);

                if ($month !== null) {
                    $month['income'] += (int) $row->income;
                    $month['expense'] += (int) $row->expense;
                    $monthlyCashflow->put($monthKey, $month);
                }
            });

        $categoryTotals = DB::table('transaksi')->whereNull('deleted_at')
            ->select('jenis', 'kategori')
            ->selectRaw('SUM(jumlah) as total')
            ->where('lingkup', 'komisaris')
            ->groupBy('jenis', 'kategori')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $row->kategori = $row->kategori ?: 'Kategori lainnya';
                return $row;
            });

        $paymentMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'komisaris')
            ->select('bentuk')
            ->distinct()
            ->orderBy('bentuk')
            ->pluck('bentuk');

        return view('komisaris.index', [
            'transaksi' => $transaksi,
            'bulan' => $bulan,
            'jenis' => $jenis,
            'metode' => $metode,
            'search' => $search,
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'saldo' => $saldo,
            'jumlahMasuk' => $jumlahMasuk,
            'jumlahKeluar' => $jumlahKeluar,
            'jumlahTransaksi' => $jumlahMasuk + $jumlahKeluar,
            'monthlyCashflow' => $monthlyCashflow,
            'categoryTotals' => $categoryTotals,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->transactionRules());
        $receipt = $validated['bukti'] ?? null;
        unset($validated['bukti']);

        if ($receipt instanceof UploadedFile) {
            $validated['bukti'] = $this->storeReceipt($receipt);
        }

        $validated['lingkup'] = 'komisaris';
        Transaksi::create($validated);

        return redirect()
            ->route('komisaris.index')
            ->with('success', 'Transaksi Komisaris berhasil disimpan.');
    }

    public function update(Request $request, Transaksi $transaksi)
    {
        $this->ensureKomisarisTransaction($transaksi);
        $validated = $request->validate($this->transactionRules());
        $receipt = $validated['bukti'] ?? null;
        unset($validated['bukti']);

        if ($receipt instanceof UploadedFile) {
            $newReceiptPath = $this->storeReceipt($receipt);
            $oldReceiptPath = $transaksi->bukti;
            $validated['bukti'] = $newReceiptPath;
        }

        $transaksi->update($validated);

        if (isset($oldReceiptPath) && $oldReceiptPath) {
            Storage::disk('local')->delete($oldReceiptPath);
        }

        return redirect()
            ->route('komisaris.index')
            ->with('success', 'Transaksi Komisaris berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaksi $transaksi)
    {
        $this->ensureKomisarisTransaction($transaksi);
        $filters = $this->validatedListFilters($request);
        $receiptPath = $transaksi->bukti;
        $transaksi->delete();

        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

        return redirect()
            ->route('komisaris.index', $filters)
            ->with('success', 'Transaksi Komisaris berhasil dihapus.');
    }

    public function downloadReceipt(Transaksi $transaksi)
    {
        $this->ensureKomisarisTransaction($transaksi);

        abort_unless($transaksi->bukti && Storage::disk('local')->exists($transaksi->bukti), 404);

        return Storage::disk('local')->download($transaksi->bukti, basename($transaksi->bukti));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedListFilters($request);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $type = $filters['jenis'] ?? 'semua';
        $query = $this->filteredTransactions(
            $month,
            $type,
            $filters['metode'] ?? '',
            $filters['search'] ?? ''
        );
        $transactions = $query->orderBy('tanggal')->orderBy('id')->get();
        $reportName = $type === 'masuk'
            ? 'PEMASUKAN KOMISARIS'
            : ($type === 'keluar' ? 'PENGELUARAN KOMISARIS' : 'KEUANGAN KOMISARIS');
        $documents = app(FinancialReportDocument::class);

        return $documents->excel(
            $transactions,
            $documents->monthTitle($reportName, $month),
            $documents->monthLabel($month),
            'laporan-keuangan-komisaris.xls',
            $type === 'semua'
        );
    }

    public function print(Request $request)
    {
        $filters = $this->validatedListFilters($request);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $type = $filters['jenis'] ?? 'semua';
        $transactions = $this->filteredTransactions(
            $month,
            $type,
            $filters['metode'] ?? '',
            $filters['search'] ?? ''
        )->orderBy('tanggal')->orderBy('id')->get();
        $reportName = $type === 'masuk'
            ? 'PEMASUKAN KOMISARIS'
            : ($type === 'keluar' ? 'PENGELUARAN KOMISARIS' : 'KEUANGAN KOMISARIS');
        $documents = app(FinancialReportDocument::class);

        return $documents->print(
            $transactions,
            $documents->monthTitle($reportName, $month),
            $documents->monthLabel($month),
            $type === 'semua'
        );
    }

    private function transactionRules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'bentuk' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string', 'max:1000'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ];
    }

    private function filteredTransactions(
        string $bulan,
        string $jenis,
        string $metode,
        string $search
    ): Builder {
        $query = Transaksi::query()->where('lingkup', 'komisaris');

        if ($bulan !== 'all') {
            $month = Carbon::createFromFormat('Y-m', $bulan);
            $query->whereBetween('tanggal', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]);
        }

        if (in_array($jenis, ['masuk', 'keluar'], true)) {
            $query->where('jenis', $jenis);
        }

        if ($metode !== '') {
            $query->where('bentuk', $metode);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        return $query;
    }

    private function validatedListFilters(Request $request): array
    {
        return $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'jenis' => ['nullable', Rule::in(['semua', 'masuk', 'keluar'])],
            'metode' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function storeReceipt(UploadedFile $receipt): string
    {
        $path = $receipt->store('bukti-komisaris', 'local');

        if ($path === false) {
            abort(500, 'Bukti transaksi Komisaris gagal disimpan.');
        }

        return $path;
    }

    private function ensureKomisarisTransaction(Transaksi $transaksi): void
    {
        abort_unless($transaksi->lingkup === 'komisaris', 404);
    }

}
