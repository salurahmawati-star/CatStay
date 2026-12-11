<?php

namespace Tests\Feature;

use App\Services\RustService;
use App\Services\GoService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MicroserviceIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.microservices.enabled' => true,
            'services.microservices.timeout' => 3,
            'services.rust.url' => 'http://rust:8001',
            'services.go.url' => 'http://go:8002',
        ]);

        Http::preventStrayRequests();
    }

    // ==========================================
    // RUST SERVICE TEST
    // ==========================================

    public function test_rust_estimate_success(): void
    {
        Http::fake([
            'http://rust:8001/api/estimate' =>
                Http::response([
                    'success' => true,
                    'data' => [
                        'duration' => 3,
                        'room_price' => 50000,
                        'room_total' => 150000,
                        'additional_total' => 50000,
                        'total_price' => 200000,
                    ],
                ], 200),
        ]);

        $result = app(RustService::class)->estimate(
            '2026-12-12',
            '2026-12-15',
            50000,
            [35000, 15000]
        );

        $this->assertNotNull($result);
        $this->assertEquals(3, $result['duration']);
        $this->assertEquals(200000, $result['total_price']);

        Http::assertSent(function ($request) {
            return $request->url() ===
                'http://rust:8001/api/estimate'
                && $request['room_price'] === 50000;
        });
    }

    public function test_rust_availability_success(): void
    {
        Http::fake([
            'http://rust:8001/api/availability' =>
                Http::response([
                    'success' => true,
                    'data' => [
                        'available' => true,
                        'capacity' => 10,
                        'maximum_occupied' => 1,
                        'remaining_capacity' => 9,
                    ],
                ], 200),
        ]);

        $result = app(RustService::class)->availability(
            '2026-12-12',
            '2026-12-15',
            10,
            [
                [
                    'check_in' => '2026-12-12',
                    'check_out' => '2026-12-15',
                    'status' => 'confirmed',
                ],
            ]
        );

        $this->assertNotNull($result);
        $this->assertTrue($result['available']);
        $this->assertEquals(
            9,
            $result['remaining_capacity']
        );
    }

    public function test_rust_room_full(): void
    {
        Http::fake([
            'http://rust:8001/api/availability' =>
                Http::response([
                    'success' => true,
                    'data' => [
                        'available' => false,
                        'capacity' => 1,
                        'maximum_occupied' => 1,
                        'remaining_capacity' => 0,
                    ],
                ], 200),
        ]);

        $result = app(RustService::class)->availability(
            '2026-12-12',
            '2026-12-15',
            1,
            [
                [
                    'check_in' => '2026-12-12',
                    'check_out' => '2026-12-15',
                    'status' => 'confirmed',
                ],
            ]
        );

        $this->assertNotNull($result);
        $this->assertFalse($result['available']);
    }

    public function test_rust_error_returns_null(): void
    {
        Http::fake([
            'http://rust:8001/*' =>
                Http::response([
                    'success' => false,
                ], 500),
        ]);

        $result = app(RustService::class)->estimate(
            '2026-12-12',
            '2026-12-15',
            50000
        );

        $this->assertNull($result);
    }

    public function test_rust_connection_failure(): void
    {
        Http::fake([
            'http://rust:8001/*' =>
                Http::failedConnection(),
        ]);

        $result = app(RustService::class)->estimate(
            '2026-12-12',
            '2026-12-15',
            50000
        );

        $this->assertNull($result);
    }

    // ==========================================
    // GO SERVICE TEST
    // ==========================================

    public function test_go_notification_success(): void
    {
        Http::fake([
            'http://go:8002/api/notifications/process' =>
                Http::response([
                    'success' => true,
                    'data' => [
                        'user_id' => 1,
                        'booking_id' => 1,
                        'title' => 'Pesanan Berhasil Dibuat',
                        'message' => 'Pesanan Mochi berhasil dibuat.',
                        'type' => 'booking',
                        'is_read' => false,
                    ],
                ], 200),
        ]);

        $result = app(GoService::class)->processNotification(
            'booking_created',
            1,
            1,
            'CS-TEST001',
            'Mochi'
        );

        $this->assertNotNull($result);

        $this->assertEquals(
            'Pesanan Berhasil Dibuat',
            $result['title']
        );

        $this->assertEquals('booking', $result['type']);
        $this->assertFalse($result['is_read']);

        Http::assertSent(function ($request) {
            return $request['event'] === 'booking_created'
                && $request['cat_name'] === 'Mochi';
        });
    }

    public function test_go_error_returns_null(): void
    {
        Http::fake([
            'http://go:8002/*' =>
                Http::response([
                    'success' => false,
                ], 500),
        ]);

        $result = app(GoService::class)->processNotification(
            'booking_created',
            1,
            1,
            'CS-TEST001',
            'Mochi'
        );

        $this->assertNull($result);
    }

    public function test_go_connection_failure(): void
    {
        Http::fake([
            'http://go:8002/*' =>
                Http::failedConnection(),
        ]);

        $result = app(GoService::class)->processNotification(
            'booking_created',
            1,
            1,
            'CS-TEST001',
            'Mochi'
        );

        $this->assertNull($result);
    }

    public function test_go_invalid_response(): void
    {
        Http::fake([
            'http://go:8002/*' =>
                Http::response([
                    'success' => true,
                    'data' => [
                        'title' => 'Test',
                    ],
                ], 200),
        ]);

        $result = app(GoService::class)->processNotification(
            'booking_created',
            1,
            1,
            'CS-TEST001',
            'Mochi'
        );

        $this->assertNull($result);
    }

    // ==========================================
    // DISABLED MICROSERVICES TEST
    // ==========================================

    public function test_disabled_microservices(): void
    {
        config([
            'services.microservices.enabled' => false,
        ]);

        Http::fake();

        $rust = app(RustService::class)->estimate(
            '2026-12-12',
            '2026-12-15',
            50000
        );

        $go = app(GoService::class)->processNotification(
            'booking_created',
            1,
            1,
            'CS-TEST001',
            'Mochi'
        );

        $this->assertNull($rust);
        $this->assertNull($go);

        Http::assertNothingSent();
    }
}
