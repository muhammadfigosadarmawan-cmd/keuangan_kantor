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

class PemasukanController extends Controller
{
    private const CATEGORIES = [
        'Invoice Jasa Proyek',
        'Retainer Jasa Konsultasi',
        'Pendapatan Operasional Lain',
        'Pendapatan Kas Masuk',
    ];

    private const DEFAULT_CATEGORY = 'Pendapatan Kas Masuk';

    public function index(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
        $now = now();
        $bulan = $filters['bulan'] ?? $now->format('Y-m');
        $search = $filters['search'] ?? '';
        $metode = $filters['metode'] ?? '';

        $allIncomes = Transaksi::query()->where('lingkup', 'kantor')->where('jenis', 'masuk');
        $totalPemasukan = (clone $allIncomes)->sum('jumlah');
        $jumlahTransaksi = (clone $allIncomes)->count();
        $pemasukanBulanIni = (clone $allIncomes)
            ->whereBetween('tanggal', [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
            ])
            ->sum('jumlah');

        $transaksi = $this->filteredIncomes($bulan, $search, $metode)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $chartStart = $now->copy()->startOfMonth()->subMonths(5);
        $chartEnd = $now->copy()->endOfMonth();
        $monthlyIncome = collect();

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $chartStart->copy()->addMonths($offset);
            $monthlyIncome->put($month->format('Y-m'), [
                'label' => $month->locale('id')->translatedFormat('M Y'),
                'amount' => 0,
            ]);
        }

        DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal')
            ->selectRaw('SUM(jumlah) as total')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'masuk')
            ->whereBetween('tanggal', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->each(function ($row) use ($monthlyIncome) {
                $monthKey = Carbon::parse($row->tanggal)->format('Y-m');
                $month = $monthlyIncome->get($monthKey);

                if ($month !== null) {
                    $month['amount'] += (int) $row->total;
                    $monthlyIncome->put($monthKey, $month);
                }
            });

        $categoryTotals = DB::table('transaksi')->whereNull('deleted_at')
            ->select('kategori')
            ->selectRaw('SUM(jumlah) as total')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'masuk')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get()
            ->groupBy(function ($row) {
                return $row->kategori ?: self::DEFAULT_CATEGORY;
            })
            ->map(function ($rows, $category) {
                return (object) [
                    'kategori' => $category,
                    'total' => $rows->sum('total'),
                ];
            })
            ->sortByDesc('total')
            ->take(5)
            ->values();

        $paymentMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'masuk')
            ->select('bentuk')
            ->distinct()
            ->orderBy('bentuk')
            ->pluck('bentuk');

        $paymentMethodTotals = DB::table('transaksi')->whereNull('deleted_at')
            ->where('lingkup', 'kantor')
            ->where('jenis', 'masuk')
            ->select('bentuk')
            ->selectRaw('COUNT(*) as transactions')
            ->selectRaw('SUM(jumlah) as total')
            ->groupBy('bentuk')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('pemasukan.index', [
            'transaksi' => $transaksi,
            'bulan' => $bulan,
            'search' => $search,
            'metode' => $metode,
            'totalPemasukan' => $totalPemasukan,
            'pemasukanBulanIni' => $pemasukanBulanIni,
            'jumlahTransaksi' => $jumlahTransaksi,
            'rataRataPemasukan' => $jumlahTransaksi > 0 ? (int) round($totalPemasukan / $jumlahTransaksi) : 0,
            'monthlyIncome' => $monthlyIncome,
            'categoryTotals' => $categoryTotals,
            'paymentMethods' => $paymentMethods,
            'paymentMethodTotals' => $paymentMethodTotals,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->incomeRules());
        $receipt = $validated['bukti'] ?? null;
        unset($validated['bukti']);

        if ($receipt instanceof UploadedFile) {
            $validated['bukti'] = $this->storeReceipt($receipt);
        }

        $validated['jenis'] = 'masuk';
        $validated['lingkup'] = 'kantor';
        Transaksi::create($validated);

        return redirect()
            ->route('pemasukan.index', ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')])
            ->with('success', 'Pemasukan berhasil disimpan.');
    }

    public function update(Request $request, Transaksi $transaksi)
    {
        $this->ensureIncome($transaksi);
        $validated = $request->validate($this->incomeRules());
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
            ->route('pemasukan.index', ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')])
            ->with('success', 'Pemasukan berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaksi $transaksi)
    {
        $this->ensureIncome($transaksi);
        $filters = $this->validatedListFilters($request);
        $receiptPath = $transaksi->bukti;
        $transaksi->delete();

        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

        return redirect()
            ->route('pemasukan.index', $filters)
            ->with('success', 'Pemasukan berhasil dihapus.');
    }

    public function downloadReceipt(Transaksi $transaksi)
    {
        $this->ensureIncome($transaksi);

        abort_unless($transaksi->bukti && Storage::disk('local')->exists($transaksi->bukti), 404);

        return Storage::disk('local')->download($transaksi->bukti, basename($transaksi->bukti));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedListFilters($request);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $query = $this->filteredIncomes(
            $month,
            $filters['search'] ?? '',
            $filters['metode'] ?? ''
        );
        $transactions = $query->orderBy('tanggal')->orderBy('id')->get();
        $documents = app(FinancialReportDocument::class);

        return $documents->excel(
            $transactions,
            $documents->monthTitle('PEMASUKAN', $month),
            $documents->monthLabel($month),
            'pemasukan.xls'
        );
    }

    public function print(Request $request)
    {
        $filters = $this->validatedListFilters($request);
        $month = $filters['bulan'] ?? now()->format('Y-m');
        $transactions = $this->filteredIncomes(
            $month,
            $filters['search'] ?? '',
            $filters['metode'] ?? ''
        )->orderBy('tanggal')->orderBy('id')->get();
        $documents = app(FinancialReportDocument::class);

        return $documents->print(
            $transactions,
            $documents->monthTitle('PEMASUKAN', $month),
            $documents->monthLabel($month)
        );
    }

    private function incomeRules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'kategori' => ['nullable', Rule::in(self::CATEGORIES)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['required', 'string', 'max:1000'],
            'bentuk' => ['required', 'string', 'max:50'],
            'bukti' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ];
    }

    private function filteredIncomes(string $bulan, string $search, string $metode): Builder
    {
        $query = Transaksi::query()->where('lingkup', 'kantor')->where('jenis', 'masuk');

        if ($bulan !== 'all') {
            $month = Carbon::createFromFormat('Y-m', $bulan);
            $query->whereBetween('tanggal', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        if ($metode !== '') {
            $query->where('bentuk', $metode);
        }

        return $query;
    }

    private function validatedListFilters(Request $request): array
    {
        return $request->validate([
            'bulan' => ['nullable', 'regex:/^(all|\d{4}-(0[1-9]|1[0-2]))$/'],
            'search' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function storeReceipt(UploadedFile $receipt): string
    {
        $path = $receipt->store('bukti-transaksi', 'local');

        if ($path === false) {
            abort(500, 'Bukti transaksi gagal disimpan.');
        }

        return $path;
    }

    private function ensureIncome(Transaksi $transaksi): void
    {
        abort_unless($transaksi->lingkup === 'kantor' && $transaksi->jenis === 'masuk', 404);
    }

}
