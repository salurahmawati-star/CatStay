<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class StaffController extends Controller
{

    private function createNotification(
        Booking $booking,
        string $event,
        string $title,
        string $message,
        string $type
    ): void {
        $booking->user->catstayNotifications()->create([
            'booking_id' => $booking->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
        ]);
    }

    // ==========================================
    // DAFTAR PEMESANAN PELANGGAN
    // ==========================================

    public function bookings(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,confirmed,checked_in,completed,cancelled',
        ]);

        $query = Booking::with([
            'user',
            'cat',
            'room',
            'payment',
            'additionalServices',
        ])->latest('id');

        if (!empty($validated['status'])) {
            $query->where(
                'status',
                $validated['status']
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar pemesanan berhasil diambil.',
            'data' => $query->paginate(20),
        ]);
    }

    // ==========================================
    // DETAIL PEMESANAN PELANGGAN
    // ==========================================

    public function showBooking($id)
    {
        $booking = Booking::with([
            'user',
            'cat',
            'room',
            'payment',
            'additionalServices',
            'dailyReports',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail pemesanan berhasil diambil.',
            'data' => $booking,
        ]);
    }

    // ==========================================
    // CHECK-IN KUCING
    // ==========================================

    public function checkIn($id)
    {
        return DB::transaction(function () use ($id) {

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($booking->status !== 'confirmed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya pemesanan terkonfirmasi yang dapat melakukan check-in.',
                ], 409);
            }

            $payment = $booking->payment()
                ->lockForUpdate()
                ->first();

            if (!$payment || $payment->status !== 'verified') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran belum diverifikasi.',
                ], 409);
            }

            $today = Carbon::today('Asia/Jakarta')->toDateString();

            if (
                $today < $booking->check_in->toDateString() ||
                $today >= $booking->check_out->toDateString()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tanggal check-in berada di luar jadwal penitipan.',
                ], 409);
            }

            $booking->update([
                'status' => 'checked_in',
            ]);

            $this->createNotification(
                $booking,
                'checked_in',
                'Check-in Berhasil',
                $booking->cat->name . ' telah masuk ke penitipan CatStay.',
                'booking'
            );

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil dilakukan.',
                'data' => $booking->refresh(),
            ]);
        }, 3);
    }

    // ==========================================
    // CHECK-OUT KUCING
    // ==========================================

    public function checkOut($id)
    {
        return DB::transaction(function () use ($id) {

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($booking->status !== 'checked_in') {
                return response()->json([
                    'success' => false,
                    'message' => 'Kucing belum melakukan check-in.',
                ], 409);
            }

            $booking->update([
                'status' => 'completed',
            ]);

            $this->createNotification(
                $booking,
                'checked_out',
                'Penitipan Selesai',
                'Penitipan ' . $booking->cat->name
                    . ' telah selesai. Terima kasih telah menggunakan CatStay.',
                'booking'
            );

            return response()->json([
                'success' => true,
                'message' => 'Check-out berhasil dilakukan.',
                'data' => $booking->refresh(),
            ]);
        }, 3);
    }
}
