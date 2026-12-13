<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_login_screen_has_link_to_registration_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Belum punya akun?')
            ->assertSee('Daftar sekarang')
            ->assertSee(route('register'), false);
    }

    public function test_new_users_can_register_as_mahasiswa(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@student.bakrie.ac.id',
            'nim_nip' => '1252001999',
            'organisasi_unit' => 'Informatika',
            'no_hp' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'test@student.bakrie.ac.id',
            'nim_nip' => '1252001999',
            'organisasi_unit' => 'Informatika',
            'no_hp' => '081234567890',
            'role' => 'mahasiswa',
        ]);
    }

    public function test_public_registration_cannot_escalate_role_to_pihak_kampus(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@student.bakrie.ac.id',
            'nim_nip' => '1252001888',
            'organisasi_unit' => 'Informatika',
            'no_hp' => '081234567891',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'pihak_kampus', // Percobaan manipulasi mass assignment
        ]);

        $this->assertAuthenticated();
        $this->assertSame(
            'mahasiswa',
            User::where('email', 'penyusup@student.bakrie.ac.id')->value('role')
        );
    }

    public function test_registration_requires_student_email_domain(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'nim_nip' => '1252001777',
            'organisasi_unit' => 'Informatika',
            'no_hp' => '081234567892',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_profile_fields(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@student.bakrie.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['nim_nip', 'organisasi_unit', 'no_hp']);
        $this->assertDatabaseCount('users', 0);
    }
}
