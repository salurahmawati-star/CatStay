<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use App\Models\AdditionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private Cat $cat;
    private Room $room;
    private AdditionalService $grooming;
    private AdditionalService $extraFood;
    private string $token;

    // ==========================================
    // PERSIAPAN DATA PENGUJIAN
    // ==========================================

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->token = $this->user
            ->createToken('booking-test')
            ->plainTextToken;

        $this->cat = $this->createCat($this->user);

        $this->room = Room::create([
            'name' => 'Standard Room',
            'description' => 'Kamar pengujian',
            'price_per_day' => 50000,
            'capacity' => 10,
            'facilities' => [
                'Tempat tidur',
                'Tempat makan dan minum',
            ],
            'is_active' => true,
        ]);

        $this->grooming = AdditionalService::create([
            'name' => 'Grooming',
            'description' => 'Perawatan kucing',
            'price' => 35000,
            'is_active' => true,
        ]);

        $this->extraFood = AdditionalService::create([
            'name' => 'Makanan Tambahan',
            'description' => 'Makanan ekstra',
            'price' => 15000,
            'is_active' => true,
        ]);
    }

    private function createCat(User $user): Cat
    {
        return $user->cats()->create([
            'name' => 'Mochi',
            'breed' => 'British Shorthair',
            'age' => '2 tahun',
            'gender' => 'Betina',
            'notes' => 'Kucing sehat.',
        ]);
    }

    private function bookingData(): array
    {
        return [
            'cat_id' => $this->cat->id,
            'room_id' => $this->room->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'additional_services' => [
                $this->grooming->id,
                $this->extraFood->id,
            ],
            'notes' => 'Mohon dirawat dengan baik.',
        ];
    }

    private function createBooking(
        ?User $user = null,
        ?Cat $cat = null
    ): Booking {
        $user = $user ?? $this->user;
        $cat = $cat ?? $this->cat;

        return $user->bookings()->create([
            'booking_code' => 'CS-TEST-'
                . \Illuminate\Support\Str::ulid(),
            'cat_id' => $cat->id,
            'room_id' => $this->room->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'duration' => 3,
            'room_price' => 50000,
            'room_total' => 150000,
            'additional_total' => 0,
            'total_price' => 150000,
            'status' => 'pending',
        ]);
    }

    // ==========================================
    // 1. ESTIMASI BIAYA PEMESANAN
    // ==========================================

    public function test_can_calculate_booking_estimate(): void
    {
        $this->withToken($this->token)
            ->postJson(
                '/api/bookings/estimate',
                $this->bookingData()
            )
            ->assertOk()
            ->assertJsonPath('data.duration', 3)
            ->assertJsonPath('data.room_total', 150000)
            ->assertJsonPath('data.additional_total', 50000)
            ->assertJsonPath('data.total_price', 200000);

        $this->assertDatabaseCount('bookings', 0);
    }

    // ==========================================
    // 2. MEMBUAT PEMESANAN
    // ==========================================

    public function test_user_can_create_booking(): void
    {
        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_price', 200000);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->user->id,
            'cat_id' => $this->cat->id,
            'total_price' => 200000,
            'status' => 'pending',
        ]);

        $this->assertDatabaseCount('booking_services', 2);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'type' => 'booking',
        ]);
    }

    // ==========================================
    // 3. PEMESANAN TANPA LAYANAN TAMBAHAN
    // ==========================================

    public function test_booking_without_additional_services(): void
    {
        $data = $this->bookingData();

        $data['additional_services'] = [];

        $this->withToken($this->token)
            ->postJson('/api/bookings', $data)
            ->assertStatus(201)
            ->assertJsonPath('data.additional_total', 0)
            ->assertJsonPath('data.total_price', 150000);

        $this->assertDatabaseCount('booking_services', 0);
    }

    // ==========================================
    // 4. MENAMPILKAN RIWAYAT PEMESANAN
    // ==========================================

    public function test_user_can_get_own_bookings(): void
    {
        $booking = $this->createBooking();

        $otherCat = $this->createCat($this->otherUser);

        $this->createBooking(
            $this->otherUser,
            $otherCat
        );

        $this->withToken($this->token)
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id);
    }

    // ==========================================
    // 5. MENAMPILKAN DETAIL PEMESANAN
    // ==========================================

    public function test_user_can_view_booking_detail(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->token)
            ->getJson('/api/bookings/' . $booking->id)
            ->assertOk()
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonPath('data.total_price', 150000);
    }

    // ==========================================
    // 6. VALIDASI TANGGAL PEMESANAN
    // ==========================================

    public function test_invalid_booking_dates(): void
    {
        $data = $this->bookingData();

        $data['check_out'] = $data['check_in'];

        $this->withToken($this->token)
            ->postJson('/api/bookings', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['check_out']);
    }

    // ==========================================
    // 7. MENOLAK TANGGAL MASA LALU
    // ==========================================

    public function test_cannot_book_past_date(): void
    {
        $data = $this->bookingData();

        $data['check_in'] = now()
            ->subDay()
            ->toDateString();

        $this->withToken($this->token)
            ->postJson('/api/bookings', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['check_in']);
    }

    // ==========================================
    // 8. MENOLAK KUCING MILIK PENGGUNA LAIN
    // ==========================================

    public function test_cannot_book_other_users_cat(): void
    {
        $otherCat = $this->createCat($this->otherUser);

        $data = $this->bookingData();

        $data['cat_id'] = $otherCat->id;

        $this->withToken($this->token)
            ->postJson('/api/bookings', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cat_id']);
    }

    // ==========================================
    // 9. MENCEGAH PEMESANAN GANDA
    // ==========================================

    public function test_cannot_create_overlapping_cat_booking(): void
    {
        $this->createBooking();

        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cat_id']);
    }

    // ==========================================
    // 10. MENOLAK PEMESANAN KAMAR PENUH
    // ==========================================

    public function test_cannot_book_full_room(): void
    {
        $this->room->update([
            'capacity' => 1,
        ]);

        $otherCat = $this->createCat($this->otherUser);

        $this->createBooking(
            $this->otherUser,
            $otherCat
        );

        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);
    }

    // ==========================================
    // 11. MENOLAK KAMAR NONAKTIF
    // ==========================================

    public function test_cannot_book_inactive_room(): void
    {
        $this->room->update([
            'is_active' => false,
        ]);

        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);
    }

    // ==========================================
    // 12. MENOLAK LAYANAN NONAKTIF
    // ==========================================

    public function test_cannot_select_inactive_service(): void
    {
        $this->grooming->update([
            'is_active' => false,
        ]);

        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'additional_services',
            ]);
    }

    // ==========================================
    // 13. MENCEGAH MANIPULASI HARGA
    // ==========================================

    public function test_cannot_manipulate_booking_price(): void
    {
        $data = $this->bookingData();

        $data['room_price'] = 1;
        $data['room_total'] = 1;
        $data['additional_total'] = 1;
        $data['total_price'] = 1;
        $data['status'] = 'confirmed';
        $data['user_id'] = $this->otherUser->id;

        $this->withToken($this->token)
            ->postJson('/api/bookings', $data)
            ->assertStatus(201)
            ->assertJsonPath('data.total_price', 200000)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath(
                'data.user_id',
                $this->user->id
            );
    }

    // ==========================================
    // 14. MEMBATALKAN PEMESANAN
    // ==========================================

    public function test_user_can_cancel_pending_booking(): void
    {
        $booking = $this->createBooking();

        $this->withToken($this->token)
            ->putJson(
                '/api/bookings/' . $booking->id . '/cancel'
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);
    }

    // ==========================================
    // 15. MENOLAK PEMBATALAN PESANAN CONFIRMED
    // ==========================================

    public function test_cannot_cancel_confirmed_booking(): void
    {
        $booking = $this->createBooking();

        $booking->update([
            'status' => 'confirmed',
        ]);

        $this->withToken($this->token)
            ->putJson(
                '/api/bookings/' . $booking->id . '/cancel'
            )
            ->assertStatus(409);
    }

    // ==========================================
    // 16. MENOLAK AKSES PEMESANAN PENGGUNA LAIN
    // ==========================================

    public function test_cannot_view_other_users_booking(): void
    {
        $otherCat = $this->createCat($this->otherUser);

        $booking = $this->createBooking(
            $this->otherUser,
            $otherCat
        );

        $this->withToken($this->token)
            ->getJson('/api/bookings/' . $booking->id)
            ->assertStatus(404);
    }

    // ==========================================
    // 17. MENOLAK PEMBATALAN PESANAN ORANG LAIN
    // ==========================================

    public function test_cannot_cancel_other_users_booking(): void
    {
        $otherCat = $this->createCat($this->otherUser);

        $booking = $this->createBooking(
            $this->otherUser,
            $otherCat
        );

        $this->withToken($this->token)
            ->putJson(
                '/api/bookings/' . $booking->id . '/cancel'
            )
            ->assertStatus(404);
    }

    // ==========================================
    // 18. MENOLAK AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_bookings(): void
    {
        $this->getJson('/api/bookings')
            ->assertStatus(401);
    }

    // ==========================================
    // 19. MENOLAK PEMBATALAN DENGAN PEMBAYARAN
    // ==========================================

    public function test_cannot_cancel_booking_with_payment(): void
    {
        $booking = $this->createBooking();

        $booking->payment()->create([
            'payment_method' => 'bank_transfer',
            'amount' => 150000,
            'status' => 'pending',
        ]);

        $this->withToken($this->token)
            ->putJson(
                '/api/bookings/' . $booking->id . '/cancel'
            )
            ->assertStatus(409);
    }

    // ==========================================
    // 20. KAMAR TERSEDIA SETELAH PEMBATALAN
    // ==========================================

    public function test_cancelled_booking_does_not_use_capacity(): void
    {
        $this->room->update([
            'capacity' => 1,
        ]);

        $booking = $this->createBooking();

        $booking->update([
            'status' => 'cancelled',
        ]);

        $this->withToken($this->token)
            ->postJson(
                '/api/bookings',
                $this->bookingData()
            )
            ->assertStatus(201);
    }
}
