<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransaksiDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_dashboard_displays_live_totals_and_recent_transactions(): void
    {
        $user = User::factory()->create();

        Transaksi::create([
            'jenis' => 'masuk',
            'jumlah' => 1500000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Pembayaran klien',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 250000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Cash',
            'deskripsi' => 'Pembelian perlengkapan',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeInOrder([
                '<header class="topbar" aria-label="Akses akun">',
                '<form class="app-search-top"',
                '<div class="topbar-user">',
                '</header>',
                '<h1>Selamat datang,',
            ], false)
            ->assertSee('action="' . route('dashboard') . '"', false)
            ->assertSee('Total pemasukan')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 1.250.000')
            ->assertSee('Pembayaran klien')
            ->assertSee('Bank Mandiri')
            ->assertSee('Komposisi transaksi')
            ->assertSee('50%')
            ->assertSee('Arus kas 6 bulan terakhir');
    }

    public function test_dashboard_includes_director_and_commissioner_transactions(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'jumlah' => 100000,
            'tanggal' => $today,
            'bentuk' => 'Tunai',
            'deskripsi' => 'Pemasukan umum dashboard',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'jumlah' => 200000,
            'tanggal' => $today,
            'bentuk' => 'Transfer Bank',
            'deskripsi' => 'Pemasukan direktur dashboard',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'lingkup' => 'komisaris',
            'jumlah' => 50000,
            'tanggal' => $today,
            'bentuk' => 'Tunai',
            'deskripsi' => 'Pengeluaran komisaris dashboard',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 300.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Pemasukan umum dashboard')
            ->assertSee('Pemasukan direktur dashboard')
            ->assertSee('Pengeluaran komisaris dashboard')
            ->assertSee('<small class="overview-scope-label">Keuangan Direktur</small>', false)
            ->assertSee('<small class="overview-scope-label">Keuangan Komisaris</small>', false);

        $this->get(route('dashboard', ['search' => 'Pemasukan direktur dashboard']))
            ->assertOk()
            ->assertSee('Pemasukan direktur dashboard')
            ->assertDontSee('Pengeluaran komisaris dashboard')
            ->assertDontSee('Pemasukan umum dashboard');
    }

    public function test_global_search_stays_in_each_financial_menu(): void
    {
        $user = User::factory()->create();
        $menus = [
            'dashboard' => 'dashboard',
            'pemasukan.index' => 'pemasukan.index',
            'pengeluaran.index' => 'pengeluaran.index',
            'laporan.index' => 'laporan.index',
            'direktur.index' => 'direktur.index',
            'komisaris.index' => 'komisaris.index',
        ];

        foreach ($menus as $menuRoute => $searchRoute) {
            $this->actingAs($user)
                ->get(route($menuRoute))
                ->assertOk()
                ->assertSee('<form class="app-search-top"', false)
                ->assertSee('action="' . route($searchRoute) . '"', false);
        }

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('<form class="app-search-top"', false);
    }

    public function test_dashboard_search_filters_its_transaction_list_without_leaving_dashboard(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'jumlah' => 150000,
            'tanggal' => $today,
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Dana cocok untuk dashboard',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'lingkup' => 'kantor',
            'jumlah' => 50000,
            'tanggal' => $today,
            'bentuk' => 'Cash',
            'deskripsi' => 'Biaya tidak cocok',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['search' => 'Dana cocok']))
            ->assertOk()
            ->assertSee('action="' . route('dashboard') . '"', false)
            ->assertSee('Dana cocok untuk dashboard')
            ->assertDontSee('Biaya tidak cocok');
    }

    public function test_dashboard_renders_live_financial_summary_and_transaction_filters(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'jumlah' => 1500000,
            'tanggal' => $today,
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Pembayaran klien',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 250000,
            'tanggal' => $today,
            'bentuk' => 'Cash',
            'deskripsi' => 'Pembelian perlengkapan',
        ]);

        $response = $this->actingAs($user)->get(route('transaksi.index', [
            'mode' => 'harian',
            'tanggal' => $today,
            'jenis' => 'masuk',
        ]));

        $response->assertOk()
            ->assertSee('Selamat datang')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Pembayaran klien')
            ->assertSee('Bank Mandiri')
            ->assertDontSee('Pembelian perlengkapan');
    }

    public function test_transaction_form_saves_selected_bank_and_returns_to_selected_kind(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('transaksi.index', [
                'mode' => 'harian',
                'tanggal' => now()->toDateString(),
                'jenis' => 'masuk',
            ]))
            ->assertOk()
            ->assertSee('data-number-format-input="jumlahRaw"', false);

        $response = $this->actingAs($user)->post(route('transaksi.store'), [
            'jenis' => 'masuk',
            'jumlah' => 750000,
            'tanggal' => now()->toDateString(),
            'tanggal_kembali' => now()->toDateString(),
            'mode' => 'harian',
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Dana operasional',
        ]);

        $response->assertRedirect(route('transaksi.index', [
            'mode' => 'harian',
            'tanggal' => now()->toDateString(),
            'jenis' => 'masuk',
        ]));
        $this->assertDatabaseHas('transaksi', [
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Dana operasional',
        ]);
    }

    public function test_expense_page_shows_real_expense_summary_and_filters_out_income(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        $expense = Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 300000,
            'tanggal' => $today,
            'bentuk' => 'Cash',
            'deskripsi' => 'Pembelian ATK',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'jumlah' => 2000000,
            'tanggal' => $today,
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Pembayaran klien',
        ]);

        $response = $this->actingAs($user)->get(route('pengeluaran.index'));

        $response->assertOk()
            ->assertSee('Data Pengeluaran')
            ->assertSee('<th class="number">No</th>', false)
            ->assertSee('Transfer/Tarik')
            ->assertSee('<th class="amount">Bayar</th>', false)
            ->assertSee('Rp 300.000')
            ->assertSee('Pembelian ATK')
            ->assertSee('Catat Pengeluaran Baru')
            ->assertSee('class="expense-form-grid"', false)
            ->assertSee('name="jumlah"', false)
            ->assertSee('data-number-format-input="expenseAmountRaw"', false)
            ->assertSee('name="tanggal"', false)
            ->assertSee('<input type="hidden" name="jenis" value="keluar">', false)
            ->assertSee('name="bentuk"', false)
            ->assertSee('<select id="expensePaymentMethod" name="bentuk" required>', false)
            ->assertSee('<option value="Bank Mandiri"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('name="bukti"', false)
            ->assertSee('name="metode"', false)
            ->assertDontSee('<select name="kategori"', false)
            ->assertSee('Filter metode pembayaran')
            ->assertSee('data-view-expense', false)
            ->assertSee('data-edit-expense', false)
            ->assertSee('expense-icon-button view', false)
            ->assertSee('expense-icon-button edit', false)
            ->assertSee('expense-icon-button delete', false)
            ->assertSee('data-update-url="' . route('pengeluaran.update', $expense) . '"', false)
            ->assertSeeInOrder([
                '<header class="topbar" aria-label="Akses akun">',
                '<form class="app-search-top"',
                '<label class="app-search">',
                '<div class="topbar-user">',
                '</header>',
                '<h1>Data Pengeluaran</h1>',
                '<h2>Daftar Pengeluaran</h2>',
                '<form class="expense-filter"',
                '<select name="bulan"',
                '<select name="metode"',
                '<table class="expense-table">',
            ], false)
            ->assertDontSee('Jenis transaksi')
            ->assertDontSee('Pembayaran klien');
    }

    public function test_expense_can_be_edited_from_its_actions_without_losing_its_receipt(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $today = now()->toDateString();
        $month = now()->format('Y-m');
        $receiptPath = UploadedFile::fake()
            ->createWithContent('nota-lama.pdf', "%PDF-1.4\nNota")
            ->store('bukti-pengeluaran', 'local');
        $expense = Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 300000,
            'tanggal' => $today,
            'bentuk' => 'Cash',
            'deskripsi' => 'Pembelian perlengkapan',
            'bukti' => $receiptPath,
        ]);
        $income = Transaksi::create([
            'jenis' => 'masuk',
            'jumlah' => 500000,
            'tanggal' => $today,
            'bentuk' => 'BNI',
            'deskripsi' => 'Pemasukan kantor',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 220000,
            'tanggal' => $today,
            'bentuk' => 'BRI',
            'deskripsi' => 'Pembelian bahan',
        ]);

        $this->actingAs($user)
            ->get(route('pengeluaran.index', ['bulan' => $month, 'search' => 'Pembelian', 'metode' => 'Cash']))
            ->assertOk()
            ->assertSee('data-edit-expense', false)
            ->assertSee('data-view-expense', false)
            ->assertDontSee('Pembelian bahan')
            ->assertDontSee('data-update-url="' . route('pengeluaran.update', $income) . '"', false);

        $this->put(route('pengeluaran.update', $expense), [
            'tanggal' => $today,
            'jumlah' => 450000,
            'bentuk' => 'BRI',
            'deskripsi' => 'Pembelian perlengkapan diperbarui',
            'bulan' => $month,
            'search' => 'Pembelian',
            'metode' => 'Cash',
        ])->assertRedirect(route('pengeluaran.index', ['bulan' => $month, 'search' => 'Pembelian', 'metode' => 'Cash']));

        $this->assertDatabaseHas('transaksi', [
            'id' => $expense->id,
            'jenis' => 'keluar',
            'jumlah' => 450000,
            'bentuk' => 'BRI',
            'deskripsi' => 'Pembelian perlengkapan diperbarui',
            'bukti' => $receiptPath,
        ]);
        Storage::disk('local')->assertExists($receiptPath);

        $this->put(route('pengeluaran.update', $income), [
            'tanggal' => $today,
            'jumlah' => 450000,
            'bentuk' => 'BRI',
            'deskripsi' => 'Tidak boleh diubah dari pengeluaran',
        ])->assertNotFound();
    }

    public function test_expense_export_downloads_excel_and_new_expense_returns_to_expense_page(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $today = now()->toDateString();
        $month = now()->format('Y-m');

        $this->actingAs($user)
            ->get(route('pengeluaran.export', ['bulan' => $month]))
            ->assertDownload('pengeluaran.xls')
            ->assertSee('Transfer/Tarik');

        $response = $this->post(route('transaksi.store'), [
            'jenis' => 'keluar',
            'jumlah' => 45000,
            'tanggal' => $today,
            'bulan' => $month,
            'return_to' => 'pengeluaran',
            'bentuk' => 'Cash',
            'deskripsi' => 'Biaya kebersihan',
            'bukti' => UploadedFile::fake()->createWithContent('nota.pdf', "%PDF-1.4\nNota"),
        ]);

        $response->assertRedirect(route('pengeluaran.index', ['bulan' => $month]));
        $this->assertDatabaseHas('transaksi', [
            'jenis' => 'keluar',
            'deskripsi' => 'Biaya kebersihan',
        ]);

        $this->get(route('pengeluaran.print', ['bulan' => $month]))
            ->assertOk()
            ->assertSee('Biaya kebersihan')
            ->assertSee('PENGELUARAN PER');

        $transaksi = Transaksi::query()->where('deskripsi', 'Biaya kebersihan')->firstOrFail();
        Storage::disk('local')->assertExists($transaksi->bukti);

        $this->get(route('pengeluaran.index', ['bulan' => $month]))
            ->assertOk()
            ->assertSee(basename($transaksi->bukti));

        $this->get(route('pengeluaran.bukti', $transaksi))
            ->assertOk()
            ->assertDownload(basename($transaksi->bukti));

        $this->delete(route('transaksi.destroy', $transaksi))
            ->assertRedirect();
        Storage::disk('local')->assertMissing($transaksi->bukti);
    }

    public function test_delete_all_requires_confirmation_before_removing_office_transactions(): void
    {
        $user = User::factory()->create();
        $transaction = Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Tunai',
            'deskripsi' => 'Data tetap aman tanpa konfirmasi',
        ]);

        $this->actingAs($user)
            ->delete(route('transaksi.destroyAll'))
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseHas('transaksi', ['id' => $transaction->id]);

        $this->delete(route('transaksi.destroyAll'), ['confirmation' => 'HAPUS'])
            ->assertRedirect(route('transaksi.index'));

        $this->assertSoftDeleted('transaksi', ['id' => $transaction->id]);
    }
}
