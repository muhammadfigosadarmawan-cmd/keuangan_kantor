<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CorsDanQueryTest extends TestCase
{
    use RefreshDatabase;

    private function buatTransaksi(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            Transaksi::create(['jenis' => 'masuk', 'jumlah' => 1000 * $i, 'tanggal' => '2026-12-22', 'bentuk' => 'Tunai', 'kategori' => 'Kat '.$i, 'lingkup' => 'kantor', 'deskripsi' => "Item $i"]);
        }
    }

    private function jumlahQuery(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/transaksi')->assertOk();

        return count(DB::getQueryLog());
    }

    public function test_api_tidak_n_plus_1_jumlah_query_tetap(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->buatTransaksi(3);
        $sedikit = $this->jumlahQuery();

        $this->buatTransaksi(7);
        $banyak = $this->jumlahQuery();

        $this->assertSame($sedikit, $banyak, "Jumlah query naik dari $sedikit ke $banyak: ada N+1");
    }

    public function test_cors_hanya_mengizinkan_origin_terdaftar(): void
    {
        config(['cors.allowed_origins' => ['https://situs-resmi.test', 'https://situs-kedua.test']]);

        $diizinkan = $this->withHeaders(['Origin' => 'https://situs-resmi.test'])->getJson('/api/transaksi');
        $ditolak = $this->withHeaders(['Origin' => 'https://situs-asing.test'])->getJson('/api/transaksi');

        $this->assertSame('https://situs-resmi.test', $diizinkan->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($ditolak->headers->get('Access-Control-Allow-Origin'));
    }
}
