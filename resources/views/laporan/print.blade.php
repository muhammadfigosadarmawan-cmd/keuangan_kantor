<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Keuangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/laporan-print.css') }}">
</head>
<body>
    <main class="print-report">
        <header class="print-header">
            <p class="print-title">{{ $reportTitle }}</p>
            <h1>PT GRIYA MULYA LESTARI</h1>
            <p class="print-period">{{ $periodLabel }}</p>
            <button class="print-action" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </header>

        <section class="print-data">
            <table>
                <thead>
                    <tr>
                        <th class="number">No</th>
                        <th class="date">Tanggal</th>
                        <th class="description">Rincian</th>
                        <th class="bank">Bank</th>
                        <th class="transfer">Transfer/Tarik</th>
                        <th class="amount">Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $index => $transaksi)
                        @php
                            $isCash = preg_match('/tunai|cash/i', $transaksi->bentuk) === 1;
                            $description = ($includeType ? ($transaksi->jenis === 'masuk' ? 'Pemasukan: ' : 'Pengeluaran: ') : '')
                                . ($transaksi->kategori ? $transaksi->kategori . ' - ' : '')
                                . $transaksi->deskripsi;
                        @endphp
                        <tr>
                            <td class="number">{{ $index + 1 }}</td>
                            <td class="date">@userDate($transaksi->tanggal)</td>
                            <td>{{ $description }}</td>
                            <td class="bank">{{ $isCash ? 'CASH' : $transaksi->bentuk }}</td>
                            <td class="amount">@if(!$isCash)@moneyvalue($transaksi->jumlah)@endif</td>
                            <td class="amount">@money($transaksi->jumlah)</td>
                        </tr>
                    @empty
                        <tr><td class="print-empty" colspan="6">Tidak ada transaksi sesuai filter.</td></tr>
                    @endforelse
                </tbody>
                @if($transactions->isNotEmpty())
                    <tfoot>
                        <tr>
                            <th colspan="5">TOTAL PEMBAYARAN</th>
                            <th class="amount">@money($transactions->sum('jumlah'))</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </section>
        <footer class="print-footer">
            {{ number_format($transactions->count(), 0, ',', '.') }} baris ·
            Dicetak @userDate(now()), {{ now()->format('H:i') }}
        </footer>
    </main>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
