<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_user_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@student.ciputra.ac.id',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@student.ciputra.ac.id',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect();
    }

    public function test_hod_can_access_admin_members_and_divisions(): void
    {
        $this->actingAsRole('hod');

        $this->get('/admin')->assertRedirect(route('dashboard'));
        $this->get('/anggota')->assertStatus(200);
        $this->get('/divisi')->assertStatus(200);
    }

    public function test_non_hod_cannot_access_admin_members_or_divisions(): void
    {
        $this->actingAsRole('anggota');

        $this->get('/admin')->assertStatus(403);
        $this->get('/anggota')->assertStatus(403);
        $this->get('/divisi')->assertStatus(403);
    }

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        foreach (['/dashboard', '/proker/baru', '/request-divisi', '/anggota'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_security_headers_are_attached(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
