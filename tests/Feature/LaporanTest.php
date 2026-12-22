<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\LaporanDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_totals_and_transactions_follow_entity_and_date_filters(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $this->createTransaction('kantor', 'masuk', 1500000, $today, 'Pemasukan kantor');
        $this->createTransaction('kantor', 'keluar', 200000, $today, 'Pengeluaran kantor');
        $this->createTransaction('direktur', 'masuk', 900000, $today, 'Pemasukan direktur');
        $this->createTransaction('kantor', 'masuk', 700000, $yesterday, 'Pemasukan sebelumnya');

        $this->actingAs($user)
            ->get(route('laporan.index', [
                'periode' => 'custom',
                'mulai' => $today,
                'akhir' => $today,
                'entitas' => 'kantor',
            ]))
            ->assertOk()
            ->assertSee('Rp 1.500.000')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 1.300.000')
            ->assertSee('Pemasukan kantor')
            ->assertSee('Pengeluaran kantor')
            ->assertDontSee('Pemasukan direktur')
            ->assertDontSee('Pemasukan sebelumnya');
    }

    public function test_daily_period_and_chart_ranges_are_supported(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $twoMonthsAgo = now()->subMonths(2)->startOfMonth()->toDateString();

        $this->createTransaction('kantor', 'masuk', 100000, $today, 'Pemasukan hari ini');
        $this->createTransaction('kantor', 'masuk', 200000, $yesterday, 'Pemasukan kemarin');
        $this->createTransaction('kantor', 'masuk', 300000, $twoMonthsAgo, 'Pemasukan lama');

        $this->actingAs($user)
            ->get(route('laporan.index', [
                'periode' => 'harian',
                'tanggal' => $today,
                'grafik' => '7d',
            ]))
            ->assertOk()
            ->assertSee('Harian')
            ->assertSee('7 hari')
            ->assertSee('1 bulan')
            ->assertSee('3 bulan')
            ->assertSee('6 bulan')
            ->assertSee('1 tahun')
            ->assertSee('Semua periode')
            ->assertSee('Pemasukan hari ini')
            ->assertDontSee('Pemasukan kemarin')
            ->assertSee('Pemasukan dan pengeluaran per hari')
            ->assertSee('7 hari');

        $excel = $this->get(route('laporan.export', [
            'periode' => 'harian',
            'tanggal' => $today,
        ]))
            ->assertDownload('laporan-keuangan.xls')
            ->getContent();

        $this->assertStringContainsString('Pemasukan hari ini', $excel);
        $this->assertStringNotContainsString('Pemasukan kemarin', $excel);

        foreach ([
            '1m' => '5 minggu',
            '3m' => '13 minggu',
            '6m' => '6 bulan',
            '1y' => '12 bulan',
            'all' => '3 bulan',
        ] as $range => $expectedBuckets) {
            $this->get(route('laporan.index', [
                'periode' => 'harian',
                'tanggal' => $today,
                'grafik' => $range,
            ]))
                ->assertOk()
                ->assertSee($expectedBuckets);
        }
    }

    public function test_global_search_stays_in_report_and_filters_report_exports(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $this->createTransaction('kantor', 'masuk', 100000, $today, 'Pencarian laporan cocok');
        $this->createTransaction('kantor', 'masuk', 250000, $today, 'Transaksi laporan lain');

        $filters = [
            'periode' => 'bulanan',
            'tanggal' => $today,
            'search' => 'Pencarian laporan cocok',
        ];

        $this->actingAs($user)
            ->get(route('laporan.index', $filters))
            ->assertOk()
            ->assertSee('action="' . route('laporan.index') . '"', false)
            ->assertSee('name="search" value="Pencarian laporan cocok"', false)
            ->assertSee('Pencarian laporan cocok')
            ->assertDontSee('Transaksi laporan lain')
            ->assertSee('Rp 100.000')
            ->assertDontSee('Rp 250.000');

        $excel = $this->get(route('laporan.export', $filters))
            ->assertDownload('laporan-keuangan.xls')
            ->getContent();

        $this->assertStringContainsString('Pencarian laporan cocok', $excel);
        $this->assertStringNotContainsString('Transaksi laporan lain', $excel);
    }

    public function test_report_supports_type_filter_and_excel_export(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $this->createTransaction('komisaris', 'masuk', 350000, $today, 'Pemasukan komisaris');
        $this->createTransaction('komisaris', 'keluar', 50000, $today, 'Pengeluaran komisaris');

        $this->actingAs($user)
            ->get(route('laporan.index', [
                'periode' => 'bulanan',
                'tanggal' => $today,
                'entitas' => 'komisaris',
                'jenis' => 'masuk',
            ]))
            ->assertOk()
            ->assertSee('Rp 350.000')
            ->assertSee('Pemasukan komisaris')
            ->assertDontSee('Pengeluaran komisaris');

        $response = $this->get(route('laporan.export', [
            'periode' => 'bulanan',
            'tanggal' => $today,
            'entitas' => 'komisaris',
            'jenis' => 'masuk',
        ]));

        $response->assertDownload('laporan-keuangan.xls');
        $excel = $response->getContent();
        $this->assertStringContainsString('Pemasukan komisaris', $excel);
        $this->assertStringNotContainsString('Pengeluaran komisaris', $excel);
        $this->assertStringContainsString('Transfer/Tarik', $excel);
        $this->assertStringNotContainsString('Dashboard Keuangan', $excel);
    }

    public function test_print_report_has_all_matching_data_without_application_navigation(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        for ($number = 1; $number <= 10; $number++) {
            $this->createTransaction(
                'kantor',
                'masuk',
                $number * 1000,
                $today,
                'Catatan transaksi ' . $number
            );
        }

        $this->actingAs($user)
            ->get(route('laporan.print', [
                'periode' => 'bulanan',
                'tanggal' => $today,
                'entitas' => 'kantor',
            ]))
            ->assertOk()
            ->assertSee('Rincian')
            ->assertSee('Bank')
            ->assertSee('Bayar')
            ->assertSee('10 baris')
            ->assertSee('Catatan transaksi 1')
            ->assertSee('Catatan transaksi 10')
            ->assertDontSee('Dashboard Keuangan')
            ->assertDontSee('sidebar');
    }

    public function test_print_report_uses_the_selected_month_and_labels_it_by_month(): void
    {
        $user = User::factory()->create();
        $year = now()->year;
        $mayDate = sprintf('%04d-05-15', $year);
        $decemberDate = sprintf('%04d-12-15', $year);
        $this->createTransaction('kantor', 'masuk', 100000, $mayDate, 'Transaksi bulan Mei');
        $this->createTransaction('kantor', 'masuk', 200000, $decemberDate, 'Transaksi bulan Desember');

        $filters = [
            'periode' => 'bulanan',
            'tanggal' => $mayDate,
            'entitas' => 'kantor',
        ];

        $this->actingAs($user)
            ->get(route('laporan.index', $filters))
            ->assertOk()
            ->assertSee(route('laporan.print', $filters))
            ->assertSee('Bulan Mei ' . $year);

        $this->get(route('laporan.print', $filters))
            ->assertOk()
            ->assertSee('BULAN MEI ' . $year)
            ->assertSee('Transaksi bulan Mei')
            ->assertDontSee('Transaksi bulan Desember');
    }

    public function test_excel_and_print_reports_include_at_least_twenty_matching_transactions(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        for ($number = 1; $number <= 20; $number++) {
            $this->createTransaction(
                'kantor',
                'keluar',
                $number * 1000,
                $today,
                'Pengeluaran demo ' . $number
            );
        }

        $filters = [
            'periode' => 'custom',
            'mulai' => $today,
            'akhir' => $today,
            'entitas' => 'kantor',
            'jenis' => 'keluar',
        ];

        $this->actingAs($user)
            ->get(route('laporan.export', $filters))
            ->assertDownload('laporan-keuangan.xls')
            ->assertSee('20 baris')
            ->assertSee('Pengeluaran demo 20');

        $this->get(route('laporan.print', $filters))
            ->assertOk()
            ->assertSee('20 baris')
            ->assertSee('Pengeluaran demo 1')
            ->assertSee('Pengeluaran demo 20')
            ->assertSee('Transfer/Tarik')
            ->assertSee('Bayar');
    }

    public function test_demo_seeder_adds_twenty_repeatable_expense_rows(): void
    {
        $seeder = app(LaporanDemoSeeder::class);

        $seeder->run();
        $seeder->run();

        $this->assertSame(
            20,
            Transaksi::where('deskripsi', 'like', '[DEMO]%')->count()
        );
    }

    private function createTransaction(string $scope, string $type, int $amount, string $date, string $description): Transaksi
    {
        return Transaksi::create([
            'jenis' => $type,
            'lingkup' => $scope,
            'jumlah' => $amount,
            'tanggal' => $date,
            'bentuk' => 'Transfer Bank',
            'deskripsi' => $description,
        ]);
    }
}
