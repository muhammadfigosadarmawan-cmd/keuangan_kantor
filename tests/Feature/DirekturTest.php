<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirekturTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_ledger_keeps_its_totals_separate_from_office_finances(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();

        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 10000000,
            'tanggal' => $today,
            'bentuk' => 'BCA',
            'deskripsi' => 'Pemasukan kantor',
        ]);
        Transaksi::create([
            'jenis' => 'keluar',
            'lingkup' => 'direktur',
            'kategori' => 'Delegasi Bisnis VIP',
            'jumlah' => 200000,
            'tanggal' => $today,
            'bentuk' => 'Mandiri Prioritas',
            'deskripsi' => 'Biaya perjalanan Direktur',
        ]);
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'kategori' => 'Dividen',
            'jumlah' => 800000,
            'tanggal' => $today,
            'bentuk' => 'Giro BNI Platinum',
            'deskripsi' => 'Dividen portofolio Direktur',
        ]);

        $this->actingAs($user)
            ->get(route('direktur.index', ['bulan' => 'all']))
            ->assertOk()
            ->assertSee('Keuangan Direktur')
            ->assertSee('Rp 800.000')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 600.000')
            ->assertSee('Dividen portofolio Direktur')
            ->assertSee('Biaya perjalanan Direktur')
            ->assertSee('Keterangan')
            ->assertDontSee('<label class="director-search">', false)
            ->assertSee('<input type="hidden" name="search" value="">', false)
            ->assertDontSee('<select name="kategori"', false)
            ->assertSee('<option value="">Semua metode bayar</option>', false)
            ->assertSeeInOrder([
                '<table class="director-table">',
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
            ->assertDontSee('id="directorCategory"', false)
            ->assertDontSee('Pemasukan kantor');

        $filters = ['bulan' => 'all', 'jenis' => 'keluar'];
        $this->get(route('direktur.export', $filters))
            ->assertDownload('laporan-keuangan-direktur.xls')
            ->assertSee('PENGELUARAN DIREKTUR')
            ->assertSee('Biaya perjalanan Direktur')
            ->assertDontSee('Dividen portofolio Direktur');

        $this->get(route('direktur.print', $filters))
            ->assertOk()
            ->assertSee('Biaya perjalanan Direktur')
            ->assertDontSee('Dividen portofolio Direktur')
            ->assertSee('PT GRIYA MULYA LESTARI');

        $this->get(route('pemasukan.index', ['bulan' => 'all']))
            ->assertOk()
            ->assertSee('Pemasukan kantor')
            ->assertDontSee('Dividen portofolio Direktur');
    }

    public function test_director_form_formats_amount_and_offers_bank_methods(): void
    {
        $user = User::factory()->create();
        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Mandiri Prioritas',
            'deskripsi' => 'Pemasukan Direktur',
        ]);

        $this->actingAs($user)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertSee('data-number-format-input="directorAmountRaw"', false)
            ->assertSee('<select name="bentuk" id="directorMethodName" required>', false)
            ->assertSee('value="BCA"', false)
            ->assertSee('value="Mandiri Prioritas"', false);
    }

    public function test_director_can_record_income_and_expenses_in_its_own_scope(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('direktur.store'), [
            'jenis' => 'masuk',
            'jumlah' => 2500000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Mandiri Prioritas',
            'deskripsi' => 'Bagi hasil triwulan',
        ])->assertRedirect(route('direktur.index'));

        $this->post(route('direktur.store'), [
            'jenis' => 'keluar',
            'jumlah' => 300000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Corporate Card BCA',
            'deskripsi' => 'Biaya rapat direksi',
        ])->assertRedirect(route('direktur.index'));

        $this->assertDatabaseHas('transaksi', [
            'lingkup' => 'direktur',
            'jenis' => 'masuk',
            'kategori' => null,
            'deskripsi' => 'Bagi hasil triwulan',
        ]);
        $this->assertDatabaseHas('transaksi', [
            'lingkup' => 'direktur',
            'jenis' => 'keluar',
            'kategori' => null,
            'deskripsi' => 'Biaya rapat direksi',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bagi hasil triwulan')
            ->assertSee('Biaya rapat direksi');
    }

    public function test_director_actions_cannot_change_office_transactions(): void
    {
        $user = User::factory()->create();
        $officeTransaction = Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'kategori' => 'Invoice Jasa Proyek',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'BCA',
            'deskripsi' => 'Transaksi milik kantor',
        ]);

        $this->actingAs($user)
            ->put(route('direktur.update', $officeTransaction), [
                'jenis' => 'keluar',
                'jumlah' => 50000,
                'tanggal' => now()->toDateString(),
                'bentuk' => 'Tunai',
                'deskripsi' => 'Mencoba memindahkan transaksi kantor',
            ])
            ->assertNotFound();

        $this->delete(route('direktur.destroy', $officeTransaction))->assertNotFound();
        $this->assertDatabaseHas('transaksi', [
            'id' => $officeTransaction->id,
            'lingkup' => 'kantor',
            'deskripsi' => 'Transaksi milik kantor',
        ]);

        $directorTransaction = Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'direktur',
            'kategori' => 'Dividen',
            'jumlah' => 75000,
            'tanggal' => now()->toDateString(),
            'bentuk' => 'Mandiri Prioritas',
            'deskripsi' => 'Catatan Direktur yang harus tetap ada',
        ]);

        $this->delete(route('transaksi.destroyAll'), ['confirmation' => 'HAPUS'])
            ->assertRedirect(route('transaksi.index'));
        $this->assertSoftDeleted('transaksi', ['id' => $officeTransaction->id]);
        $this->assertDatabaseHas('transaksi', ['id' => $directorTransaction->id]);
    }
}
