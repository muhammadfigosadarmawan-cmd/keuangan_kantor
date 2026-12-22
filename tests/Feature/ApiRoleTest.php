<?php
namespace Tests\Feature;

use App\Models\{Transaksi, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRoleTest extends TestCase
{
    use RefreshDatabase;

    private array $data = ['jenis' => 'masuk', 'jumlah' => 5000, 'tanggal' => '2026-12-21', 'bentuk' => 'Tunai', 'deskripsi' => 'Tes'];

    public function test_tanpa_token_ditolak()
    {
        $this->getJson('/api/transaksi')->assertStatus(401)->assertJsonPath('status', 'error');
    }

    public function test_admin_crud_dan_soft_delete()
    {
        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->postJson('/api/transaksi', [])->assertStatus(422);
        $id = $this->postJson('/api/transaksi', $this->data)->assertCreated()->json('data.id');
        $this->getJson('/api/transaksi')->assertOk()->assertJsonPath('data.data.0.metode.nama', 'Tunai');
        $this->deleteJson("/api/transaksi/$id")->assertOk();
        $this->assertSoftDeleted('transaksi', ['id' => $id]);
    }

    public function test_user_biasa_hanya_bisa_melihat()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->post('/transaksi', $this->data)->assertForbidden();
        $this->actingAs($user, 'sanctum')->postJson('/api/transaksi', $this->data)->assertForbidden();
        $this->assertSame(0, Transaksi::count());
    }
}
