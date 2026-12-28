<?php

namespace Tests\Feature;

use App\Mail\TransaksiBaru;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private array $d = ['jenis' => 'masuk', 'jumlah' => 5000, 'tanggal' => '2026-12-21', 'bentuk' => 'Tunai', 'lingkup' => 'kantor', 'deskripsi' => 'Tes'];

    public function test_email_lewat_smtp_jika_token_kosong(): void
    {
        Mail::fake();
        Transaksi::create($this->d);
        Mail::assertSent(TransaksiBaru::class);
    }

    public function test_email_lewat_api_https_jika_token_ada(): void
    {
        config(['services.mailtrap.token' => 'tes', 'services.mailtrap.inbox_id' => '123']);
        Http::fake(['sandbox.api.mailtrap.io/*' => Http::response(['success' => true])]);
        Mail::fake();

        Transaksi::create($this->d);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/send/123'));
        Mail::assertNothingSent();
    }

    public function test_email_gagal_tidak_menggagalkan_transaksi(): void
    {
        config(['services.mailtrap.token' => 'tes', 'services.mailtrap.inbox_id' => '123']);
        Http::fake(['*' => Http::response([], 500)]);

        $t = Transaksi::create($this->d);

        $this->assertDatabaseHas('transaksi', ['id' => $t->id]);
    }
}
