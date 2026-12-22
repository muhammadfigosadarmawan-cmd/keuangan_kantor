<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KomisarisTest extends TestCase
{
    use RefreshDatabase;

    public function test_commissioner_ledger_is_separate_from_office_and_director_finances(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'jumlah' => 10000000,
            'tanggal' => $today,
            'bentuk' => 'BCA',
            'deskripsi' => 'Pemasukan kantor',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'jumlah' => 4000000,
            'tanggal' => $today,
            'bentuk' => 'Mandiri',
            'deskripsi' => 'Pemasukan Direktur',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'komisaris',
            'kategori' => 'Dana Pengawasan Triwulan',
            'jumlah' => 500000,
            'tanggal' => $today,
            'bentuk' => 'BCA Escrow Account',
            'deskripsi' => 'Alokasi dana pengawasan',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'lingkup' => 'komisaris',
            'kategori' => 'Audit & Oversight',
            'jumlah' => 100000,
            'tanggal' => $today,
            'bentuk' => 'Transfer Bank',
            'deskripsi' => 'Biaya audit triwulan',
        ]);

        $this->actingAs($user)
            ->get(route('komisaris.index', ['bulan' => 'all']))
            ->assertOk()
            ->assertSee('Keuangan Komisaris')
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Alokasi dana pengawasan')
            ->assertSee('Biaya audit triwulan')
            ->assertSee('Keterangan')
            ->assertDontSee('<label class="komisaris-search">', false)
            ->assertSee('<input type="hidden" name="search" value="">', false)
            ->assertDontSee('<select name="kategori"', false)
            ->assertSee('<option value="">Semua metode bayar</option>', false)
            ->assertSeeInOrder([
                '<table class="komisaris-table">',
                '<th class="row-number">No</th>',
                '<th>Tanggal</th>',
                '<th>Rincian</th>',
                '<th>Bank</th>',
                '<th class="transfer">Transfer/Tarik</th>',
                '<th class="amount">Bayar</th>',
                '<th class="receipt">Bukti</th>',
                '<th class="actions">Aksi</th>',
            ], false)
            ->assertDontSee('<th>No Transaksi</th>', false)
            ->assertDontSee('id="komisarisCategory"', false)
            ->assertDontSee('Pemasukan kantor')
            ->assertDontSee('Pemasukan Direktur');

        $this->get(route('direktur.index', ['bulan' => 'all']))
            ->assertOk()
            ->assertDontSee('Alokasi dana pengawasan');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alokasi dana pengawasan');
    }

    public function test_commissioner_form_formats_amount_and_offers_bank_methods(): void
    {
        $user = User::factory()->create();
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'komisaris',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'BCA Escrow Account',
            'deskripsi' => 'Pemasukan Komisaris',
        ]);

        $this->actingAs($user)
            ->get(route('komisaris.index'))
            ->assertOk()
            ->assertSee('data-number-format-input="komisarisAmountRaw"', false)
            ->assertSee('<select name="bentuk" id="komisarisMethodName" required>', false)
            ->assertSee('value="BCA"', false)
            ->assertSee('value="BCA Escrow Account"', false);
    }

    public function test_commissioner_can_save_income_expenses_and_download_receipts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('komisaris.store'), [
            'jenis' => 'masuk',
            'jumlah' => 2500000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'BCA Escrow Account',
            'deskripsi' => 'Dividen pengawasan',
            'bukti' => UploadedFile::fake()->createWithContent('dividen.pdf', "%PDF-1.4\nReceipt"),
        ])->assertRedirect(route('komisaris.index'));

        $income = Transaksi::query()->where('deskripsi', 'Dividen pengawasan')->firstOrFail();
        $this->assertSame('komisaris', $income->lingkup);
        $this->assertSame('masuk', $income->jenis);
        $this->assertNull($income->kategori);
        Storage::disk('local')->assertExists($income->bukti);
        $this->get(route('komisaris.bukti', $income))
            ->assertOk()
            ->assertDownload(basename($income->bukti));

        $this->post(route('komisaris.store'), [
            'jenis' => 'keluar',
            'jumlah' => 350000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Transfer Bank',
            'deskripsi' => 'Honorarium rapat pengawas',
        ])->assertRedirect(route('komisaris.index'));

        $this->assertDatabaseHas('transaksi', [
            'lingkup' => 'komisaris',
            'jenis' => 'keluar',
            'kategori' => null,
            'deskripsi' => 'Honorarium rapat pengawas',
        ]);

        $this->get(route('komisaris.export'))
            ->assertDownload('laporan-keuangan-komisaris.xls')
            ->assertSee('Transfer/Tarik')
            ->assertSee('Honorarium rapat pengawas');

        $this->get(route('komisaris.print'))
            ->assertOk()
            ->assertSee('Honorarium rapat pengawas')
            ->assertSee('KEUANGAN KOMISARIS');
    }

    public function test_commissioner_actions_cannot_change_other_ledgers(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $directorTransaction = Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'jumlah' => 200000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Mandiri',
            'deskripsi' => 'Transaksi milik Direktur',
        ]);
        $commissionerTransaction = Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'komisaris',
            'kategori' => 'Pendapatan Lain Komisaris',
            'jumlah' => 75000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Tunai',
            'deskripsi' => 'Transaksi milik Komisaris',
            'bukti' => 'bukti-komisaris/nota.pdf',
        ]);
        Storage::disk('local')->put('bukti-komisaris/nota.pdf', 'nota');

        $this->actingAs($user)
            ->put(route('komisaris.update', $directorTransaction), [
                'jenis' => 'masuk',
                'jumlah' => 50000,
                'tanggal' => now()->toDateString(),
                'bentuk' => 'Tunai',
                'deskripsi' => 'Tidak boleh mengubah transaksi Direktur',
            ])
            ->assertNotFound();

        $this->delete(route('komisaris.destroy', $directorTransaction))->assertNotFound();
        $this->assertDatabaseHas('transaksi', ['id' => $directorTransaction->id]);

        $this->put(route('komisaris.update', $commissionerTransaction), [
            'jenis' => 'masuk',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Transfer Bank',
            'deskripsi' => 'Transaksi Komisaris diperbarui',
        ])->assertRedirect(route('komisaris.index'));
        $this->assertDatabaseHas('transaksi', [
            'id' => $commissionerTransaction->id,
            'jumlah' => 100000,
            'deskripsi' => 'Transaksi Komisaris diperbarui',
            'bukti' => 'bukti-komisaris/nota.pdf',
        ]);

        $this->delete(route('transaksi.destroyAll'), ['confirmation' => 'HAPUS'])
            ->assertRedirect(route('transaksi.index'));
        $this->assertDatabaseHas('transaksi', [
            'id' => $commissionerTransaction->id,
            'lingkup' => 'komisaris',
        ]);

        $this->delete(route('komisaris.destroy', $commissionerTransaction))
            ->assertRedirect(route('komisaris.index'));
        $this->assertSoftDeleted('transaksi', ['id' => $commissionerTransaction->id]);
        Storage::disk('local')->assertMissing('bukti-komisaris/nota.pdf');
    }
}
