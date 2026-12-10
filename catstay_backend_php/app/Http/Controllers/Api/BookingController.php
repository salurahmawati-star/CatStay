<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\AdditionalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BookingController extends Controller
{
    // ==========================================
    // MENAMPILKAN DAFTAR PEMESANAN
    // ==========================================

    public function index(Request $request)
    {
        $bookings = $request->user()
            ->bookings()
            ->with([
                'cat',
                'room',
                'additionalServices',
                'payment',
            ])
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data pemesanan berhasil diambil.',
            'data' => $bookings,
        ]);
    }

    // ==========================================
    // VALIDASI INPUT PEMESANAN
    // ==========================================

    private function validateBooking(Request $request): array
    {
        return $request->validate([
            'cat_id' => 'required|integer|min:1',
            'room_id' => 'required|integer|min:1',
            'check_in' => 'required|date_format:Y-m-d|after_or_equal:today',
            'check_out' => 'required|date_format:Y-m-d|after:check_in',
            'additional_services' => 'nullable|array',
            'additional_services.*' => 'required|integer|min:1|distinct',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    // ==========================================
    // MENGHITUNG BIAYA DAN KETERSEDIAAN
    // ==========================================

    private function calculateBooking(
        Request $request,
        array $validated
    ): array {
        $cat = $request->user()
            ->cats()
            ->lockForUpdate()
            ->find($validated['cat_id']);

        if (!$cat) {
            throw ValidationException::withMessages([
                'cat_id' => ['Data kucing tidak ditemukan.'],
            ]);
        }

        $room = Room::where('is_active', true)
            ->lockForUpdate()
            ->find($validated['room_id']);

        if (!$room) {
            throw ValidationException::withMessages([
                'room_id' => ['Kamar tidak tersedia.'],
            ]);
        }

        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);

        $duration = (int) $checkIn->diffInDays($checkOut);

        if ($duration > 365) {
            throw ValidationException::withMessages([
                'check_out' => [
                    'Durasi penitipan maksimal 365 hari.'
                ],
            ]);
        }

        $activeStatuses = [
            'pending',
            'confirmed',
            'checked_in',
        ];

        // Mencegah pemesanan ganda untuk kucing yang sama

        $catHasBooking = Booking::where('cat_id', $cat->id)
            ->whereIn('status', $activeStatuses)
            ->where('check_in', '<', $validated['check_out'])
            ->where('check_out', '>', $validated['check_in'])
            ->exists();

        if ($catHasBooking) {
            throw ValidationException::withMessages([
                'cat_id' => [
                    'Kucing sudah memiliki pemesanan pada tanggal tersebut.'
                ],
            ]);
        }

        // Mengambil pemesanan kamar yang tanggalnya bertabrakan

        $existingBookings = Booking::where('room_id', $room->id)
            ->whereIn('status', $activeStatuses)
            ->where('check_in', '<', $validated['check_out'])
            ->where('check_out', '>', $validated['check_in'])
            ->get(['check_in', 'check_out']);

        // Memeriksa kapasitas kamar setiap hari

        $date = $checkIn->copy();

        while ($date->lt($checkOut)) {

            $occupied = $existingBookings->filter(
                function ($booking) use ($date) {
                    return $booking->check_in->lte($date)
                        && $booking->check_out->gt($date);
                }
            )->count();

            if ($occupied >= $room->capacity) {
                throw ValidationException::withMessages([
                    'room_id' => [
                        'Kamar penuh pada tanggal '
                        . $date->format('d/m/Y')
                    ],
                ]);
            }

            $date->addDay();
        }

        // Menghitung biaya kamar

        $roomPrice = (int) $room->price_per_day;
        $roomTotal = $roomPrice * $duration;

        // Mengambil layanan tambahan dari database

        $serviceIds = $validated['additional_services'] ?? [];

        $services = AdditionalService::whereIn('id', $serviceIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($services->count() !== count($serviceIds)) {
            throw ValidationException::withMessages([
                'additional_services' => [
                    'Terdapat layanan tambahan yang tidak tersedia.'
                ],
            ]);
        }

        $additionalTotal = (int) $services->sum('price');

        $totalPrice = $roomTotal + $additionalTotal;

        return [
            'cat' => $cat,
            'room' => $room,
            'services' => $services,
            'duration' => $duration,
            'room_price' => $roomPrice,
            'room_total' => $roomTotal,
            'additional_total' => $additionalTotal,
            'total_price' => $totalPrice,
        ];
    }

    // ==========================================
    // ESTIMASI BIAYA PEMESANAN
    // ==========================================

    public function estimate(Request $request)
    {
        $validated = $this->validateBooking($request);

        $calculation = DB::transaction(function () use (
            $request,
            $validated
        ) {
            return $this->calculateBooking(
                $request,
                $validated
            );
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Estimasi biaya berhasil dihitung.',
            'data' => [
                'cat' => $calculation['cat'],
                'room' => $calculation['room'],
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'duration' => $calculation['duration'],
                'room_price' => $calculation['room_price'],
                'room_total' => $calculation['room_total'],
                'additional_services' => $calculation['services'],
                'additional_total' => $calculation['additional_total'],
                'total_price' => $calculation['total_price'],
            ],
        ]);
    }

    // ==========================================
    // MEMBUAT PEMESANAN BARU
    // ==========================================

    public function store(Request $request)
    {
        $validated = $this->validateBooking($request);

        $booking = DB::transaction(function () use (
            $request,
            $validated
        ) {
            $calculation = $this->calculateBooking(
                $request,
                $validated
            );

            // Membuat kode pemesanan unik

            $bookingCode = 'CS-' . Str::ulid();

            $booking = $request->user()
                ->bookings()
                ->create([
                    'booking_code' => $bookingCode,
                    'cat_id' => $calculation['cat']->id,
                    'room_id' => $calculation['room']->id,
                    'check_in' => $validated['check_in'],
                    'check_out' => $validated['check_out'],
                    'duration' => $calculation['duration'],
                    'room_price' => $calculation['room_price'],
                    'room_total' => $calculation['room_total'],
                    'additional_total' => $calculation['additional_total'],
                    'total_price' => $calculation['total_price'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                ]);

            // Menyimpan layanan tambahan

            foreach ($calculation['services'] as $service) {

                $booking->bookingServices()->create([
                    'additional_service_id' => $service->id,
                    'price' => $service->price,
                    'quantity' => 1,
                    'subtotal' => $service->price,
                ]);
            }

            // Membuat notifikasi pemesanan

            $request->user()
                ->catstayNotifications()
                ->create([
                    'booking_id' => $booking->id,
                    'title' => 'Pesanan Berhasil Dibuat',
                    'message' => 'Pemesanan '
                        . $booking->booking_code
                        . ' berhasil dibuat.',
                    'type' => 'booking',
                    'is_read' => false,
                ]);

            return $booking->load([
                'cat',
                'room',
                'additionalServices',
                'payment',
            ]);

        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil dibuat.',
            'data' => $booking,
        ], 201);
    }

    // ==========================================
    // MENAMPILKAN DETAIL PEMESANAN
    // ==========================================

    public function show(Request $request, $id)
    {
        $booking = $request->user()
            ->bookings()
            ->with([
                'cat',
                'room',
                'additionalServices',
                'payment',
                'dailyReports',
            ])
            ->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Pemesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pemesanan berhasil diambil.',
            'data' => $booking,
        ]);
    }

    // ==========================================
    // MEMBATALKAN PEMESANAN
    // ==========================================

    public function cancel(Request $request, $id)
    {
        return DB::transaction(function () use (
            $request,
            $id
        ) {
            $booking = $request->user()
                ->bookings()
                ->lockForUpdate()
                ->find($id);

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pemesanan tidak ditemukan.',
                ], 404);
            }

            if ($booking->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pemesanan tidak dapat dibatalkan.',
                ], 409);
            }

            // Mencegah pembatalan jika pembayaran sedang diproses

            if ($booking->payment()
                ->whereIn('status', ['pending', 'verified'])
                ->exists()) {

                return response()->json([
                    'success' => false,
                    'message' => 'Pemesanan memiliki pembayaran yang sedang diproses atau telah diverifikasi.',
                ], 409);
            }

            $booking->update([
                'status' => 'cancelled',
            ]);

            $request->user()
                ->catstayNotifications()
                ->create([
                    'booking_id' => $booking->id,
                    'title' => 'Pesanan Dibatalkan',
                    'message' => 'Pemesanan '
                        . $booking->booking_code
                        . ' telah dibatalkan.',
                    'type' => 'booking',
                    'is_read' => false,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Pemesanan berhasil dibatalkan.',
                'data' => $booking->refresh(),
            ]);

        }, 3);
    }
}
