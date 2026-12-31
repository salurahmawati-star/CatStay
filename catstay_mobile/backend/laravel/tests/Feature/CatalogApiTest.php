<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\AdditionalService;
use Database\Seeders\RoomSeeder;
use Database\Seeders\AdditionalServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoomSeeder::class);
        $this->seed(AdditionalServiceSeeder::class);
    }

    // ==========================================
    // PENGUJIAN API KAMAR
    // ==========================================

    // 1. Menampilkan seluruh kamar
    public function test_can_get_all_rooms(): void
    {
        $this->getJson('/api/rooms')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');
    }

    // 2. Menampilkan detail kamar
    public function test_can_get_room_detail(): void
    {
        $room = Room::firstOrFail();

        $this->getJson('/api/rooms/' . $room->id)
            ->assertOk()
            ->assertJsonPath('data.id', $room->id)
            ->assertJsonPath('data.name', $room->name);
    }

    // 3. Kamar tidak ditemukan
    public function test_room_not_found(): void
    {
        $this->getJson('/api/rooms/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // 4. Kamar nonaktif tidak ditampilkan
    public function test_inactive_room_is_hidden(): void
    {
        $room = Room::firstOrFail();

        $room->update([
            'is_active' => false,
        ]);

        $this->getJson('/api/rooms')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/rooms/' . $room->id)
            ->assertStatus(404);
    }

    // ==========================================
    // PENGUJIAN API LAYANAN TAMBAHAN
    // ==========================================

    // 5. Menampilkan seluruh layanan tambahan
    public function test_can_get_all_services(): void
    {
        $this->getJson('/api/additional-services')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    // 6. Menampilkan detail layanan tambahan
    public function test_can_get_service_detail(): void
    {
        $service = AdditionalService::firstOrFail();

        $this->getJson(
            '/api/additional-services/' . $service->id
        )
            ->assertOk()
            ->assertJsonPath('data.id', $service->id)
            ->assertJsonPath('data.name', $service->name);
    }

    // 7. Layanan tambahan tidak ditemukan
    public function test_service_not_found(): void
    {
        $this->getJson('/api/additional-services/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // 8. Layanan nonaktif tidak ditampilkan
    public function test_inactive_service_is_hidden(): void
    {
        $service = AdditionalService::firstOrFail();

        $service->update([
            'is_active' => false,
        ]);

        $this->getJson('/api/additional-services')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson(
            '/api/additional-services/' . $service->id
        )->assertStatus(404);
    }
}
