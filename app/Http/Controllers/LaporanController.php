<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\FinancialReportDocument;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    private const ENTITIES = [
        'kantor' => 'Keuangan Umum',
        'direktur' => 'Keuangan Direktur',
        'komisaris' => 'Keuangan Komisaris',
    ];

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        [$startDate, $endDate] = $this->dateRange($filters);
        $periodLabel = $this->periodLabel($filters, $startDate, $endDate);
        $reportQuery = $this->filteredTransactions($filters, $startDate, $endDate);

        $pemasukan = (clone $reportQuery)->where('jenis', 'masuk')->sum('jumlah');
        $pengeluaran = (clone $reportQuery)->where('jenis', 'keluar')->sum('jumlah');
        $jumlahTransaksi = (clone $reportQuery)->count();

        $entityTotals = DB::table('transaksi')->whereNull('deleted_at')
            ->select('lingkup')
            ->selectRaw("SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as expense")
            ->selectRaw('COUNT(*) as transactions')
            ->whereBetween('tanggal', [$startDate->toDateTimeString(), $endDate->toDateTimeString()]);

        if (($filters['search'] ?? '') !== '') {
            $entityTotals->where(function (QueryBuilder $query) use ($filters) {
                $search = $filters['search'];
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        $entityTotals = $entityTotals->groupBy('lingkup')->get()->keyBy('lingkup');

        $portfolios = collect(self::ENTITIES)->map(function ($label, $scope) use ($entityTotals) {
            $totals = $entityTotals->get($scope);
            $income = (int) ($totals->income ?? 0);
            $expense = (int) ($totals->expense ?? 0);

            return [
                'scope' => $scope,
                'label' => $label,
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
                'transactions' => (int) ($totals->transactions ?? 0),
            ];
        })->values();

        [$chartCashflow, $chartBucketLabel] = $this->chartCashflow($filters, $endDate);

        $methodTotal = (int) (clone $reportQuery)->sum('jumlah');
        $paymentMethods = (clone $reportQuery)
            ->select('bentuk')
            ->selectRaw('COUNT(*) as transactions')
            ->selectRaw('SUM(jumlah) as total')
            ->groupBy('bentuk')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($method) use ($methodTotal) {
                $method->share = $methodTotal > 0 ? round($method->total / $methodTotal * 100) : 0;
                return $method;
            });

        $recentTransactions = (clone $reportQuery)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('laporan.index', [
            'filters' => $filters,
            'periodLabel' => $periodLabel,
            'pemasukan' => (int) $pemasukan,
            'pengeluaran' => (int) $pengeluaran,
            'saldo' => (int) $pemasukan - (int) $pengeluaran,
            'jumlahTransaksi' => $jumlahTransaksi,
            'portfolios' => $portfolios,
            'chartCashflow' => $chartCashflow,
            'chartBucketLabel' => $chartBucketLabel,
            'paymentMethods' => $paymentMethods,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);
        [$startDate, $endDate] = $this->dateRange($filters);
        $transactions = $this->filteredTransactions($filters, $startDate, $endDate)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
        $documents = app(FinancialReportDocument::class);
        $reportName = $this->reportName($filters);
        $periodLabel = $this->periodLabel($filters, $startDate, $endDate);

        return $documents->excel(
            $transactions,
            $documents->periodTitle($reportName, $periodLabel),
            $periodLabel,
            'laporan-keuangan.xls',
            ($filters['jenis'] ?? 'semua') === 'semua'
        );
    }

    public function print(Request $request)
    {
        $filters = $this->validatedFilters($request);
        [$startDate, $endDate] = $this->dateRange($filters);
        $transactions = $this->filteredTransactions($filters, $startDate, $endDate)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
        $documents = app(FinancialReportDocument::class);
        $reportName = $this->reportName($filters);
        $periodLabel = $this->periodLabel($filters, $startDate, $endDate);

        return $documents->print(
            $transactions,
            $documents->periodTitle($reportName, $periodLabel),
            $periodLabel,
            ($filters['jenis'] ?? 'semua') === 'semua'
        );
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'periode' => ['nullable', Rule::in(['harian', 'mingguan', 'bulanan', 'tahunan', 'custom'])],
            'tanggal' => ['nullable', 'date'],
            'mulai' => ['nullable', 'required_if:periode,custom', 'date'],
            'akhir' => ['nullable', 'required_if:periode,custom', 'date', 'after_or_equal:mulai'],
            'entitas' => ['nullable', Rule::in(['semua', ...array_keys(self::ENTITIES)])],
            'jenis' => ['nullable', Rule::in(['semua', 'masuk', 'keluar'])],
            'grafik' => ['nullable', Rule::in(['7d', '1m', '3m', '6m', '1y', 'all'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function chartCashflow(array $filters, Carbon $reportEndDate): array
    {
        $range = $filters['grafik'] ?? '6m';
        $chartEnd = ($filters['periode'] ?? 'bulanan') === 'custom'
            ? $reportEndDate->copy()->endOfDay()
            : Carbon::parse($filters['tanggal'] ?? now()->toDateString())->endOfDay();
        $interval = 'month';
        $bucketLabel = 'bulan';

        if ($range === '7d') {
            $chartStart = $chartEnd->copy()->startOfDay()->subDays(6);
            $interval = 'day';
            $bucketLabel = 'hari';
        } elseif ($range === '1m') {
            $chartStart = $chartEnd->copy()->startOfDay()->subDays(29);
            $interval = 'week';
            $bucketLabel = 'minggu';
        } elseif ($range === '3m') {
            $chartStart = $chartEnd->copy()->startOfDay()->subDays(89);
            $interval = 'week';
            $bucketLabel = 'minggu';
        } elseif ($range === '6m') {
            $chartStart = $chartEnd->copy()->startOfMonth()->subMonths(5);
        } elseif ($range === '1y') {
            $chartStart = $chartEnd->copy()->startOfMonth()->subMonths(11);
        } else {
            $boundsQuery = DB::table('transaksi')->whereNull('deleted_at');

            if (($filters['entitas'] ?? 'semua') !== 'semua') {
                $boundsQuery->where('lingkup', $filters['entitas']);
            }

            if (($filters['jenis'] ?? 'semua') !== 'semua') {
                $boundsQuery->where('jenis', $filters['jenis']);
            }

            if (($filters['search'] ?? '') !== '') {
                $boundsQuery->where(function (QueryBuilder $query) use ($filters) {
                    $search = $filters['search'];
                    $query->where('deskripsi', 'like', '%' . $search . '%')
                        ->orWhere('bentuk', 'like', '%' . $search . '%')
                        ->orWhere('kategori', 'like', '%' . $search . '%')
                        ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
                });
            }

            $bounds = (array) ($boundsQuery
                ->selectRaw('MIN(tanggal) as earliest, MAX(tanggal) as latest')
                ->first());

            $chartStart = isset($bounds['earliest'])
                ? Carbon::parse($bounds['earliest'])->startOfMonth()
                : $chartEnd->copy()->startOfMonth();
            $chartEnd = isset($bounds['latest'])
                ? Carbon::parse($bounds['latest'])->endOfDay()
                : $chartEnd;
        }

        $chartCashflow = collect();
        $cursor = $interval === 'month'
            ? $chartStart->copy()->startOfMonth()
            : $chartStart->copy()->startOfDay();

        while ($cursor->lte($chartEnd)) {
            $key = $interval === 'month' ? $cursor->format('Y-m') : $cursor->toDateString();
            $labelFormat = $interval === 'month' ? 'M Y' : 'd M';
            $chartCashflow->put($key, [
                'label' => $cursor->locale('id')->translatedFormat($labelFormat),
                'income' => 0,
                'expense' => 0,
            ]);

            if ($interval === 'month') {
                $cursor->addMonth();
            } elseif ($interval === 'week') {
                $cursor->addDays(7);
            } else {
                $cursor->addDay();
            }
        }

        $dailyCashflow = DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal')
            ->selectRaw("SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as expense")
            ->whereBetween('tanggal', [$chartStart->toDateTimeString(), $chartEnd->toDateTimeString()]);

        if (($filters['entitas'] ?? 'semua') !== 'semua') {
            $dailyCashflow->where('lingkup', $filters['entitas']);
        }

        if (($filters['jenis'] ?? 'semua') !== 'semua') {
            $dailyCashflow->where('jenis', $filters['jenis']);
        }

        if (($filters['search'] ?? '') !== '') {
            $dailyCashflow->where(function (QueryBuilder $query) use ($filters) {
                $search = $filters['search'];
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        $dailyCashflow->groupBy('tanggal')->orderBy('tanggal')->get()
            ->each(function ($row) use ($chartCashflow, $chartStart, $interval) {
                $date = Carbon::parse($row->tanggal)->startOfDay();

                if ($interval === 'week') {
                    $weekOffset = intdiv((int) $chartStart->diffInDays($date), 7);
                    $key = $chartStart->copy()->addDays($weekOffset * 7)->toDateString();
                } elseif ($interval === 'month') {
                    $key = $date->format('Y-m');
                } else {
                    $key = $date->toDateString();
                }

                $bucket = $chartCashflow->get($key);

                if ($bucket !== null) {
                    $bucket['income'] += (int) $row->income;
                    $bucket['expense'] += (int) $row->expense;
                    $chartCashflow->put($key, $bucket);
                }
            });

        return [$chartCashflow, $bucketLabel];
    }

    private function dateRange(array $filters): array
    {
        $period = $filters['periode'] ?? 'bulanan';

        if ($period === 'custom') {
            return [
                Carbon::parse($filters['mulai'])->startOfDay(),
                Carbon::parse($filters['akhir'])->endOfDay(),
            ];
        }

        $date = Carbon::parse($filters['tanggal'] ?? now()->toDateString());

        if ($period === 'harian') {
            return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
        }

        if ($period === 'mingguan') {
            return [
                $date->copy()->startOfWeek(CarbonInterface::SUNDAY),
                $date->copy()->endOfWeek(CarbonInterface::SATURDAY),
            ];
        }

        if ($period === 'tahunan') {
            return [$date->copy()->startOfYear(), $date->copy()->endOfYear()];
        }

        return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
    }

    private function periodLabel(array $filters, Carbon $startDate, Carbon $endDate): string
    {
        $period = $filters['periode'] ?? 'bulanan';
        $startLabel = $startDate->copy()->locale('id')->translatedFormat('d F Y');
        $endLabel = $endDate->copy()->locale('id')->translatedFormat('d F Y');

        if ($period === 'harian') {
            return 'Harian - ' . $startLabel;
        }

        if ($period === 'mingguan') {
            return 'Minggu ' . $startLabel . ' sampai ' . $endLabel;
        }

        if ($period === 'tahunan') {
            return 'Tahun ' . $startDate->format('Y');
        }

        if ($period === 'custom') {
            return 'Periode ' . $startLabel . ' sampai ' . $endLabel;
        }

        return 'Bulan ' . $startDate->copy()->locale('id')->translatedFormat('F Y');
    }

    private function filteredTransactions(array $filters, Carbon $startDate, Carbon $endDate): Builder
    {
        $query = Transaksi::query()
            ->whereBetween('tanggal', [$startDate->toDateTimeString(), $endDate->toDateTimeString()]);

        if (($filters['entitas'] ?? 'semua') !== 'semua') {
            $query->where('lingkup', $filters['entitas']);
        }

        if (($filters['jenis'] ?? 'semua') !== 'semua') {
            $query->where('jenis', $filters['jenis']);
        }

        if (($filters['search'] ?? '') !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search) {
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        return $query;
    }

    private function reportName(array $filters): string
    {
        return [
            'semua' => 'LAPORAN KEUANGAN',
            'masuk' => 'PEMASUKAN',
            'keluar' => 'PENGELUARAN',
        ][$filters['jenis'] ?? 'semua'];
    }
}
