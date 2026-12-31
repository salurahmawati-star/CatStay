<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\AdditionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleApiTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $staff;

    private Room $room;
    private Booking $booking;
    private Payment $payment;

    private string $customerToken;
    private string $adminToken;
    private string $staffToken;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'staff',
        ]);

        $this->customerToken = $this->customer
            ->createToken('customer-test')
            ->plainTextToken;

        $this->adminToken = $this->admin
            ->createToken('admin-test')
            ->plainTextToken;

        $this->staffToken = $this->staff
            ->createToken('staff-test')
            ->plainTextToken;

        $cat = $this->customer->cats()->create([
            'name' => 'Mochi',
            'breed' => 'Persia',
            'age' => '2 tahun',
            'gender' => 'Betina',
        ]);

        $this->room = Room::create([
            'name' => 'Standard Room',
            'description' => 'Kamar nyaman.',
            'price_per_day' => 50000,
            'capacity' => 10,
            'is_active' => true,
        ]);

        $this->booking = $this->customer
            ->bookings()
            ->create([
                'booking_code' => 'CS-ROLE-TEST',
                'cat_id' => $cat->id,
                'room_id' => $this->room->id,
                'check_in' => now()->toDateString(),
                'check_out' => now()->addDays(3)->toDateString(),
                'duration' => 3,
                'room_price' => 50000,
                'room_total' => 150000,
                'additional_total' => 0,
                'total_price' => 150000,
                'status' => 'confirmed',
            ]);

        $this->payment = $this->booking
            ->payment()
            ->create([
                'payment_method' => 'cash',
                'amount' => 150000,
                'status' => 'verified',
                'paid_at' => now(),
                'verified_at' => now(),
            ]);
    }

    private function roomData(): array
    {
        return [
            'name' => 'Deluxe Room',
            'description' => 'Kamar lebih luas.',
            'price_per_day' => 75000,
            'capacity' => 5,
            'facilities' => ['AC', 'Tempat tidur'],
            'is_active' => true,
        ];
    }

    private function serviceData(): array
    {
        return [
            'name' => 'Grooming',
            'description' => 'Perawatan kucing.',
            'price' => 35000,
            'is_active' => true,
        ];
    }

    private function staffBookingUrl(): string
    {
        return '/api/staff/bookings/'
            . $this->booking->id;
    }

    private function verifyUrl(): string
    {
        return '/api/bookings/'
            . $this->booking->id
            . '/payment/verify';
    }

    // 1. ADMIN DASHBOARD

    public function test_admin_can_access_dashboard(): void
    {
        $this->withToken($this->adminToken)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_customers', 1)
            ->assertJsonPath('data.total_staff', 1)
            ->assertJsonPath('data.total_revenue', 150000);
    }

    // 2. CUSTOMER DITOLAK

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $this->withToken($this->customerToken)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403);
    }

    // 3. STAFF DITOLAK

    public function test_staff_cannot_access_admin_dashboard(): void
    {
        $this->withToken($this->staffToken)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403);
    }

    // 4. ADMIN MELIHAT KAMAR

    public function test_admin_can_list_rooms(): void
    {
        $this->withToken($this->adminToken)
            ->getJson('/api/admin/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // 5. ADMIN MENAMBAHKAN KAMAR

    public function test_admin_can_create_room(): void
    {
        $this->withToken($this->adminToken)
            ->postJson('/api/admin/rooms', $this->roomData())
            ->assertCreated();

        $this->assertDatabaseHas('rooms', [
            'name' => 'Deluxe Room',
            'price_per_day' => 75000,
        ]);
    }

    // 6. ADMIN MENGUBAH KAMAR

    public function test_admin_can_update_room(): void
    {
        $data = $this->roomData();

        $data['capacity'] = 15;

        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/rooms/' . $this->room->id,
                $data
            )
            ->assertOk();

        $this->assertEquals(
            75000,
            $this->room->fresh()->price_per_day
        );
    }

    // 7. KAPASITAS KAMAR AKTIF TIDAK BOLEH DIKURANGI

    public function test_cannot_reduce_active_room_capacity(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/rooms/' . $this->room->id,
                $this->roomData()
            )
            ->assertStatus(409);
    }

    // 8. ADMIN MENONAKTIFKAN KAMAR

    public function test_admin_can_deactivate_room(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/rooms/'
                . $this->room->id
                . '/deactivate'
            )
            ->assertOk();

        $this->assertFalse(
            $this->room->fresh()->is_active
        );
    }

    // 9. STAFF TIDAK BOLEH MENAMBAHKAN KAMAR

    public function test_staff_cannot_create_room(): void
    {
        $this->withToken($this->staffToken)
            ->postJson('/api/admin/rooms', $this->roomData())
            ->assertStatus(403);
    }

    // 10. ADMIN MENAMBAHKAN LAYANAN

    public function test_admin_can_create_service(): void
    {
        $this->withToken($this->adminToken)
            ->postJson(
                '/api/admin/additional-services',
                $this->serviceData()
            )
            ->assertCreated();

        $this->assertDatabaseHas('additional_services', [
            'name' => 'Grooming',
        ]);
    }

    // 11. ADMIN MENGUBAH LAYANAN

    public function test_admin_can_update_service(): void
    {
        $service = AdditionalService::create(
            $this->serviceData()
        );

        $data = $this->serviceData();

        $data['price'] = 45000;

        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/additional-services/' . $service->id,
                $data
            )
            ->assertOk();

        $this->assertEquals(
            45000,
            $service->fresh()->price
        );
    }

    // 12. ADMIN MENONAKTIFKAN LAYANAN

    public function test_admin_can_deactivate_service(): void
    {
        $service = AdditionalService::create(
            $this->serviceData()
        );

        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/additional-services/'
                . $service->id
                . '/deactivate'
            )
            ->assertOk();

        $this->assertFalse(
            $service->fresh()->is_active
        );
    }

    // 13. ADMIN MELIHAT PENGGUNA

    public function test_admin_can_list_users(): void
    {
        $this->withToken($this->adminToken)
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    // 14. ADMIN MEMBUAT AKUN STAFF

    public function test_admin_can_create_staff(): void
    {
        $this->withToken($this->adminToken)
            ->postJson('/api/admin/staff', [
                'name' => 'Staff CatStay',
                'email' => 'newstaff@example.com',
                'phone' => '081234567890',
                'password' => 'TestStaff12345!',
                'password_confirmation' => 'TestStaff12345!',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'staff');

        $user = User::where(
            'email',
            'newstaff@example.com'
        )->firstOrFail();

        $this->assertTrue(
            Hash::check('TestStaff12345!', $user->password)
        );
    }

    // 15. STAFF TIDAK BOLEH MEMBUAT STAFF

    public function test_staff_cannot_create_staff(): void
    {
        $this->withToken($this->staffToken)
            ->postJson('/api/admin/staff', [])
            ->assertStatus(403);
    }

    // 16. ADMIN MENGUBAH ROLE

    public function test_admin_can_change_customer_role(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/users/'
                . $this->customer->id
                . '/role',
                ['role' => 'staff']
            )
            ->assertOk();

        $this->assertEquals(
            'staff',
            $this->customer->fresh()->role
        );

        $this->assertEquals(
            0,
            $this->customer->tokens()->count()
        );
    }

    // 17. ROLE ADMIN TIDAK BOLEH DIUBAH

    public function test_admin_role_cannot_be_changed(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/users/'
                . $this->admin->id
                . '/role',
                ['role' => 'customer']
            )
            ->assertStatus(403);
    }

    // 18. TIDAK BOLEH PROMOSI MENJADI ADMIN

    public function test_cannot_promote_user_to_admin(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                '/api/admin/users/'
                . $this->customer->id
                . '/role',
                ['role' => 'admin']
            )
            ->assertStatus(422);
    }

    // 19. STAFF MELIHAT PEMESANAN

    public function test_staff_can_list_bookings(): void
    {
        $this->withToken($this->staffToken)
            ->getJson('/api/staff/bookings')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    // 20. STAFF MELIHAT DETAIL PEMESANAN

    public function test_staff_can_view_booking(): void
    {
        $this->withToken($this->staffToken)
            ->getJson($this->staffBookingUrl())
            ->assertOk()
            ->assertJsonPath(
                'data.booking_code',
                'CS-ROLE-TEST'
            );
    }

    // 21. CUSTOMER TIDAK BOLEH MENGAKSES STAFF API

    public function test_customer_cannot_access_staff_bookings(): void
    {
        $this->withToken($this->customerToken)
            ->getJson('/api/staff/bookings')
            ->assertStatus(403);
    }

    // 22. STAFF MELAKUKAN CHECK-IN

    public function test_staff_can_check_in_booking(): void
    {
        $this->withToken($this->staffToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-in'
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'checked_in');

        $this->assertDatabaseHas('notifications', [
            'booking_id' => $this->booking->id,
            'user_id' => $this->customer->id,
            'title' => 'Check-in Berhasil',
        ]);
    }

    // 23. ADMIN MELAKUKAN CHECK-IN

    public function test_admin_can_check_in_booking(): void
    {
        $this->withToken($this->adminToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-in'
            )
            ->assertOk();
    }

    // 24. CUSTOMER TIDAK BOLEH CHECK-IN

    public function test_customer_cannot_check_in_booking(): void
    {
        $this->withToken($this->customerToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-in'
            )
            ->assertStatus(403);
    }

    // 25. BOOKING PENDING TIDAK BOLEH CHECK-IN

    public function test_pending_booking_cannot_check_in(): void
    {
        $this->booking->update([
            'status' => 'pending',
        ]);

        $this->withToken($this->staffToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-in'
            )
            ->assertStatus(409);
    }

    // 26. CHECK-IN DI LUAR JADWAL DITOLAK

    public function test_cannot_check_in_before_schedule(): void
    {
        $this->booking->update([
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
        ]);

        $this->withToken($this->staffToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-in'
            )
            ->assertStatus(409);
    }

    // 27. STAFF MELAKUKAN CHECK-OUT

    public function test_staff_can_check_out_booking(): void
    {
        $this->booking->update([
            'status' => 'checked_in',
        ]);

        $this->withToken($this->staffToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-out'
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('notifications', [
            'booking_id' => $this->booking->id,
            'title' => 'Penitipan Selesai',
        ]);
    }

    // 28. TIDAK BOLEH CHECK-OUT SEBELUM CHECK-IN

    public function test_cannot_check_out_before_check_in(): void
    {
        $this->withToken($this->staffToken)
            ->putJson(
                $this->staffBookingUrl() . '/check-out'
            )
            ->assertStatus(409);
    }

    // 29. TRANSFER TANPA BUKTI TIDAK BOLEH DIVERIFIKASI

    public function test_transfer_requires_payment_proof(): void
    {
        $this->booking->update([
            'status' => 'pending',
        ]);

        $this->payment->update([
            'payment_method' => 'bank_transfer',
            'status' => 'pending',
            'payment_proof' => null,
        ]);

        $this->withToken($this->adminToken)
            ->putJson($this->verifyUrl(), [
                'status' => 'verified',
            ])
            ->assertStatus(409);
    }

    // 30. GUEST TIDAK BOLEH MENGAKSES API PETUGAS

    public function test_guest_cannot_access_officer_routes(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertStatus(401);

        $this->getJson('/api/staff/bookings')
            ->assertStatus(401);

        $this->putJson(
            $this->staffBookingUrl() . '/check-in'
        )->assertStatus(401);
    }
}
