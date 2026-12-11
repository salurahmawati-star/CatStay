<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\AdditionalService;
use App\Services\RustService;
use App\Services\GoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BookingController extends Controller
{
    // ==========================================
    // MICROSERVICE
    // ==========================================

    public function __construct(
        private RustService $rustService,
        private GoService $goService
    ) {
    }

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
                'cat_id' => [
                    'Data kucing tidak ditemukan.'
                ],
            ]);
        }

        $room = Room::where('is_active', true)
            ->lockForUpdate()
            ->find($validated['room_id']);

        if (!$room) {
            throw ValidationException::withMessages([
                'room_id' => [
                    'Kamar tidak tersedia.'
                ],
            ]);
        }

        $checkIn = Carbon::parse(
            $validated['check_in']
        );

        $checkOut = Carbon::parse(
            $validated['check_out']
        );

        $duration = (int) $checkIn->diffInDays(
            $checkOut
        );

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

        // Mencegah pemesanan ganda

        $catHasBooking = Booking::where(
                'cat_id',
                $cat->id
            )
            ->whereIn('status', $activeStatuses)
            ->where(
                'check_in',
                '<',
                $validated['check_out']
            )
            ->where(
                'check_out',
                '>',
                $validated['check_in']
            )
            ->lockForUpdate()
            ->first(['id']);

        if ($catHasBooking) {
            throw ValidationException::withMessages([
                'cat_id' => [
                    'Kucing sudah memiliki pemesanan pada tanggal tersebut.'
                ],
            ]);
        }

        // Mengambil pemesanan kamar

        $existingBookings = Booking::where(
                'room_id',
                $room->id
            )
            ->whereIn('status', $activeStatuses)
            ->where(
                'check_in',
                '<',
                $validated['check_out']
            )
            ->where(
                'check_out',
                '>',
                $validated['check_in']
            )
            ->lockForUpdate()
            ->get([
                'check_in',
                'check_out',
                'status',
            ]);

        // ==========================================
        // INTEGRASI RUST - KETERSEDIAAN KAMAR
        // ==========================================

        $rustBookings = $existingBookings
            ->map(function ($booking) {
                return [
                    'check_in' => $booking->check_in
                        ->format('Y-m-d'),

                    'check_out' => $booking->check_out
                        ->format('Y-m-d'),

                    'status' => $booking->status,
                ];
            })
            ->values()
            ->all();

        $rustAvailability = $this->rustService
            ->availability(
                $validated['check_in'],
                $validated['check_out'],
                (int) $room->capacity,
                $rustBookings
            );

        // Validasi kapasitas lokal Laravel

        $date = $checkIn->copy();
        $localAvailable = true;
        $fullDate = null;

        while ($date->lt($checkOut)) {

            $occupied = $existingBookings->filter(
                function ($booking) use ($date) {

                    return $booking->check_in->lte($date)
                        && $booking->check_out->gt($date);
                }
            )->count();

            if ($occupied >= $room->capacity) {
                $localAvailable = false;
                $fullDate = $date->format('d/m/Y');
                break;
            }

            $date->addDay();
        }

        // Membandingkan hasil Rust dan Laravel

        if (
            $rustAvailability !== null &&
            ($rustAvailability['available'] ?? null)
                !== $localAvailable
        ) {
            Log::warning(
                'Rust availability result mismatch',
                [
                    'room_id' => $room->id,
                ]
            );
        }

        // Laravel tetap menentukan ketersediaan akhir

        if (!$localAvailable) {
            throw ValidationException::withMessages([
                'room_id' => [
                    'Kamar penuh pada tanggal '
                    . $fullDate
                ],
            ]);
        }

        // ==========================================
        // MENGHITUNG BIAYA KAMAR
        // ==========================================

        $roomPrice = (int) $room->price_per_day;
        $roomTotal = $roomPrice * $duration;

        // Mengambil layanan tambahan dari database

        $serviceIds = $validated[
            'additional_services'
        ] ?? [];

        $services = AdditionalService::whereIn(
                'id',
                $serviceIds
            )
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

        $additionalTotal = (int) $services->sum(
            'price'
        );

        $totalPrice = $roomTotal + $additionalTotal;

        // ==========================================
        // INTEGRASI RUST - ESTIMASI BIAYA
        // ==========================================

        $servicePrices = $services
            ->map(function ($service) {
                return (int) $service->price;
            })
            ->values()
            ->all();

        $rustEstimate = $this->rustService->estimate(
            $validated['check_in'],
            $validated['check_out'],
            $roomPrice,
            $servicePrices
        );

        // Menggunakan hasil Rust jika sesuai
        // dengan perhitungan database Laravel

        $localEstimate = [
            'duration' => $duration,
            'room_price' => $roomPrice,
            'room_total' => $roomTotal,
            'additional_total' => $additionalTotal,
            'total_price' => $totalPrice,
        ];

        if ($rustEstimate !== null) {

            $validEstimate = true;

            foreach ($localEstimate as $key => $value) {

                if (
                    !isset($rustEstimate[$key]) ||
                    !is_int($rustEstimate[$key]) ||
                    $rustEstimate[$key] !== $value
                ) {
                    $validEstimate = false;
                    break;
                }
            }

            if ($validEstimate) {

                $duration = $rustEstimate['duration'];
                $roomPrice = $rustEstimate['room_price'];
                $roomTotal = $rustEstimate['room_total'];

                $additionalTotal =
                    $rustEstimate['additional_total'];

                $totalPrice = $rustEstimate['total_price'];

            } else {

                Log::warning(
                    'Rust estimate result mismatch',
                    [
                        'room_id' => $room->id,
                    ]
                );
            }
        }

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
    // INTEGRASI GO - NOTIFIKASI PEMESANAN
    // ==========================================

    private function createBookingNotification(
        Booking $booking,
        string $event
    ): void {

        $notification = $this->goService
            ->processNotification(
                $event,
                (int) $booking->user_id,
                (int) $booking->id,
                $booking->booking_code,
                $booking->cat->name
            );

        // Fallback apabila Go tidak tersedia
        // atau mengembalikan jenis yang tidak sesuai

        if (
            $notification === null ||
            ($notification['type'] ?? null) !== 'booking'
        ) {

            if ($event === 'booking_created') {

                $title = 'Pesanan Berhasil Dibuat';

                $message = 'Pemesanan '
                    . $booking->booking_code
                    . ' berhasil dibuat.';

            } else {

                $title = 'Pesanan Dibatalkan';

                $message = 'Pemesanan '
                    . $booking->booking_code
                    . ' telah dibatalkan.';
            }

            $notification = [
                'booking_id' => $booking->id,
                'title' => $title,
                'message' => $message,
                'type' => 'booking',
                'is_read' => false,
            ];
        }

        $booking->user
            ->catstayNotifications()
            ->create($notification);
    }

    // ==========================================
    // ESTIMASI BIAYA PEMESANAN
    // ==========================================

    public function estimate(Request $request)
    {
        $validated = $this->validateBooking($request);

        $calculation = DB::transaction(
            function () use ($request, $validated) {

                return $this->calculateBooking(
                    $request,
                    $validated
                );

            },
            3
        );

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

                'additional_services' =>
                    $calculation['services'],

                'additional_total' =>
                    $calculation['additional_total'],

                'total_price' =>
                    $calculation['total_price'],
            ],
        ]);
    }

    // ==========================================
    // MEMBUAT PEMESANAN BARU
    // ==========================================

    public function store(Request $request)
    {
        $validated = $this->validateBooking($request);

        $booking = DB::transaction(
            function () use ($request, $validated) {

                $calculation = $this->calculateBooking(
                    $request,
                    $validated
                );

                $bookingCode = 'CS-' . Str::ulid();

                $booking = $request->user()
                    ->bookings()
                    ->create([
                        'booking_code' => $bookingCode,

                        'cat_id' =>
                            $calculation['cat']->id,

                        'room_id' =>
                            $calculation['room']->id,

                        'check_in' =>
                            $validated['check_in'],

                        'check_out' =>
                            $validated['check_out'],

                        'duration' =>
                            $calculation['duration'],

                        'room_price' =>
                            $calculation['room_price'],

                        'room_total' =>
                            $calculation['room_total'],

                        'additional_total' =>
                            $calculation['additional_total'],

                        'total_price' =>
                            $calculation['total_price'],

                        'notes' =>
                            $validated['notes'] ?? null,

                        'status' => 'pending',
                    ]);

                // Menyimpan layanan tambahan

                foreach (
                    $calculation['services'] as $service
                ) {

                    $booking->bookingServices()->create([
                        'additional_service_id' =>
                            $service->id,

                        'price' => $service->price,
                        'quantity' => 1,
                        'subtotal' => $service->price,
                    ]);
                }

                // Memproses notifikasi melalui Go

                $this->createBookingNotification(
                    $booking,
                    'booking_created'
                );

                return $booking->load([
                    'cat',
                    'room',
                    'additionalServices',
                    'payment',
                ]);

            },
            3
        );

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
        return DB::transaction(
            function () use ($request, $id) {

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

                // Mencegah pembatalan pembayaran aktif

                if (
                    $booking->payment()
                        ->whereIn(
                            'status',
                            ['pending', 'verified']
                        )
                        ->exists()
                ) {

                    return response()->json([
                        'success' => false,
                        'message' => 'Pemesanan memiliki pembayaran yang sedang diproses atau telah diverifikasi.',
                    ], 409);
                }

                $booking->update([
                    'status' => 'cancelled',
                ]);

                // Memproses notifikasi pembatalan melalui Go

                $this->createBookingNotification(
                    $booking,
                    'booking_cancelled'
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Pemesanan berhasil dibatalkan.',
                    'data' => $booking->refresh(),
                ]);

            },
            3
        );
    }
}
