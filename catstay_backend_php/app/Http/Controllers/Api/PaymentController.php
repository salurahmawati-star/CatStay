<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\GoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{

    public function __construct(private GoService $goService)
    {
    }

    private function createNotification(
        Booking $booking,
        string $event,
        string $title,
        string $message,
        string $type
    ): void {
        $notification = $this->goService->processNotification(
            $event,
            (int) $booking->user_id,
            (int) $booking->id,
            $booking->booking_code,
            $booking->cat->name
        );

        if ($notification === null || ($notification['type'] ?? null) !== $type) {
            $notification = [
                'title' => $title,
                'message' => $message,
            ];
        }

        $booking->user->catstayNotifications()->create([
            'booking_id' => $booking->id,
            'title' => $notification['title'],
            'message' => $notification['message'],
            'type' => $type,
            'is_read' => false,
        ]);
    }

    // ==========================================
    // DETAIL PEMBAYARAN
    // ==========================================

    public function show(Request $request, $bookingId)
    {
        $booking = $request->user()
            ->bookings()
            ->findOrFail($bookingId);

        $payment = $booking->payment()->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Detail pembayaran berhasil diambil.',
            'data' => $payment,
        ]);
    }

    // ==========================================
    // MEMBUAT PEMBAYARAN
    // ==========================================

    public function store(Request $request, $bookingId)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:bank_transfer,e_wallet,cash',
        ]);

        $oldPath = null;

        $response = DB::transaction(function () use (
            $request,
            $bookingId,
            $validated,
            &$oldPath
        ) {
            $oldPath = null;

            $booking = $request->user()
                ->bookings()
                ->lockForUpdate()
                ->findOrFail($bookingId);

            if ($booking->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pemesanan tidak dapat dibayar.',
                ], 409);
            }

            $payment = $booking->payment()
                ->lockForUpdate()
                ->first();

            if ($payment && $payment->status !== 'rejected') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran sudah tersedia.',
                ], 409);
            }

            $paymentData = [
                'payment_method' => $validated['payment_method'],
                'amount' => $booking->total_price,
                'status' => 'pending',
                'payment_proof' => null,
                'paid_at' => null,
                'verified_at' => null,
                'notes' => null,
            ];

            if ($payment) {
                $oldPath = $payment->payment_proof;

                $payment->update($paymentData);

                $statusCode = 200;
            } else {
                $payment = $booking->payment()
                    ->create($paymentData);

                $statusCode = 201;
            }

            $this->createNotification(
                $booking,
                'payment_created',
                'Pembayaran Dibuat',
                'Pembayaran untuk pesanan ' . $booking->booking_code
                    . ' sedang menunggu proses pembayaran.',
                'payment'
            );

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dibuat.',
                'data' => $payment->refresh(),
            ], $statusCode);

        }, 3);

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $response;
    }

    // ==========================================
    // VERIFIKASI PEMBAYARAN
    // ==========================================

    public function verify(Request $request, $bookingId)
    {
        if (!in_array(
            $request->user()->role,
            ['admin', 'staff'],
            true
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:verified,rejected',
            'notes' => 'nullable|string|max:1000|required_if:status,rejected',
        ]);

        return DB::transaction(function () use (
            $bookingId,
            $validated
        ) {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($bookingId);

            $payment = $booking->payment()
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $booking->status !== 'pending' ||
                $payment->status !== 'pending'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran tidak dapat diverifikasi.',
                ], 409);
            }

            if ($validated['status'] === 'verified') {

                // Transfer dan e-wallet wajib memiliki bukti.

                if ($payment->payment_method !== 'cash') {
                    if (
                        !$payment->payment_proof ||
                        !Storage::disk('local')->exists(
                            $payment->payment_proof
                        )
                    ) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Bukti pembayaran belum tersedia.',
                        ], 409);
                    }
                }

                $payment->update([
                    'status' => 'verified',
                    'paid_at' => $payment->paid_at ?? now(),
                    'verified_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                $booking->update([
                    'status' => 'confirmed',
                ]);

                $title = 'Pembayaran Berhasil';

                $message = 'Pembayaran untuk pesanan '
                    . $booking->booking_code
                    . ' telah diverifikasi.';

            } else {

                $payment->update([
                    'status' => 'rejected',
                    'paid_at' => null,
                    'verified_at' => null,
                    'notes' => $validated['notes'],
                ]);

                $title = 'Pembayaran Ditolak';

                $message = 'Pembayaran untuk pesanan '
                    . $booking->booking_code
                    . ' ditolak. Silakan periksa kembali pembayaran.';
            }

            $this->createNotification(
                $booking,
                $validated['status'] === 'verified'
                    ? 'payment_verified' : 'payment_rejected',
                $title,
                $message,
                'payment'
            );

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'payment' => $payment->refresh(),
                    'booking_status' => $booking->refresh()->status,
                ],
            ]);

        }, 3);
    }
}
