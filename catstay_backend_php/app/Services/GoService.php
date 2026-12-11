<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoService
{
    // ==========================================
    // PEMROSESAN NOTIFIKASI
    // ==========================================

    public function processNotification(
        string $event,
        int $userId,
        int $bookingId,
        string $bookingCode,
        string $catName
    ): ?array {

        if (!config('services.microservices.enabled')) {
            return null;
        }

        try {

            $url = rtrim(
                config('services.go.url'),
                '/'
            );

            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(2)
                ->timeout(
                    config('services.microservices.timeout', 3)
                )
                ->post(
                    $url . '/api/notifications/process',
                    [
                        'event' => $event,
                        'user_id' => $userId,
                        'booking_id' => $bookingId,
                        'booking_code' => $bookingCode,
                        'cat_name' => $catName,
                    ]
                );

            if (
                !$response->successful() ||
                $response->json('success') !== true
            ) {

                Log::warning('Go service request failed', [
                    'event' => $event,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json('data');

            if (
                !is_array($data) ||
                !is_string($data['title'] ?? null) ||
                !is_string($data['message'] ?? null) ||
                !in_array(
                    $data['type'] ?? null,
                    ['booking', 'payment', 'daily_report', 'general'],
                    true
                ) ||
                trim($data['title']) === '' ||
                mb_strlen($data['title']) > 255 ||
                trim($data['message']) === '' ||
                mb_strlen($data['message']) > 2000
            ) {

                Log::warning('Invalid Go service response', [
                    'event' => $event,
                ]);

                return null;
            }

            return [
                'user_id' => $userId,
                'booking_id' => $bookingId,
                'title' => $data['title'],
                'message' => $data['message'],
                'type' => $data['type'],
                'is_read' => false,
            ];

        } catch (Throwable $exception) {

            Log::warning('Go service unavailable', [
                'event' => $event,
                'exception' => get_class($exception),
            ]);

            return null;
        }
    }
}
