<?php

namespace Database\Seeders;

use App\Models\Transaksi;
use Illuminate\Database\Seeder;

class LaporanDemoSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            'Pembelian ATK kantor',
            'Pembayaran tagihan listrik',
            'Pembayaran tagihan internet',
            'Biaya konsumsi rapat',
            'Pembelian perlengkapan kebersihan',
            'Biaya transportasi operasional',
            'Pembayaran air kantor',
            'Perawatan printer',
            'Pembelian tinta printer',
            'Biaya kurir dokumen',
            'Pembelian kertas A4',
            'Biaya parkir kendaraan',
            'Perbaikan komputer kantor',
            'Pembayaran langganan aplikasi',
            'Biaya perjalanan dinas',
            'Pembelian alat tulis',
            'Biaya pemeliharaan kantor',
            'Pembayaran jasa kebersihan',
            'Pembelian kabel dan adaptor',
            'Biaya pengiriman barang',
        ];
        $banks = ['BNI', 'BRI', 'BCA', 'Mandiri', 'Cash'];

        foreach ($descriptions as $index => $description) {
            $date = now()->subDays(count($descriptions) - $index - 1)->startOfDay();
            $description = '[DEMO] ' . $description;

            Transaksi::firstOrCreate(
                [
                    'jenis' => 'keluar',
                    'lingkup' => 'kantor',
                    'tanggal' => $date,
                    'deskripsi' => $description,
                ],
                [
                    'jumlah' => 50000 + ($index * 12500),
                    'bentuk' => $banks[$index % count($banks)],
                ]
            );
        }
    }
}
