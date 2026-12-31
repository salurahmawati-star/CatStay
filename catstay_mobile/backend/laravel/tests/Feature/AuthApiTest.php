<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    // ==========================================
    // PERSIAPAN DATA PENGUJIAN
    // ==========================================

    private function createUser(): User
    {
        return User::factory()->create([
            'name' => 'CatStay Test',
            'email' => 'test@catstay.com',
            'phone' => '081234567890',
            'password' => 'CatStay123',
        ]);
    }

    // ==========================================
    // 1. PENGUJIAN REGISTRASI
    // ==========================================

    public function test_user_can_register(): void
    {
        $this->postJson('/api/register', [
            'name' => 'CatStay Test',
            'email' => 'test@catstay.com',
            'phone' => '081234567890',
            'password' => 'CatStay123',
            'password_confirmation' => 'CatStay123',
        ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'customer');

        $this->assertDatabaseHas('users', [
            'email' => 'test@catstay.com',
            'role' => 'customer',
        ]);

        $user = User::where(
            'email',
            'test@catstay.com'
        )->firstOrFail();

        $this->assertTrue(
            Hash::check('CatStay123', $user->password)
        );
    }

    // ==========================================
    // 2. PENGUJIAN LOGIN
    // ==========================================

    public function test_user_can_login(): void
    {
        $this->createUser();

        $this->postJson('/api/login', [
            'email' => 'test@catstay.com',
            'password' => 'CatStay123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'token',
                'token_type',
                'data',
            ]);

        $this->assertDatabaseCount(
            'personal_access_tokens',
            1
        );
    }

    // ==========================================
    // 3. PENGUJIAN PASSWORD SALAH
    // ==========================================

    public function test_login_with_wrong_password(): void
    {
        $this->createUser();

        $this->postJson('/api/login', [
            'email' => 'test@catstay.com',
            'password' => 'PasswordSalah',
        ])->assertStatus(401);

        $this->assertDatabaseCount(
            'personal_access_tokens',
            0
        );
    }

    // ==========================================
    // 4. MENAMPILKAN PROFIL
    // ==========================================

    public function test_user_can_view_profile(): void
    {
        $user = $this->createUser();

        $token = $user->createToken('test')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath(
                'data.email',
                'test@catstay.com'
            );
    }

    // ==========================================
    // 5. MEMPERBARUI PROFIL
    // ==========================================

    public function test_user_can_update_profile(): void
    {
        $user = $this->createUser();

        $token = $user->createToken('test')
            ->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile', [
                'name' => 'CatStay Updated',
                'email' => 'test@catstay.com',
                'phone' => '081234567890',
                'address' => 'Bekasi',
            ])
            ->assertOk()
            ->assertJsonPath(
                'data.name',
                'CatStay Updated'
            );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'CatStay Updated',
            'address' => 'Bekasi',
        ]);
    }

    // ==========================================
    // 6. MENGUBAH KATA SANDI
    // ==========================================

    public function test_user_can_change_password(): void
    {
        $user = $this->createUser();

        $token = $user->createToken('test')
            ->plainTextToken;

        $user->createToken('other-device');

        $this->withToken($token)
            ->putJson('/api/change-password', [
                'current_password' => 'CatStay123',
                'password' => 'CatStayBaru123',
                'password_confirmation' => 'CatStayBaru123',
            ])
            ->assertOk();

        $this->assertTrue(
            Hash::check(
                'CatStayBaru123',
                $user->fresh()->password
            )
        );

        $this->assertDatabaseCount(
            'personal_access_tokens',
            0
        );

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertStatus(401);
    }

    // ==========================================
    // 7. PENGUJIAN LOGOUT
    // ==========================================

    public function test_user_can_logout(): void
    {
        $user = $this->createUser();

        $token = $user->createToken('test')
            ->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount(
            'personal_access_tokens',
            0
        );

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertStatus(401);
    }

    // ==========================================
    // 8. MENOLAK AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_profile(): void
    {
        $this->getJson('/api/profile')
            ->assertStatus(401);
    }
}
