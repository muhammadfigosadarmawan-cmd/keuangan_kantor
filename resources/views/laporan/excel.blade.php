<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "Plus Jakarta Sans", "Segoe UI", sans-serif; color: #222; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 5px 7px; }
        .title, .company { border: 0; text-align: center; font-weight: bold; }
        .title { font-size: 14px; }
        .company { font-size: 12px; }
        .period { border: 0; text-align: center; font-size: 10px; }
        .columns th { background: #e6b800; text-align: center; }
        .number, .date, .bank { text-align: center; }
        .amount { text-align: right; }
        .total th { background: #f2f2f2; }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr><th class="title" colspan="6">{{ $reportTitle }}</th></tr>
            <tr><th class="company" colspan="6">PT GRIYA MULYA LESTARI</th></tr>
            <tr><td class="period" colspan="6">{{ $periodLabel }}</td></tr>
            <tr class="columns">
                <th>No</th>
                <th>Tanggal</th>
                <th>Rincian</th>
                <th>Bank</th>
                <th>Transfer/Tarik</th>
                <th>Bayar</th>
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
                <tr><td colspan="6">Tidak ada transaksi sesuai filter.</td></tr>
            @endforelse
        </tbody>
        @if($transactions->isNotEmpty())
            <tfoot>
                <tr class="total">
                    <th colspan="5">TOTAL PEMBAYARAN</th>
                    <th class="amount">@money($transactions->sum('jumlah'))</th>
                </tr>
                <tr>
                    <td colspan="6">{{ number_format($transactions->count(), 0, ',', '.') }} baris</td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
