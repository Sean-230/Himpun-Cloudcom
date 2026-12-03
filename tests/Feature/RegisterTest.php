<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = 'Data tidak cocok dengan akun yang terdaftar, atau akun sudah diaktivasi.';

    private function preRegistered(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Budi Santoso',
            'nim' => '0123456789',
            'email' => 'budi@student.ciputra.ac.id',
            'password' => null,
            'activated_at' => null,
        ], $attrs));
    }

    private function payload(array $attrs = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'nim' => '0123456789',
            'email' => 'budi@student.ciputra.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $attrs);
    }

    public function test_register_page_renders_for_guests(): void
    {
        $this->get('/register')->assertOk()->assertSee('Konfirmasi Kata Sandi');
    }

    public function test_register_page_redirects_logged_in_users(): void
    {
        $this->actingAs($this->preRegistered(['password' => 'x', 'activated_at' => now()]));

        $this->get('/register')->assertRedirect();
    }

    public function test_successful_activation_claims_existing_row_and_logs_in(): void
    {
        $user = $this->preRegistered();
        $count = User::count();

        $response = $this->post('/register', $this->payload());

        $response->assertRedirect(route(Access::home(Access::me())));
        $this->assertAuthenticatedAs($user);
        $this->assertSame($count, User::count());

        $user->refresh();
        $this->assertNotNull($user->activated_at);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_matching_ignores_email_case_and_name_case_and_spacing(): void
    {
        $user = $this->preRegistered(['email' => 'Budi@Student.Ciputra.ac.id', 'name' => 'Budi Santoso']);

        $this->post('/register', $this->payload([
            'email' => '  BUDI@student.ciputra.ac.id ',
            'name' => '  budi SANTOSO ',
        ]))->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_mismatch_returns_generic_error_and_does_not_activate(): void
    {
        $user = $this->preRegistered();

        $mismatches = [
            'name' => ['name' => 'Budi Lain'],
            'nim' => ['nim' => '9999999999'],
            'email' => ['email' => 'other@student.ciputra.ac.id'],
        ];

        foreach ($mismatches as $field => $override) {
            $this->post('/register', $this->payload($override))
                ->assertSessionHasErrors(['account' => self::GENERIC])
                ->assertSessionDoesntHaveErrors($field);

            $this->assertGuest();
        }

        $user->refresh();
        $this->assertNull($user->password);
        $this->assertNull($user->activated_at);
    }

    public function test_already_activated_account_gets_the_same_generic_error(): void
    {
        $user = $this->preRegistered(['password' => Hash::make('lama12345'), 'activated_at' => now()]);

        $this->post('/register', $this->payload())
            ->assertSessionHasErrors(['account' => self::GENERIC]);

        $this->assertGuest();
        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }

    public function test_row_with_password_but_no_activation_time_is_not_claimable(): void
    {
        $user = $this->preRegistered(['password' => Hash::make('lama12345'), 'activated_at' => null]);

        $this->post('/register', $this->payload())
            ->assertSessionHasErrors(['account' => self::GENERIC]);

        $this->assertGuest();
        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }

    public function test_soft_deleted_account_cannot_be_claimed(): void
    {
        $user = $this->preRegistered();
        $user->delete();

        $this->post('/register', $this->payload())
            ->assertSessionHasErrors(['account' => self::GENERIC]);

        $this->assertGuest();
        $this->assertNull(User::withTrashed()->find($user->id)->password);
    }

    public function test_null_nim_row_is_never_matched(): void
    {
        $user = $this->preRegistered(['nim' => null]);

        $this->post('/register', $this->payload(['nim' => '0123456789']))
            ->assertSessionHasErrors(['account' => self::GENERIC]);

        $this->assertGuest();
        $this->assertNull($user->fresh()->activated_at);
    }

    public function test_blank_nim_is_rejected_by_validation(): void
    {
        $this->preRegistered(['nim' => null]);

        $this->post('/register', $this->payload(['nim' => '']))
            ->assertSessionHasErrors('nim');

        $this->assertGuest();
    }

    public function test_short_password_is_rejected(): void
    {
        $user = $this->preRegistered();

        $this->post('/register', $this->payload(['password' => 'short7x', 'password_confirmation' => 'short7x']))
            ->assertSessionHasErrors('password');

        $this->post('/register', $this->payload(['password' => 'abc', 'password_confirmation' => 'abc']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertNull($user->fresh()->activated_at);
    }

    public function test_unconfirmed_password_is_rejected(): void
    {
        $user = $this->preRegistered();

        $this->post('/register', $this->payload(['password_confirmation' => 'berbeda123']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertNull($user->fresh()->activated_at);
    }

    public function test_password_set_at_registration_works_on_login(): void
    {
        $this->preRegistered();

        $this->post('/register', $this->payload());
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'budi@student.ciputra.ac.id', 'password' => 'rahasia123']);
        $this->assertAuthenticated();
    }

    public function test_login_with_null_password_fails_cleanly(): void
    {
        $this->preRegistered();

        $this->post('/login', ['email' => 'budi@student.ciputra.ac.id', 'password' => 'apa-saja'])
            ->assertStatus(302)
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_register_is_throttled_after_five_attempts_per_minute(): void
    {
        $this->preRegistered();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $this->payload(['nim' => '1111111111']))->assertStatus(302);
        }

        $this->post('/register', $this->payload(['nim' => '1111111111']))->assertStatus(429);
    }
}
