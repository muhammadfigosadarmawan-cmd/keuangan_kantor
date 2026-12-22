<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date'],
        ]);
        $search = $filters['search'] ?? '';
        $tanggal = $filters['tanggal'] ?? null;

        $pemasukan = Transaksi::where('jenis', 'masuk')->sum('jumlah');
        $pengeluaran = Transaksi::where('jenis', 'keluar')->sum('jumlah');
        $jumlahTransaksi = Transaksi::count();

        $chartStart = now()->startOfMonth()->subMonths(5);
        $chartEnd = now()->endOfMonth();
        $cashflow = collect();

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $chartStart->copy()->addMonths($offset);
            $cashflow->put($month->format('Y-m'), [
                'label' => $month->locale('id')->translatedFormat('M'),
                'income' => 0,
                'expense' => 0,
            ]);
        }

        DB::table('transaksi')->whereNull('deleted_at')
            ->select('tanggal')
            ->selectRaw("SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as expense")
            ->whereBetween('tanggal', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->each(function ($row) use ($cashflow) {
                $monthKey = Carbon::parse($row->tanggal)->format('Y-m');
                $monthData = $cashflow->get($monthKey);

                if ($monthData !== null) {
                    $monthData['income'] += (int) $row->income;
                    $monthData['expense'] += (int) $row->expense;
                    $cashflow->put($monthKey, $monthData);
                }
            });

        $paymentMethods = DB::table('transaksi')->whereNull('deleted_at')
            ->select('bentuk')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('bentuk')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $transactionTypes = DB::table('transaksi')->whereNull('deleted_at')
            ->select('jenis')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $recentTransactionsQuery = Transaksi::query();

        if ($tanggal) {
            $recentTransactionsQuery->whereDate('tanggal', $tanggal);
        }

        if ($search !== '') {
            $recentTransactionsQuery->where(function (Builder $query) use ($search) {
                $query->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('bentuk', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw("CAST(id AS CHAR) LIKE ?", ['%' . $search . '%']);
            });
        }

        return view('dashboard', [
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'jumlahTransaksi' => $jumlahTransaksi,
            'search' => $search,
            'tanggal' => $tanggal,
            'cashflow' => $cashflow,
            'paymentMethods' => $paymentMethods,
            'transactionTypes' => $transactionTypes,
            'recentTransactions' => $recentTransactionsQuery
                ->latest('tanggal')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
