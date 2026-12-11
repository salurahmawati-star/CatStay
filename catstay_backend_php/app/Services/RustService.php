<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RustService
{
    // ==========================================
    // REQUEST KE BACKEND RUST
    // ==========================================

    private function request(
        string $endpoint,
        array $payload
    ): ?array {

        if (!config('services.microservices.enabled')) {
            return null;
        }

        try {
            $url = rtrim(
                config('services.rust.url'),
                '/'
            );

            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(2)
                ->timeout(
                    config('services.microservices.timeout', 3)
                )
                ->post(
                    $url . $endpoint,
                    $payload
                );

            if (
                !$response->successful() ||
                $response->json('success') !== true ||
                !is_array($response->json('data'))
            ) {
                Log::warning('Rust service request failed', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                ]);

                return null;
            }

            return $response->json('data');

        } catch (Throwable $exception) {

            Log::warning('Rust service unavailable', [
                'endpoint' => $endpoint,
                'exception' => get_class($exception),
            ]);

            return null;
        }
    }

    // ==========================================
    // ESTIMASI BIAYA PENITIPAN
    // ==========================================

    public function estimate(
        string $checkIn,
        string $checkOut,
        int $roomPrice,
        array $additionalServices = []
    ): ?array {

        return $this->request('/api/estimate', [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'room_price' => $roomPrice,
            'additional_services' => array_values(
                $additionalServices
            ),
        ]);
    }

    // ==========================================
    // PEMERIKSAAN KETERSEDIAAN KAMAR
    // ==========================================

    public function availability(
        string $checkIn,
        string $checkOut,
        int $capacity,
        array $bookings = []
    ): ?array {

        return $this->request('/api/availability', [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'capacity' => $capacity,
            'bookings' => array_values($bookings),
        ]);
    }
}
