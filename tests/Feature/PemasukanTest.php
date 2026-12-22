<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PemasukanTest extends TestCase
{
    use RefreshDatabase;

    public function test_income_page_shows_live_income_totals_and_excludes_expenses(): void
    {
        $user = User::factory()->create();
        $date = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 1500000,
            'tanggal' => $date,
            'bentuk' => 'Bank Mandiri',
            'deskripsi' => 'Pembayaran klien',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 250000,
            'tanggal' => $date,
            'bentuk' => 'Cash',
            'deskripsi' => 'Pembelian perlengkapan',
        ]);

        $response = $this->actingAs($user)->get(route('pemasukan.index', ['bulan' => 'all']));

        $response->assertOk()
            ->assertSee('Data Pemasukan')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Invoice Jasa Proyek')
            ->assertSee('Pembayaran klien')
            ->assertSee('<th>Rincian</th>', false)
            ->assertSee('<th>Bank</th>', false)
            ->assertSee('Transfer/Tarik')
            ->assertSee('<th class="amount">Bayar</th>', false)
            ->assertSee('name="jumlah"', false)
            ->assertSee('data-number-format-input="incomeAmountRaw"', false)
            ->assertSee('type="text" id="incomeAmount"', false)
            ->assertSee('placeholder="Contoh: 15.000.000"', false)
            ->assertSee('name="tanggal"', false)
            ->assertSee('name="bentuk"', false)
            ->assertSee('<select name="bentuk" id="incomePaymentMethod" required>', false)
            ->assertSee('<option value="Bank Mandiri"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('name="bukti"', false)
            ->assertSee('Keterangan')
            ->assertSeeInOrder([
                '<header class="topbar" aria-label="Akses akun">',
                '<form class="app-search-top"',
                '<label class="app-search">',
                '<div class="topbar-user">',
                '</header>',
                '<h1>Data Pemasukan</h1>',
                '<h2>Daftar Pemasukan</h2>',
                '<form class="income-filters"',
                '<select name="bulan"',
                '<select name="metode"',
            ], false)
            ->assertDontSee('<select name="kategori"', false)
            ->assertDontSee('id="incomeCategory"', false)
            ->assertDontSee('Pembelian perlengkapan');
    }

    public function test_income_can_be_saved_without_a_category_using_the_simple_form_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pemasukan.store'), [
                'jumlah' => 275000,
                'tanggal' => now()->toDateString(),
                'bentuk' => 'Transfer Bank BCA',
                'deskripsi' => 'Pemasukan dari klien',
            ])
            ->assertRedirect(route('pemasukan.index', ['bulan' => now()->format('Y-m')]));

        $this->assertDatabaseHas('transaksi', [
            'jenis' => 'masuk',
            'kategori' => null,
            'jumlah' => 275000,
            'bentuk' => 'Transfer Bank BCA',
            'deskripsi' => 'Pemasukan dari klien',
        ]);
    }

    public function test_income_can_be_created_with_a_receipt_and_downloaded(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('pemasukan.store'), [
            'tanggal' => now()->toDateString(),
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 750000,
            'bentuk' => 'BCA Corporate',
            'deskripsi' => 'Pembayaran tahap pertama',
            'bukti' => UploadedFile::fake()->createWithContent('slip.pdf', "%PDF-1.4\nReceipt"),
        ]);

        $response->assertRedirect(route('pemasukan.index', ['bulan' => now()->format('Y-m')]));
        $this->assertDatabaseHas('transaksi', [
            'jenis' => 'masuk',
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 750000,
            'deskripsi' => 'Pembayaran tahap pertama',
        ]);

        $transaksi = Transaksi::query()->where('deskripsi', 'Pembayaran tahap pertama')->firstOrFail();
        Storage::disk('local')->assertExists($transaksi->bukti);

        $this->get(route('pemasukan.bukti', $transaksi))
            ->assertOk()
            ->assertDownload(basename($transaksi->bukti));
    }

    public function test_income_search_filter_is_applied_to_export(): void
    {
        $user = User::factory()->create();
        $date = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 1250000,
            'tanggal' => $date,
            'bentuk' => 'BCA',
            'deskripsi' => 'Invoice Mitra Digital',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'kategori' => 'Retainer Jasa Konsultasi',
            'jumlah' => 500000,
            'tanggal' => $date,
            'bentuk' => 'Tunai',
            'deskripsi' => 'Retainer Bulanan',
        ]);

        $filters = [
            'bulan' => 'all',
            'search' => 'Mitra',
        ];
        $this->actingAs($user)
            ->get(route('pemasukan.index', $filters))
            ->assertOk()
            ->assertSee('Invoice Mitra Digital')
            ->assertDontSee('Retainer Bulanan');

        $this->get(route('pemasukan.export', $filters))
            ->assertDownload('pemasukan.xls')
            ->assertSee('Transfer/Tarik')
            ->assertSee('Invoice Mitra Digital');

        $this->get(route('pemasukan.print', $filters))
            ->assertOk()
            ->assertSee('Invoice Mitra Digital')
            ->assertDontSee('Retainer Bulanan')
            ->assertSee('PT GRIYA MULYA LESTARI');
    }

    public function test_income_can_be_edited_and_deleted_but_expenses_are_not_editable_here(): void
    {
        $user = User::factory()->create();
        $income = Transaksi::create([
            'jenis' => 'masuk',
            'kategori' => 'Pendapatan Kas Masuk',
            'jumlah' => 300000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Tunai',
            'deskripsi' => 'Pemasukan awal',
        ]);
        $expense = Transaksi::create([
            'jenis' => 'keluar',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Tunai',
            'deskripsi' => 'Pengeluaran yang tidak boleh diubah dari halaman pemasukan',
        ]);

        $this->actingAs($user)
            ->put(route('pemasukan.update', $income), [
                'tanggal' => now()->toDateString(),
                'kategori' => 'Retainer Jasa Konsultasi',
                'jumlah' => 400000,
                'bentuk' => 'BCA',
                'deskripsi' => 'Pemasukan diperbarui',
            ])
            ->assertRedirect(route('pemasukan.index', ['bulan' => now()->format('Y-m')]));

        $this->assertDatabaseHas('transaksi', [
            'id' => $income->id,
            'kategori' => 'Retainer Jasa Konsultasi',
            'jumlah' => 400000,
            'deskripsi' => 'Pemasukan diperbarui',
        ]);

        $this->delete(route('pemasukan.destroy', $expense))->assertNotFound();
        $this->assertDatabaseHas('transaksi', ['id' => $expense->id]);

        $this->delete(route('pemasukan.destroy', $income))
            ->assertRedirect(route('pemasukan.index'));
        $this->assertSoftDeleted('transaksi', ['id' => $income->id]);
    }
}
