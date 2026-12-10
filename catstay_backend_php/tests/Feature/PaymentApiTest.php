<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaymentApiTest extends TestCase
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
            ->createToken('payment-test')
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

    private function attachProof(): string
    {
        $payment = $this->booking->payment()->firstOrFail();
        $path = UploadedFile::fake()->image('transfer.jpg')
            ->store('payment_proofs', 'local');
        $this->assertNotFalse($path);
        $payment->update(['payment_proof' => $path]);
        return $path;
    }

    private function paymentUrl(): string
    {
        return '/api/bookings/'
            . $this->booking->id
            . '/payment';
    }

    private function createPayment(
        string $status = 'pending'
    ) {
        return $this->booking->payment()->create([
            'payment_method' => 'bank_transfer',
            'amount' => 150000,
            'status' => $status,
        ]);
    }

    // ==========================================
    // 1. PEMBAYARAN TRANSFER BANK
    // ==========================================

    public function test_user_can_create_bank_transfer(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'bank_transfer',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.amount', 150000)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $this->booking->id,
            'payment_method' => 'bank_transfer',
            'amount' => 150000,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'booking_id' => $this->booking->id,
            'type' => 'payment',
        ]);
    }

    // ==========================================
    // 2. PEMBAYARAN E-WALLET
    // ==========================================

    public function test_user_can_create_ewallet_payment(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'e_wallet',
            ])
            ->assertStatus(201)
            ->assertJsonPath(
                'data.payment_method',
                'e_wallet'
            );
    }

    // ==========================================
    // 3. PEMBAYARAN TUNAI
    // ==========================================

    public function test_user_can_create_cash_payment(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'cash',
            ])
            ->assertStatus(201)
            ->assertJsonPath(
                'data.payment_method',
                'cash'
            );
    }

    // ==========================================
    // 4. DETAIL PEMBAYARAN
    // ==========================================

    public function test_user_can_view_payment(): void
    {
        $payment = $this->createPayment();

        $this->withToken($this->token)
            ->getJson($this->paymentUrl())
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.amount', 150000);
    }

    // ==========================================
    // 5. PEMBAYARAN BELUM DIBUAT
    // ==========================================

    public function test_payment_not_found(): void
    {
        $this->withToken($this->token)
            ->getJson($this->paymentUrl())
            ->assertStatus(404);
    }

    // ==========================================
    // 6. VALIDASI METODE PEMBAYARAN
    // ==========================================

    public function test_invalid_payment_method(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'invalid_method',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'payment_method',
            ]);
    }

    // ==========================================
    // 7. MENCEGAH MANIPULASI NOMINAL
    // ==========================================

    public function test_cannot_manipulate_payment_amount(): void
    {
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'bank_transfer',
                'amount' => 1,
                'status' => 'verified',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.amount', 150000)
            ->assertJsonPath('data.status', 'pending');
    }

    // ==========================================
    // 8. MENCEGAH PEMBAYARAN GANDA
    // ==========================================

    public function test_cannot_create_duplicate_payment(): void
    {
        $this->createPayment();

        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'cash',
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('payments', 1);
    }

    // ==========================================
    // 9. MENOLAK PEMBAYARAN BOOKING CANCELLED
    // ==========================================

    public function test_cannot_pay_cancelled_booking(): void
    {
        $this->booking->update([
            'status' => 'cancelled',
        ]);

        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'bank_transfer',
            ])
            ->assertStatus(409);
    }

    // ==========================================
    // 10. KEAMANAN DETAIL PEMBAYARAN
    // ==========================================

    public function test_cannot_view_other_users_payment(): void
    {
        $this->createPayment();

        $this->withToken($this->otherToken)
            ->getJson($this->paymentUrl())
            ->assertStatus(404);
    }

    // ==========================================
    // 11. KEAMANAN PEMBUATAN PEMBAYARAN
    // ==========================================

    public function test_cannot_pay_other_users_booking(): void
    {
        $this->withToken($this->otherToken)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'bank_transfer',
            ])
            ->assertStatus(404);
    }

    // ==========================================
    // 12. ADMIN MEMVERIFIKASI PEMBAYARAN
    // ==========================================

    public function test_admin_can_verify_payment(): void
    {
        $payment = $this->createPayment();

        $this->attachProof();

        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'verified',
            ])
            ->assertOk()
            ->assertJsonPath(
                'data.payment.status',
                'verified'
            )
            ->assertJsonPath(
                'data.booking_status',
                'confirmed'
            );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'verified',
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $this->booking->id,
            'status' => 'confirmed',
        ]);

        $this->assertNotNull(
            $payment->fresh()->verified_at
        );

        $this->assertNotNull(
            $payment->fresh()->paid_at
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'booking_id' => $this->booking->id,
            'title' => 'Pembayaran Berhasil',
        ]);
    }

    // ==========================================
    // 13. STAFF MEMVERIFIKASI PEMBAYARAN
    // ==========================================

    public function test_staff_can_verify_payment(): void
    {
        $this->createPayment();

        $this->attachProof();

        $this->withToken($this->staffToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'verified',
            ])
            ->assertOk()
            ->assertJsonPath(
                'data.booking_status',
                'confirmed'
            );
    }

    // ==========================================
    // 14. CUSTOMER TIDAK BOLEH VERIFIKASI
    // ==========================================

    public function test_customer_cannot_verify_payment(): void
    {
        $payment = $this->createPayment();

        $this->withToken($this->token)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'verified',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);
    }

    // ==========================================
    // 15. ADMIN MENOLAK PEMBAYARAN
    // ==========================================

    public function test_admin_can_reject_payment(): void
    {
        $payment = $this->createPayment();

        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'rejected',
                'notes' => 'Pembayaran belum sesuai.',
            ])
            ->assertOk()
            ->assertJsonPath(
                'data.payment.status',
                'rejected'
            )
            ->assertJsonPath(
                'data.booking_status',
                'pending'
            );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'rejected',
            'notes' => 'Pembayaran belum sesuai.',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'booking_id' => $this->booking->id,
            'title' => 'Pembayaran Ditolak',
        ]);
    }

    // ==========================================
    // 16. ALASAN PENOLAKAN WAJIB DIISI
    // ==========================================

    public function test_rejection_requires_notes(): void
    {
        $this->createPayment();

        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'rejected',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['notes']);
    }

    // ==========================================
    // 17. MENGAJUKAN ULANG PEMBAYARAN
    // ==========================================

    public function test_user_can_retry_rejected_payment(): void
    {
        $payment = $this->createPayment('rejected');

        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), [
                'payment_method' => 'e_wallet',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath(
                'data.payment_method',
                'e_wallet'
            );

        $this->assertDatabaseCount('payments', 1);
    }

    // ==========================================
    // 18. MENCEGAH VERIFIKASI GANDA
    // ==========================================

    public function test_cannot_verify_payment_twice(): void
    {
        $this->createPayment('verified');

        $this->booking->update([
            'status' => 'confirmed',
        ]);

        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'verified',
            ])
            ->assertStatus(409);
    }

    // ==========================================
    // 19. VERIFIKASI TANPA DATA PEMBAYARAN
    // ==========================================

    public function test_cannot_verify_missing_payment(): void
    {
        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', [
                'status' => 'verified',
            ])
            ->assertStatus(404);
    }

    // ==========================================
    // 20. MENOLAK AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_payment(): void
    {
        $this->getJson($this->paymentUrl())
            ->assertStatus(401);

        $this->postJson($this->paymentUrl(), [
            'payment_method' => 'bank_transfer',
        ])->assertStatus(401);

        $this->putJson($this->paymentUrl() . '/verify', [
            'status' => 'verified',
        ])->assertStatus(401);
    }
    // 21. Transfer tanpa bukti
    public function test_transfer_without_proof_is_rejected(): void
    {
        $payment = $this->createPayment();
        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', ['status' => 'verified'])
            ->assertStatus(409);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $this->booking->fresh()->status);
    }

    // 22. Path tersedia tetapi file hilang
    public function test_missing_proof_file_prevents_verification(): void
    {
        $payment = $this->createPayment();
        $payment->update(['payment_proof' => 'payment_proofs/missing.jpg']);
        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', ['status' => 'verified'])
            ->assertStatus(409);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    // 23. Tunai tanpa bukti
    public function test_cash_can_be_verified_without_proof(): void
    {
        $payment = $this->createPayment();
        $payment->update(['payment_method' => 'cash']);
        $this->withToken($this->staffToken)
            ->putJson($this->paymentUrl() . '/verify', ['status' => 'verified'])
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'confirmed');
        $this->assertSame('verified', $payment->fresh()->status);
    }

    // 24. E-wallet dengan bukti
    public function test_ewallet_can_be_verified_with_proof(): void
    {
        $payment = $this->createPayment();
        $payment->update(['payment_method' => 'e_wallet']);
        $this->attachProof();
        $this->withToken($this->adminToken)
            ->putJson($this->paymentUrl() . '/verify', ['status' => 'verified'])
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'confirmed');
        $this->assertSame('verified', $payment->fresh()->status);
    }

    // 25. Bukti lama dihapus saat pengajuan ulang
    public function test_retry_removes_old_payment_proof(): void
    {
        $payment = $this->createPayment('rejected');
        $path = $this->attachProof();
        $this->withToken($this->token)
            ->postJson($this->paymentUrl(), ['payment_method' => 'e_wallet'])
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.payment_proof', null);
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($payment->fresh()->payment_proof);
        $this->assertSame('pending', $payment->fresh()->status);
    }
}
