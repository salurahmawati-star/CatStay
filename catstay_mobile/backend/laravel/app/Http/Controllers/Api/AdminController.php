<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\AdditionalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // ==========================================
    // DASHBOARD ADMIN
    // ==========================================

    public function dashboard()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_customers' => User::where(
                    'role', 'customer'
                )->count(),

                'total_staff' => User::where(
                    'role', 'staff'
                )->count(),

                'total_cats' => Cat::count(),

                'total_rooms' => Room::count(),

                'total_bookings' => Booking::count(),

                'pending_bookings' => Booking::where(
                    'status', 'pending'
                )->count(),

                'confirmed_bookings' => Booking::where(
                    'status', 'confirmed'
                )->count(),

                'checked_in_bookings' => Booking::where(
                    'status', 'checked_in'
                )->count(),

                'completed_bookings' => Booking::where(
                    'status', 'completed'
                )->count(),

                'total_revenue' => (int) Payment::where(
                    'status', 'verified'
                )->sum('amount'),
            ],
        ]);
    }

    // ==========================================
    // DAFTAR SELURUH KAMAR
    // ==========================================

    public function rooms()
    {
        return response()->json([
            'success' => true,
            'data' => Room::latest('id')->get(),
        ]);
    }

    // ==========================================
    // VALIDASI DATA KAMAR
    // ==========================================

    private function validateRoom(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'required|string|max:2000',
            'price_per_day' => 'required|integer|min:1|max:100000000',
            'capacity' => 'required|integer|min:1|max:1000',
            'facilities' => 'nullable|array',
            'facilities.*' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]);
    }

    // ==========================================
    // MENAMBAHKAN KAMAR
    // ==========================================

    public function storeRoom(Request $request)
    {
        $room = Room::create(
            $this->validateRoom($request)
        );

        return response()->json([
            'success' => true,
            'message' => 'Kamar berhasil ditambahkan.',
            'data' => $room,
        ], 201);
    }

    // ==========================================
    // MENGUBAH KAMAR
    // ==========================================

    public function updateRoom(Request $request, $id)
    {
        $validated = $this->validateRoom($request);

        return DB::transaction(function () use (
            $validated,
            $id
        ) {
            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($validated['capacity'] < $room->capacity) {

                $hasActiveBooking = $room->bookings()
                    ->whereIn('status', [
                        'pending',
                        'confirmed',
                        'checked_in',
                    ])
                    ->exists();

                if ($hasActiveBooking) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kapasitas tidak dapat dikurangi selama terdapat pemesanan aktif.',
                    ], 409);
                }
            }

            $room->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Kamar berhasil diperbarui.',
                'data' => $room->refresh(),
            ]);
        }, 3);
    }

    // ==========================================
    // MENONAKTIFKAN KAMAR
    // ==========================================

    public function deactivateRoom($id)
    {
        $room = Room::findOrFail($id);

        $room->update([
            'is_active' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kamar berhasil dinonaktifkan.',
            'data' => $room->refresh(),
        ]);
    }

    // ==========================================
    // DAFTAR LAYANAN TAMBAHAN
    // ==========================================

    public function services()
    {
        return response()->json([
            'success' => true,
            'data' => AdditionalService::latest('id')->get(),
        ]);
    }

    // ==========================================
    // VALIDASI LAYANAN TAMBAHAN
    // ==========================================

    private function validateService(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|integer|min:0|max:100000000',
            'is_active' => 'required|boolean',
        ]);
    }

    // ==========================================
    // MENAMBAHKAN LAYANAN
    // ==========================================

    public function storeService(Request $request)
    {
        $service = AdditionalService::create(
            $this->validateService($request)
        );

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil ditambahkan.',
            'data' => $service,
        ], 201);
    }

    // ==========================================
    // MENGUBAH LAYANAN
    // ==========================================

    public function updateService(Request $request, $id)
    {
        $service = AdditionalService::findOrFail($id);

        $service->update(
            $this->validateService($request)
        );

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil diperbarui.',
            'data' => $service->refresh(),
        ]);
    }

    // ==========================================
    // MENONAKTIFKAN LAYANAN
    // ==========================================

    public function deactivateService($id)
    {
        $service = AdditionalService::findOrFail($id);

        $service->update([
            'is_active' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil dinonaktifkan.',
            'data' => $service->refresh(),
        ]);
    }

    // ==========================================
    // DAFTAR PENGGUNA
    // ==========================================

    public function users()
    {
        return response()->json([
            'success' => true,
            'data' => User::latest('id')->paginate(20),
        ]);
    }

    // ==========================================
    // MENAMBAHKAN AKUN STAFF
    // ==========================================

    public function storeStaff(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => [
                'required',
                'regex:/^\+?[0-9]{10,15}$/',
            ],
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);

        $staff = new User();

        $staff->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);

        $staff->role = 'staff';
        $staff->save();

        return response()->json([
            'success' => true,
            'message' => 'Akun staff berhasil dibuat.',
            'data' => $staff->refresh(),
        ], 201);
    }

    // ==========================================
    // MENGUBAH ROLE CUSTOMER ATAU STAFF
    // ==========================================

    public function updateRole(Request $request, $id)
    {
        $validated = $request->validate([
            'role' => 'required|in:customer,staff',
        ]);

        return DB::transaction(function () use (
            $validated,
            $id
        ) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($user->role === 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Role administrator tidak dapat diubah melalui endpoint ini.',
                ], 403);
            }

            if ($user->role !== $validated['role']) {
                $user->role = $validated['role'];
                $user->save();

                $user->tokens()->delete();
            }

            return response()->json([
                'success' => true,
                'message' => 'Role pengguna berhasil diperbarui.',
                'data' => $user->refresh(),
            ]);
        }, 3);
    }
}
