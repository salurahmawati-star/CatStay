<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;

    private string $token;
    private string $otherToken;

    // ==========================================
    // PERSIAPAN DATA PENGUJIAN
    // ==========================================

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->token = $this->user
            ->createToken('notification-test')
            ->plainTextToken;

        $this->otherToken = $this->otherUser
            ->createToken('other-test')
            ->plainTextToken;
    }

    // ==========================================
    // HELPER MEMBUAT NOTIFIKASI
    // ==========================================

    private function createNotification(
        array $overrides = [],
        ?User $owner = null
    ) {
        $owner = $owner ?? $this->user;

        return $owner->catstayNotifications()
            ->create(array_merge([
                'booking_id' => null,
                'title' => 'Pesanan Berhasil Dibuat',
                'message' => 'Pesanan CatStay berhasil dibuat.',
                'type' => 'booking',
                'is_read' => false,
                'read_at' => null,
            ], $overrides));
    }

    // ==========================================
    // 1. MENAMPILKAN DAFTAR NOTIFIKASI
    // ==========================================

    public function test_user_can_view_notifications(): void
    {
        $this->createNotification();

        $this->createNotification([
            'title' => 'Pembayaran Berhasil',
            'type' => 'payment',
        ]);

        $this->withToken($this->token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    // ==========================================
    // 2. DAFTAR NOTIFIKASI KOSONG
    // ==========================================

    public function test_empty_notification_list(): void
    {
        $this->withToken($this->token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // ==========================================
    // 3. NOTIFIKASI TERBARU DI URUTAN ATAS
    // ==========================================

    public function test_notifications_are_ordered_latest_first(): void
    {
        $this->createNotification([
            'title' => 'Notifikasi Lama',
        ]);

        $latest = $this->createNotification([
            'title' => 'Notifikasi Terbaru',
        ]);

        $this->withToken($this->token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath(
                'data.0.id',
                $latest->id
            );
    }

    // ==========================================
    // 4. HANYA MENAMPILKAN NOTIFIKASI SENDIRI
    // ==========================================

    public function test_user_only_sees_own_notifications(): void
    {
        $own = $this->createNotification();

        $this->createNotification([
            'title' => 'Notifikasi Pengguna Lain',
        ], $this->otherUser);

        $this->withToken($this->token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    // ==========================================
    // 5. MENAMPILKAN DETAIL NOTIFIKASI
    // ==========================================

    public function test_user_can_view_notification_detail(): void
    {
        $notification = $this->createNotification();

        $this->withToken($this->token)
            ->getJson(
                '/api/notifications/' . $notification->id
            )
            ->assertOk()
            ->assertJsonPath(
                'data.id',
                $notification->id
            )
            ->assertJsonPath(
                'data.title',
                'Pesanan Berhasil Dibuat'
            );
    }

    // ==========================================
    // 6. NOTIFIKASI TIDAK DITEMUKAN
    // ==========================================

    public function test_notification_not_found(): void
    {
        $this->withToken($this->token)
            ->getJson('/api/notifications/999999')
            ->assertStatus(404);
    }

    // ==========================================
    // 7. MENGHITUNG NOTIFIKASI BELUM DIBACA
    // ==========================================

    public function test_user_can_get_unread_count(): void
    {
        $this->createNotification();
        $this->createNotification();

        $this->createNotification([
            'is_read' => true,
            'read_at' => now(),
        ]);

        $this->createNotification(
            [],
            $this->otherUser
        );

        $this->withToken($this->token)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath(
                'data.unread_count',
                2
            );
    }

    // ==========================================
    // 8. JUMLAH NOTIFIKASI BELUM DIBACA NOL
    // ==========================================

    public function test_unread_count_can_be_zero(): void
    {
        $this->createNotification([
            'is_read' => true,
            'read_at' => now(),
        ]);

        $this->withToken($this->token)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath(
                'data.unread_count',
                0
            );
    }

    // ==========================================
    // 9. MENANDAI SATU NOTIFIKASI DIBACA
    // ==========================================

    public function test_user_can_mark_notification_as_read(): void
    {
        $notification = $this->createNotification();

        $this->withToken($this->token)
            ->putJson(
                '/api/notifications/'
                . $notification->id
                . '/read'
            )
            ->assertOk()
            ->assertJsonPath(
                'data.is_read',
                true
            );

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        $this->assertNotNull(
            $notification->fresh()->read_at
        );
    }

    // ==========================================
    // 10. WAKTU BACA TIDAK BERUBAH
    // ==========================================

    public function test_read_notification_keeps_original_read_time(): void
    {
        $notification = $this->createNotification([
            'is_read' => true,
            'read_at' => now()->subDay(),
        ]);

        $originalReadAt = $notification
            ->fresh()
            ->read_at
            ->toDateTimeString();

        $this->withToken($this->token)
            ->putJson(
                '/api/notifications/'
                . $notification->id
                . '/read'
            )
            ->assertOk();

        $this->assertEquals(
            $originalReadAt,
            $notification->fresh()
                ->read_at
                ->toDateTimeString()
        );
    }

    // ==========================================
    // 11. MENANDAI SEMUA NOTIFIKASI DIBACA
    // ==========================================

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $this->createNotification();
        $this->createNotification();
        $this->createNotification();

        $this->withToken($this->token)
            ->putJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath(
                'data.updated_count',
                3
            );

        $this->assertEquals(
            0,
            $this->user->catstayNotifications()
                ->where('is_read', false)
                ->count()
        );

        $this->assertEquals(
            3,
            $this->user->catstayNotifications()
                ->whereNotNull('read_at')
                ->count()
        );
    }

    // ==========================================
    // 12. READ ALL TIDAK MENGUBAH MILIK USER LAIN
    // ==========================================

    public function test_mark_all_only_updates_own_notifications(): void
    {
        $this->createNotification();

        $other = $this->createNotification(
            [],
            $this->otherUser
        );

        $this->withToken($this->token)
            ->putJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath(
                'data.updated_count',
                1
            );

        $this->assertDatabaseHas('notifications', [
            'id' => $other->id,
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    // ==========================================
    // 13. KEAMANAN DETAIL NOTIFIKASI
    // ==========================================

    public function test_cannot_view_other_users_notification(): void
    {
        $notification = $this->createNotification();

        $this->withToken($this->otherToken)
            ->getJson(
                '/api/notifications/'
                . $notification->id
            )
            ->assertStatus(404);
    }

    // ==========================================
    // 14. KEAMANAN STATUS BACA NOTIFIKASI
    // ==========================================

    public function test_cannot_read_other_users_notification(): void
    {
        $notification = $this->createNotification();

        $this->withToken($this->otherToken)
            ->putJson(
                '/api/notifications/'
                . $notification->id
                . '/read'
            )
            ->assertStatus(404);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => false,
        ]);
    }

    // ==========================================
    // 15. MENOLAK AKSES TANPA TOKEN
    // ==========================================

    public function test_guest_cannot_access_notifications(): void
    {
        $notification = $this->createNotification();

        $this->getJson('/api/notifications')
            ->assertStatus(401);

        $this->getJson('/api/notifications/unread-count')
            ->assertStatus(401);

        $this->getJson(
            '/api/notifications/' . $notification->id
        )->assertStatus(401);

        $this->putJson(
            '/api/notifications/'
            . $notification->id
            . '/read'
        )->assertStatus(401);

        $this->putJson('/api/notifications/read-all')
            ->assertStatus(401);
    }
}
