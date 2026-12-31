<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->token = $this->user
            ->createToken('test')
            ->plainTextToken;
    }

    // Data kucing untuk pengujian
    private function catData(): array
    {
        return [
            'name' => 'Mochi',
            'breed' => 'British Shorthair',
            'age' => '2 tahun',
            'gender' => 'Betina',
            'notes' => 'Kucing dalam kondisi sehat.',
        ];
    }

    private function createCat(User $user): Cat
    {
        return $user->cats()->create(
            $this->catData()
        );
    }

    // ==========================================
    // 1. MENAMBAHKAN DATA KUCING
    // ==========================================

    public function test_user_can_create_cat(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/cats', $this->catData())
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Mochi');

        $this->assertDatabaseHas('cats', [
            'user_id' => $this->user->id,
            'name' => 'Mochi',
        ]);
    }

    // ==========================================
    // 2. MENAMPILKAN DAFTAR KUCING SENDIRI
    // ==========================================

    public function test_user_can_get_own_cats(): void
    {
        $cat = $this->createCat($this->user);

        $this->createCat($this->otherUser);

        $this->withToken($this->token)
            ->getJson('/api/cats')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cat->id);
    }

    // ==========================================
    // 3. MENAMPILKAN DETAIL KUCING
    // ==========================================

    public function test_user_can_view_cat_detail(): void
    {
        $cat = $this->createCat($this->user);

        $this->withToken($this->token)
            ->getJson('/api/cats/' . $cat->id)
            ->assertOk()
            ->assertJsonPath('data.id', $cat->id)
            ->assertJsonPath('data.name', 'Mochi');
    }

    // ==========================================
    // 4. MEMPERBARUI DATA KUCING
    // ==========================================

    public function test_user_can_update_cat(): void
    {
        $cat = $this->createCat($this->user);

        $data = $this->catData();

        $data['name'] = 'Luna';
        $data['age'] = '3 tahun';

        $this->withToken($this->token)
            ->putJson('/api/cats/' . $cat->id, $data)
            ->assertOk()
            ->assertJsonPath('data.name', 'Luna');

        $this->assertDatabaseHas('cats', [
            'id' => $cat->id,
            'name' => 'Luna',
            'age' => '3 tahun',
        ]);
    }

    // ==========================================
    // 5. MENGHAPUS DATA KUCING
    // ==========================================

    public function test_user_can_delete_cat(): void
    {
        $cat = $this->createCat($this->user);

        $this->withToken($this->token)
            ->deleteJson('/api/cats/' . $cat->id)
            ->assertOk();

        $this->assertDatabaseMissing('cats', [
            'id' => $cat->id,
        ]);
    }

    // ==========================================
    // 6. VALIDASI DATA KUCING
    // ==========================================

    public function test_cat_validation(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/cats', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'breed',
                'age',
                'gender',
            ]);
    }

    // ==========================================
    // 7. AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_cats(): void
    {
        $this->getJson('/api/cats')
            ->assertStatus(401);
    }

    // ==========================================
    // 8. MELIHAT KUCING MILIK PENGGUNA LAIN
    // ==========================================

    public function test_cannot_view_other_users_cat(): void
    {
        $cat = $this->createCat($this->otherUser);

        $this->withToken($this->token)
            ->getJson('/api/cats/' . $cat->id)
            ->assertStatus(404);
    }

    // ==========================================
    // 9. MENGUBAH KUCING MILIK PENGGUNA LAIN
    // ==========================================

    public function test_cannot_update_other_users_cat(): void
    {
        $cat = $this->createCat($this->otherUser);

        $data = $this->catData();
        $data['name'] = 'Nama Baru';

        $this->withToken($this->token)
            ->putJson('/api/cats/' . $cat->id, $data)
            ->assertStatus(404);

        $this->assertDatabaseHas('cats', [
            'id' => $cat->id,
            'name' => 'Mochi',
        ]);
    }

    // ==========================================
    // 10. MENGHAPUS KUCING MILIK PENGGUNA LAIN
    // ==========================================

    public function test_cannot_delete_other_users_cat(): void
    {
        $cat = $this->createCat($this->otherUser);

        $this->withToken($this->token)
            ->deleteJson('/api/cats/' . $cat->id)
            ->assertStatus(404);

        $this->assertDatabaseHas('cats', [
            'id' => $cat->id,
        ]);
    }

    // ==========================================
    // 11. MENCEGAH MANIPULASI USER ID
    // ==========================================

    public function test_cannot_assign_cat_to_other_user(): void
    {
        $data = $this->catData();

        $data['user_id'] = $this->otherUser->id;

        $this->withToken($this->token)
            ->postJson('/api/cats', $data)
            ->assertStatus(201)
            ->assertJsonPath(
                'data.user_id',
                $this->user->id
            );
    }

    // ==========================================
    // 12. KUCING DENGAN RIWAYAT PEMESANAN
    // ==========================================

    public function test_cannot_delete_cat_with_booking(): void
    {
        $cat = $this->createCat($this->user);

        $room = Room::create([
            'name' => 'Standard Room',
            'description' => 'Kamar pengujian',
            'price_per_day' => 50000,
            'capacity' => 10,
            'is_active' => true,
        ]);

        Booking::create([
            'booking_code' => 'CS-TEST-001',
            'user_id' => $this->user->id,
            'cat_id' => $cat->id,
            'room_id' => $room->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'duration' => 2,
            'room_price' => 50000,
            'room_total' => 100000,
            'additional_total' => 0,
            'total_price' => 100000,
            'status' => 'pending',
        ]);

        $this->withToken($this->token)
            ->deleteJson('/api/cats/' . $cat->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('cats', [
            'id' => $cat->id,
        ]);
    }
}
