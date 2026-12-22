<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $data = [
        'name' => 'Budi', 'email' => 'budi@demo.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ];

    public function test_web_registration_creates_a_read_only_user(): void
    {
        $this->get('/register')->assertOk();
        $this->post('/register', $this->data)->assertRedirect('/login');
        $this->assertDatabaseHas('users', ['email' => 'budi@demo.com', 'role' => 'user']);
    }

    public function test_api_registration_returns_token_and_validates(): void
    {
        $this->postJson('/api/register', [])->assertStatus(422);
        $this->postJson('/api/register', $this->data)->assertCreated()->assertJsonStructure(['status', 'data' => ['token']]);
    }
}
