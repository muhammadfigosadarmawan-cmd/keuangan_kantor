<?php

namespace App\Services;

use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FinancialReportDocument
{
    public function excel(
        Collection $transactions,
        string $reportTitle,
        string $periodLabel,
        string $filename,
        bool $includeType = false
    ): Response {
        $transactions->each(function (Transaksi $transaksi) {
            $transaksi->deskripsi = $this->safeSpreadsheetText($transaksi->deskripsi);
            $transaksi->bentuk = $this->safeSpreadsheetText($transaksi->bentuk);
            $transaksi->kategori = $transaksi->kategori
                ? $this->safeSpreadsheetText($transaksi->kategori)
                : null;
        });

        return response()
            ->view('laporan.excel', compact('transactions', 'reportTitle', 'periodLabel', 'includeType'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function print(
        Collection $transactions,
        string $reportTitle,
        string $periodLabel,
        bool $includeType = false
    ): View {
        return view('laporan.print', compact('transactions', 'reportTitle', 'periodLabel', 'includeType'));
    }

    public function monthTitle(string $reportName, string $month): string
    {
        if ($month === 'all') {
            return strtoupper($reportName . ' - SEMUA PERIODE');
        }

        $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth();

        return strtoupper($reportName . ' PER ' . $monthEnd->locale('id')->translatedFormat('d F Y'));
    }

    public function monthLabel(string $month): string
    {
        if ($month === 'all') {
            return 'Semua periode';
        }

        return Carbon::createFromFormat('Y-m', $month)
            ->locale('id')
            ->translatedFormat('F Y');
    }

    public function periodTitle(string $reportName, string $periodLabel): string
    {
        return strtoupper($reportName . ' - ' . $periodLabel);
    }

    private function safeSpreadsheetText(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'" . $value : $value;
    }
}
