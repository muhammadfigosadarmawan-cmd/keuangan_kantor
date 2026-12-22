<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_preferences_and_avatar_are_saved_and_used_for_display(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'currency' => 'USD',
                'date_format' => 'YYYY_MM_DD',
                'usd_to_idr_rate' => '16000',
                'sgd_to_idr_rate' => '12000',
                'eur_to_idr_rate' => '17000',
                'avatar' => UploadedFile::fake()->create('avatar.jpg', 10, 'image/jpeg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('USD', $user->currency);
        $this->assertSame('YYYY_MM_DD', $user->date_format);
        $this->assertSame('16000.0000', $user->usd_to_idr_rate);
        Storage::disk('local')->assertExists($user->avatar_path);
        $this->actingAs($user)->get(route('profile.avatar'))->assertOk();
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<option value="USD" selected>', false)
            ->assertSee('<option value="YYYY_MM_DD" selected>', false)
            ->assertSee('value="16000.0000"', false);

        Transaksi::create([
            'jenis' => 'masuk',
            'lingkup' => 'kantor',
            'jumlah' => 32000,
            'tanggal' => '2026-05-04',
            'bentuk' => 'Transfer Bank',
            'deskripsi' => 'Transaksi untuk uji preferensi',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('$ 2,00')
            ->assertSee('2026-05-04');
        $this->assertDatabaseHas('transaksi', ['jumlah' => 32000]);
    }

    public function test_foreign_currency_requires_a_manual_exchange_rate(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'currency' => 'USD',
                'date_format' => 'D_MMMM_YYYY',
            ])
            ->assertSessionHasErrors('usd_to_idr_rate')
            ->assertRedirect('/profile');

        $this->assertSame('IDR', $user->refresh()->currency);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
