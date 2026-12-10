<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DailyReportApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private User $admin;
    private User $staff;

    private Booking $booking;

    private string $token;
    private string $otherToken;
    private string $adminToken;
    private string $staffToken;

    // ==========================================
    // PERSIAPAN DATA PENGUJIAN
    // ==========================================

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'staff',
        ]);

        $this->token = $this->user
            ->createToken('customer-test')
            ->plainTextToken;

        $this->otherToken = $this->otherUser
            ->createToken('other-test')
            ->plainTextToken;

        $this->adminToken = $this->admin
            ->createToken('admin-test')
            ->plainTextToken;

        $this->staffToken = $this->staff
            ->createToken('staff-test')
            ->plainTextToken;

        $cat = $this->user->cats()->create([
            'name' => 'Mochi',
            'breed' => 'British Shorthair',
            'age' => '2 tahun',
            'gender' => 'Betina',
            'notes' => 'Kucing sehat.',
        ]);

        $room = Room::create([
            'name' => 'Standard Room',
            'description' => 'Kamar pengujian',
            'price_per_day' => 50000,
            'capacity' => 10,
            'facilities' => ['Tempat tidur'],
            'is_active' => true,
        ]);

        $this->booking = $this->user
            ->bookings()
            ->create([
                'booking_code' => 'CS-TEST-' . Str::ulid(),
                'cat_id' => $cat->id,
                'room_id' => $room->id,
                'check_in' => now()->subDays(2)->toDateString(),
                'check_out' => now()->addDay()->toDateString(),
                'duration' => 3,
                'room_price' => 50000,
                'room_total' => 150000,
                'additional_total' => 0,
                'total_price' => 150000,
                'status' => 'checked_in',
            ]);
    }

    // ==========================================
    // HELPER PENGUJIAN
    // ==========================================

    private function reportUrl(): string
    {
        return '/api/bookings/'
            . $this->booking->id
            . '/reports';
    }

    private function reportData(array $overrides = []): array
    {
        return array_merge([
            'report_date' => now()->toDateString(),
            'health' => 'Sehat',
            'food' => 'Sudah makan',
            'drink' => 'Sudah minum',
            'activity' => 'Aktif dan bermain',
            'cleanliness' => 'Bersih',
            'notes' => 'Mochi dalam kondisi sehat dan nyaman.',
        ], $overrides);
    }

    private function createReport(array $overrides = [])
    {
        return $this->booking->dailyReports()
            ->create($this->reportData($overrides));
    }

    // ==========================================
    // 1. ADMIN MEMBUAT LAPORAN
    // ==========================================

    public function test_admin_can_create_report(): void
    {
        $this->withToken($this->adminToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.health', 'Sehat');

        $this->assertDatabaseHas('daily_reports', [
            'booking_id' => $this->booking->id,
            'health' => 'Sehat',
            'food' => 'Sudah makan',
        ]);
    }

    // ==========================================
    // 2. STAFF MEMBUAT LAPORAN
    // ==========================================

    public function test_staff_can_create_report(): void
    {
        $this->withToken($this->staffToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(201);

        $this->assertDatabaseCount('daily_reports', 1);
    }

    // ==========================================
    // 3. NOTIFIKASI OTOMATIS
    // ==========================================

    public function test_report_creates_notification(): void
    {
        $this->withToken($this->staffToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(201);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'booking_id' => $this->booking->id,
            'title' => 'Laporan Harian Tersedia',
            'type' => 'daily_report',
            'is_read' => false,
        ]);
    }

    // ==========================================
    // 4. CUSTOMER MELIHAT DAFTAR LAPORAN
    // ==========================================

    public function test_customer_can_view_own_reports(): void
    {
        $this->createReport();

        $this->createReport([
            'report_date' => now()->subDay()->toDateString(),
        ]);

        $this->withToken($this->token)
            ->getJson($this->reportUrl())
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ==========================================
    // 5. CUSTOMER MELIHAT DETAIL LAPORAN
    // ==========================================

    public function test_customer_can_view_report_detail(): void
    {
        $report = $this->createReport();

        $this->withToken($this->token)
            ->getJson(
                $this->reportUrl() . '/' . $report->id
            )
            ->assertOk()
            ->assertJsonPath('data.id', $report->id)
            ->assertJsonPath('data.health', 'Sehat');
    }

    // ==========================================
    // 6. CUSTOMER TIDAK BOLEH MEMBUAT LAPORAN
    // ==========================================

    public function test_customer_cannot_create_report(): void
    {
        $this->withToken($this->token)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(403);

        $this->assertDatabaseCount('daily_reports', 0);
    }

    // ==========================================
    // 7. KEAMANAN DAFTAR LAPORAN
    // ==========================================

    public function test_cannot_view_other_users_reports(): void
    {
        $this->createReport();

        $this->withToken($this->otherToken)
            ->getJson($this->reportUrl())
            ->assertStatus(404);
    }

    // ==========================================
    // 8. KEAMANAN DETAIL LAPORAN
    // ==========================================

    public function test_cannot_view_other_users_report_detail(): void
    {
        $report = $this->createReport();

        $this->withToken($this->otherToken)
            ->getJson(
                $this->reportUrl() . '/' . $report->id
            )
            ->assertStatus(404);
    }

    // ==========================================
    // 9. ADMIN MELIHAT LAPORAN CUSTOMER
    // ==========================================

    public function test_admin_can_view_customer_reports(): void
    {
        $this->createReport();

        $this->withToken($this->adminToken)
            ->getJson($this->reportUrl())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ==========================================
    // 10. STAFF MELIHAT LAPORAN CUSTOMER
    // ==========================================

    public function test_staff_can_view_customer_reports(): void
    {
        $this->createReport();

        $this->withToken($this->staffToken)
            ->getJson($this->reportUrl())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ==========================================
    // 11. VALIDASI FIELD WAJIB
    // ==========================================

    public function test_report_requires_mandatory_fields(): void
    {
        $this->withToken($this->adminToken)
            ->postJson($this->reportUrl(), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'report_date',
                'health',
                'food',
                'drink',
                'activity',
                'cleanliness',
            ]);
    }

    // ==========================================
    // 12. MENCEGAH LAPORAN GANDA
    // ==========================================

    public function test_cannot_create_duplicate_daily_report(): void
    {
        $this->createReport();

        $this->withToken($this->staffToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(409);

        $this->assertDatabaseCount('daily_reports', 1);
    }

    // ==========================================
    // 13. VALIDASI TANGGAL MASA DEPAN
    // ==========================================

    public function test_cannot_create_future_report(): void
    {
        $this->withToken($this->staffToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData([
                    'report_date' => now()
                        ->addDay()
                        ->toDateString(),
                ])
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'report_date',
            ]);
    }

    // ==========================================
    // 14. VALIDASI PERIODE PENITIPAN
    // ==========================================

    public function test_report_date_must_be_within_booking(): void
    {
        $this->withToken($this->adminToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData([
                    'report_date' => now()
                        ->subDays(5)
                        ->toDateString(),
                ])
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'report_date',
            ]);
    }

    // ==========================================
    // 15. BOOKING BELUM CHECK-IN
    // ==========================================

    public function test_cannot_create_report_before_checkin(): void
    {
        $this->booking->update([
            'status' => 'confirmed',
        ]);

        $this->withToken($this->staffToken)
            ->postJson(
                $this->reportUrl(),
                $this->reportData()
            )
            ->assertStatus(409);
    }

    // ==========================================
    // 16. STAFF MEMPERBARUI LAPORAN
    // ==========================================

    public function test_staff_can_update_report(): void
    {
        $report = $this->createReport();

        $this->withToken($this->staffToken)
            ->putJson(
                $this->reportUrl() . '/' . $report->id,
                $this->reportData([
                    'health' => 'Sangat sehat',
                    'notes' => 'Mochi aktif dan ceria.',
                ])
            )
            ->assertOk()
            ->assertJsonPath(
                'data.health',
                'Sangat sehat'
            );

        $this->assertDatabaseHas('daily_reports', [
            'id' => $report->id,
            'health' => 'Sangat sehat',
            'notes' => 'Mochi aktif dan ceria.',
        ]);
    }

    // ==========================================
    // 17. CUSTOMER TIDAK BOLEH MENGUBAH LAPORAN
    // ==========================================

    public function test_customer_cannot_update_report(): void
    {
        $report = $this->createReport();

        $this->withToken($this->token)
            ->putJson(
                $this->reportUrl() . '/' . $report->id,
                $this->reportData([
                    'health' => 'Diubah customer',
                ])
            )
            ->assertStatus(403);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $report->id,
            'health' => 'Sehat',
        ]);
    }

    // ==========================================
    // 18. ADMIN MENGHAPUS LAPORAN
    // ==========================================

    public function test_admin_can_delete_report(): void
    {
        $report = $this->createReport();

        $this->withToken($this->adminToken)
            ->deleteJson(
                $this->reportUrl() . '/' . $report->id
            )
            ->assertOk();

        $this->assertDatabaseMissing('daily_reports', [
            'id' => $report->id,
        ]);
    }

    // ==========================================
    // 19. STAFF TIDAK BOLEH MENGHAPUS LAPORAN
    // ==========================================

    public function test_staff_cannot_delete_report(): void
    {
        $report = $this->createReport();

        $this->withToken($this->staffToken)
            ->deleteJson(
                $this->reportUrl() . '/' . $report->id
            )
            ->assertStatus(403);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $report->id,
        ]);
    }

    // ==========================================
    // 20. MENOLAK AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_reports(): void
    {
        $report = $this->createReport();

        $detailUrl = $this->reportUrl()
            . '/' . $report->id;

        $this->getJson($this->reportUrl())
            ->assertStatus(401);

        $this->getJson($detailUrl)
            ->assertStatus(401);

        $this->postJson(
            $this->reportUrl(),
            $this->reportData()
        )->assertStatus(401);

        $this->putJson(
            $detailUrl,
            $this->reportData()
        )->assertStatus(401);

        $this->deleteJson($detailUrl)
            ->assertStatus(401);
    }
}
