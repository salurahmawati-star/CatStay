<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\DailyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private User $admin;
    private User $staff;

    private Cat $cat;
    private Booking $booking;
    private Payment $payment;
    private DailyReport $report;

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

        Storage::fake('local');

        $this->user = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->staff = User::factory()->create([
            'role' => 'staff',
        ]);

        $this->token = $this->user
            ->createToken('user-test')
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

        $this->cat = $this->user->cats()->create([
            'name' => 'Mochi',
            'breed' => 'British Shorthair',
            'age' => '2 tahun',
            'gender' => 'Betina',
        ]);

        $room = Room::create([
            'name' => 'Standard Room',
            'description' => 'Kamar nyaman.',
            'price_per_day' => 50000,
            'capacity' => 10,
            'is_active' => true,
        ]);

        $this->booking = $this->user
            ->bookings()
            ->create([
                'booking_code' => 'CS-UPLOAD-TEST',
                'cat_id' => $this->cat->id,
                'room_id' => $room->id,
                'check_in' => now()->subDay()->toDateString(),
                'check_out' => now()->addDays(2)->toDateString(),
                'duration' => 3,
                'room_price' => 50000,
                'room_total' => 150000,
                'additional_total' => 0,
                'total_price' => 150000,
                'status' => 'pending',
            ]);

        $this->payment = $this->booking
            ->payment()
            ->create([
                'payment_method' => 'bank_transfer',
                'amount' => 150000,
                'status' => 'pending',
            ]);

        $this->report = $this->booking
            ->dailyReports()
            ->create([
                'report_date' => now()->toDateString(),
                'health' => 'Sehat',
                'food' => 'Sudah makan',
                'drink' => 'Sudah minum',
                'activity' => 'Aktif',
                'cleanliness' => 'Bersih',
                'notes' => 'Mochi dalam kondisi sehat.',
            ]);
    }

    // ==========================================
    // HELPER URL
    // ==========================================

    private function catUrl(): string
    {
        return '/api/cats/'
            . $this->cat->id
            . '/photo';
    }

    private function reportUrl(): string
    {
        return '/api/bookings/'
            . $this->booking->id
            . '/reports/'
            . $this->report->id
            . '/photo';
    }

    private function paymentUrl(): string
    {
        return '/api/bookings/'
            . $this->booking->id
            . '/payment/proof';
    }

    // ==========================================
    // 1. UPLOAD FOTO PROFIL
    // ==========================================

    public function test_user_can_upload_profile_photo(): void
    {
        $file = UploadedFile::fake()
            ->image('profile.jpg');

        $this->withToken($this->token)
            ->postJson('/api/profile/photo', [
                'file' => $file,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $path = $this->user->fresh()->photo;

        $this->assertNotNull($path);

        Storage::disk('local')->assertExists($path);
    }

    // ==========================================
    // 2. MENAMPILKAN FOTO PROFIL
    // ==========================================

    public function test_user_can_view_profile_photo(): void
    {
        $path = 'profiles/test.jpg';

        Storage::disk('local')->put(
            $path,
            'test-image'
        );

        $this->user->update([
            'photo' => $path,
        ]);

        $this->withToken($this->token)
            ->get('/api/profile/photo')
            ->assertOk();
    }

    // ==========================================
    // 3. MENGGANTI FOTO PROFIL
    // ==========================================

    public function test_replacing_profile_removes_old_photo(): void
    {
        $oldPath = 'profiles/old.jpg';

        Storage::disk('local')->put(
            $oldPath,
            'old-image'
        );

        $this->user->update([
            'photo' => $oldPath,
        ]);

        $this->withToken($this->token)
            ->postJson('/api/profile/photo', [
                'file' => UploadedFile::fake()
                    ->image('new.jpg'),
            ])
            ->assertOk();

        Storage::disk('local')
            ->assertMissing($oldPath);

        Storage::disk('local')
            ->assertExists(
                $this->user->fresh()->photo
            );
    }

    // ==========================================
    // 4. FORMAT FOTO PROFIL TIDAK VALID
    // ==========================================

    public function test_profile_rejects_invalid_file(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/profile/photo', [
                'file' => UploadedFile::fake()
                    ->create(
                        'document.pdf',
                        100,
                        'application/pdf'
                    ),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    // ==========================================
    // 5. FOTO PROFIL MELEBIHI BATAS
    // ==========================================

    public function test_profile_rejects_large_photo(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/profile/photo', [
                'file' => UploadedFile::fake()
                    ->image('large.jpg')
                    ->size(3000),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    // ==========================================
    // 6. FILE WAJIB DIISI
    // ==========================================

    public function test_upload_requires_file(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/profile/photo', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    // ==========================================
    // 7. FOTO PROFIL BELUM TERSEDIA
    // ==========================================

    public function test_profile_photo_not_found(): void
    {
        $this->withToken($this->token)
            ->getJson('/api/profile/photo')
            ->assertStatus(404);
    }

    // ==========================================
    // 8. UPLOAD FOTO KUCING
    // ==========================================

    public function test_user_can_upload_cat_photo(): void
    {
        $this->withToken($this->token)
            ->postJson($this->catUrl(), [
                'file' => UploadedFile::fake()
                    ->image('mochi.jpg'),
            ])
            ->assertOk();

        $path = $this->cat->fresh()->photo;

        $this->assertNotNull($path);

        Storage::disk('local')->assertExists($path);
    }

    // ==========================================
    // 9. MENAMPILKAN FOTO KUCING
    // ==========================================

    public function test_user_can_view_cat_photo(): void
    {
        $path = 'cats/mochi.jpg';

        Storage::disk('local')->put(
            $path,
            'test-image'
        );

        $this->cat->update([
            'photo' => $path,
        ]);

        $this->withToken($this->token)
            ->get($this->catUrl())
            ->assertOk();
    }

    // ==========================================
    // 10. TIDAK BOLEH UPLOAD FOTO KUCING ORANG LAIN
    // ==========================================

    public function test_cannot_upload_other_users_cat_photo(): void
    {
        $this->withToken($this->otherToken)
            ->postJson($this->catUrl(), [
                'file' => UploadedFile::fake()
                    ->image('cat.jpg'),
            ])
            ->assertStatus(404);

        $this->assertNull(
            $this->cat->fresh()->photo
        );
    }

    // ==========================================
    // 11. TIDAK BOLEH MELIHAT FOTO KUCING ORANG LAIN
    // ==========================================

    public function test_cannot_view_other_users_cat_photo(): void
    {
        $path = 'cats/private.jpg';

        Storage::disk('local')->put(
            $path,
            'private-image'
        );

        $this->cat->update([
            'photo' => $path,
        ]);

        $this->withToken($this->otherToken)
            ->getJson($this->catUrl())
            ->assertStatus(404);
    }

    // ==========================================
    // 12. FOTO KUCING MELEBIHI BATAS
    // ==========================================

    public function test_cat_rejects_large_photo(): void
    {
        $this->withToken($this->token)
            ->postJson($this->catUrl(), [
                'file' => UploadedFile::fake()
                    ->image('large.jpg')
                    ->size(6000),
            ])
            ->assertStatus(422);
    }

    // ==========================================
    // 13. ADMIN UPLOAD FOTO LAPORAN
    // ==========================================

    public function test_admin_can_upload_report_photo(): void
    {
        $this->withToken($this->adminToken)
            ->postJson($this->reportUrl(), [
                'file' => UploadedFile::fake()
                    ->image('report.jpg'),
            ])
            ->assertOk();

        Storage::disk('local')->assertExists(
            $this->report->fresh()->photo
        );
    }

    // ==========================================
    // 14. STAFF UPLOAD FOTO LAPORAN
    // ==========================================

    public function test_staff_can_upload_report_photo(): void
    {
        $this->withToken($this->staffToken)
            ->postJson($this->reportUrl(), [
                'file' => UploadedFile::fake()
                    ->image('daily-report.png'),
            ])
            ->assertOk();

        Storage::disk('local')->assertExists(
            $this->report->fresh()->photo
        );
    }

    // ==========================================
    // 15. CUSTOMER TIDAK BOLEH UPLOAD FOTO LAPORAN
    // ==========================================

    public function test_customer_cannot_upload_report_photo(): void
    {
        $this->withToken($this->token)
            ->postJson($this->reportUrl(), [
                'file' => UploadedFile::fake()
                    ->image('report.jpg'),
            ])
            ->assertStatus(403);
    }

    // ==========================================
    // 16. CUSTOMER MELIHAT FOTO LAPORAN SENDIRI
    // ==========================================

    public function test_customer_can_view_own_report_photo(): void
    {
        $path = 'daily_reports/report.jpg';

        Storage::disk('local')->put(
            $path,
            'report-image'
        );

        $this->report->update([
            'photo' => $path,
        ]);

        $this->withToken($this->token)
            ->get($this->reportUrl())
            ->assertOk();
    }

    // ==========================================
    // 17. TIDAK BOLEH MELIHAT LAPORAN ORANG LAIN
    // ==========================================

    public function test_cannot_view_other_users_report_photo(): void
    {
        $path = 'daily_reports/private.jpg';

        Storage::disk('local')->put(
            $path,
            'private-image'
        );

        $this->report->update([
            'photo' => $path,
        ]);

        $this->withToken($this->otherToken)
            ->getJson($this->reportUrl())
            ->assertStatus(404);
    }

    // ==========================================
    // 18. UPLOAD BUKTI PEMBAYARAN GAMBAR
    // ==========================================

    public function test_user_can_upload_payment_image(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->image('transfer.jpg'),
            ])
            ->assertOk();

        $path = $this->payment
            ->fresh()
            ->payment_proof;

        $this->assertNotNull($path);

        Storage::disk('local')->assertExists($path);
    }

    // ==========================================
    // 19. UPLOAD BUKTI PEMBAYARAN PDF
    // ==========================================

    public function test_user_can_upload_payment_pdf(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->create(
                        'transfer.pdf',
                        100,
                        'application/pdf'
                    ),
            ])
            ->assertOk();

        Storage::disk('local')->assertExists(
            $this->payment->fresh()->payment_proof
        );
    }

    // ==========================================
    // 20. FORMAT BUKTI PEMBAYARAN TIDAK VALID
    // ==========================================

    public function test_payment_rejects_invalid_file(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->create(
                        'document.txt',
                        100,
                        'text/plain'
                    ),
            ])
            ->assertStatus(422);
    }

    // ==========================================
    // 21. PEMBAYARAN VERIFIED TIDAK DAPAT DIUBAH
    // ==========================================

    public function test_cannot_upload_verified_payment(): void
    {
        $this->payment->update([
            'status' => 'verified',
        ]);

        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->image('transfer.jpg'),
            ])
            ->assertStatus(409);

        $this->assertEmpty(
            Storage::disk('local')
                ->allFiles('payment_proofs')
        );
    }

    // ==========================================
    // 22. PEMBAYARAN TUNAI TIDAK MEMERLUKAN BUKTI
    // ==========================================

    public function test_cash_payment_does_not_require_proof(): void
    {
        $this->payment->update([
            'payment_method' => 'cash',
        ]);

        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->image('cash.jpg'),
            ])
            ->assertStatus(409);
    }

    // ==========================================
    // 23. TIDAK BOLEH UPLOAD BUKTI MILIK ORANG LAIN
    // ==========================================

    public function test_cannot_upload_other_users_payment_proof(): void
    {
        $this->withToken($this->otherToken)
            ->postJson($this->paymentUrl(), [
                'file' => UploadedFile::fake()
                    ->image('transfer.jpg'),
            ])
            ->assertStatus(404);
    }

    // ==========================================
    // 24. ADMIN DAPAT MELIHAT BUKTI PEMBAYARAN
    // ==========================================

    public function test_admin_can_view_payment_proof(): void
    {
        $path = 'payment_proofs/transfer.jpg';

        Storage::disk('local')->put(
            $path,
            'payment-image'
        );

        $this->payment->update([
            'payment_proof' => $path,
        ]);

        $this->withToken($this->adminToken)
            ->get($this->paymentUrl())
            ->assertOk();
    }

    // ==========================================
    // 25. GUEST TIDAK BOLEH MENGAKSES FILE
    // ==========================================

    public function test_guest_cannot_access_upload_endpoints(): void
    {
        $urls = [
            '/api/profile/photo',
            $this->catUrl(),
            $this->reportUrl(),
            $this->paymentUrl(),
        ];

        foreach ($urls as $url) {
            $this->getJson($url)
                ->assertStatus(401);

            $this->postJson($url, [
                'file' => UploadedFile::fake()
                    ->image('test.jpg'),
            ])
                ->assertStatus(401);
        }
    }
}
