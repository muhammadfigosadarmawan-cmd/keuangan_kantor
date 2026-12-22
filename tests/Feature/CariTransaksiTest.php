<?php
namespace Tests\Feature;

use App\Mail\TransaksiBaru;
use App\Models\{Transaksi, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CariTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private array $d = ['jenis' => 'masuk', 'jumlah' => 5000, 'tanggal' => '2026-12-21', 'bentuk' => 'Tunai', 'lingkup' => 'kantor'];

    public function test_pencarian_json_butuh_login_dan_memfilter()
    {
        $this->getJson('/cari/data')->assertStatus(401);
        Transaksi::create($this->d + ['deskripsi' => 'Pembayaran klien']);
        Transaksi::create($this->d + ['deskripsi' => 'Beli kertas', 'jenis' => 'keluar']);

        $this->actingAs(User::factory()->create())->getJson('/cari/data?q=klien')
            ->assertOk()->assertJsonPath('status', 'success')->assertJsonPath('data.total', 1);
    }

    public function test_email_terkirim_saat_transaksi_dibuat()
    {
        Mail::fake();
        Transaksi::create($this->d + ['deskripsi' => 'Tes']);
        Mail::assertSent(TransaksiBaru::class);
    }

    public function test_notifikasi_dan_pagination_tampil()
    {
        $user = User::factory()->create();
        for ($i = 1; $i <= 12; $i++) {
            Transaksi::create(array_merge($this->d, ['deskripsi' => "Item $i", 'jenis' => 'keluar']));
        }
        $this->actingAs($user)->getJson('/notifikasi')->assertOk()->assertJsonCount(5, 'data');
        $this->actingAs($user)->get('/pengeluaran')->assertOk()->assertSee('pager-list', false)->assertDontSee('Showing');
    }

    public function test_dashboard_bisa_difilter_tanggal()
    {
        Transaksi::create(array_merge($this->d, ['deskripsi' => 'Hari ini ABC', 'tanggal' => '2026-12-22']));
        Transaksi::create(array_merge($this->d, ['deskripsi' => 'Kemarin XYZ', 'tanggal' => '2026-12-21']));

        $this->actingAs(User::factory()->create())->get('/dashboard?tanggal=2026-12-22')
            ->assertOk()->assertSee('Hari ini ABC')->assertDontSee('Kemarin XYZ')->assertSee('Hapus filter tanggal');
    }
}
