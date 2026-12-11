<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\GoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class DailyReportController extends Controller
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
    // MEMERIKSA HAK AKSES PETUGAS
    // ==========================================

    private function isOfficer(Request $request): bool
    {
        return in_array(
            $request->user()->role,
            ['admin', 'staff'],
            true
        );
    }

    // ==========================================
    // MENCARI BOOKING SESUAI HAK AKSES
    // ==========================================

    private function findBooking(
        Request $request,
        $bookingId,
        bool $lock = false
    ) {
        $query = Booking::query();

        if (!$this->isOfficer($request)) {
            $query->where(
                'user_id',
                $request->user()->id
            );
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($bookingId);
    }

    // ==========================================
    // VALIDASI DATA LAPORAN
    // ==========================================

    private function validateReport(Request $request): array
    {
        return $request->validate([
            'report_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'health' => 'required|string|max:255',
            'food' => 'required|string|max:255',
            'drink' => 'required|string|max:255',
            'activity' => 'required|string|max:255',
            'cleanliness' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    // ==========================================
    // VALIDASI TANGGAL PENITIPAN
    // ==========================================

    private function validateReportDate(
        Booking $booking,
        string $reportDate
    ): void {
        $date = Carbon::parse($reportDate);

        if (
            $date->lt($booking->check_in) ||
            $date->gt($booking->check_out)
        ) {
            throw ValidationException::withMessages([
                'report_date' => [
                    'Tanggal laporan harus berada dalam periode penitipan.',
                ],
            ]);
        }
    }

    // ==========================================
    // MENAMPILKAN DAFTAR LAPORAN HARIAN
    // ==========================================

    public function index(Request $request, $bookingId)
    {
        $booking = $this->findBooking(
            $request,
            $bookingId
        );

        $reports = $booking->dailyReports()
            ->orderByDesc('report_date')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar laporan berhasil diambil.',
            'data' => $reports,
        ]);
    }

    // ==========================================
    // MENAMPILKAN DETAIL LAPORAN
    // ==========================================

    public function show(
        Request $request,
        $bookingId,
        $reportId
    ) {
        $booking = $this->findBooking(
            $request,
            $bookingId
        );

        $report = $booking->dailyReports()
            ->findOrFail($reportId);

        return response()->json([
            'success' => true,
            'message' => 'Detail laporan berhasil diambil.',
            'data' => $report,
        ]);
    }

    // ==========================================
    // MENAMBAHKAN LAPORAN HARIAN
    // ==========================================

    public function store(Request $request, $bookingId)
    {
        if (!$this->isOfficer($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $validated = $this->validateReport($request);

        return DB::transaction(function () use (
            $request,
            $bookingId,
            $validated
        ) {
            $booking = $this->findBooking(
                $request,
                $bookingId,
                true
            );

            // Memastikan kucing sedang dititipkan

            if ($booking->status !== 'checked_in') {
                return response()->json([
                    'success' => false,
                    'message' => 'Kucing belum atau tidak sedang menjalani penitipan.',
                ], 409);
            }

            // Memeriksa tanggal laporan

            $this->validateReportDate(
                $booking,
                $validated['report_date']
            );

            // ======================================
            // REVISI: MENCEGAH LAPORAN GANDA
            // Menggunakan whereDate()
            // ======================================

            $existingReport = $booking->dailyReports()
                ->whereDate(
                    'report_date',
                    $validated['report_date']
                )
                ->lockForUpdate()
                ->first();

            if ($existingReport) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan pada tanggal tersebut sudah tersedia.',
                ], 409);
            }

            // Menyimpan laporan harian

            $report = $booking->dailyReports()
                ->create($validated);

            // Membuat notifikasi untuk pemilik kucing

            $this->createNotification(
                $booking,
                'daily_report',
                'Laporan Harian Tersedia',
                'Laporan kondisi harian ' . $booking->cat->name
                    . ' sudah tersedia.',
                'daily_report'
            );

            return response()->json([
                'success' => true,
                'message' => 'Laporan harian berhasil dibuat.',
                'data' => $report,
            ], 201);

        }, 3);
    }

    // ==========================================
    // MEMPERBARUI LAPORAN HARIAN
    // ==========================================

    public function update(
        Request $request,
        $bookingId,
        $reportId
    ) {
        if (!$this->isOfficer($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $validated = $this->validateReport($request);

        return DB::transaction(function () use (
            $request,
            $bookingId,
            $reportId,
            $validated
        ) {
            $booking = $this->findBooking(
                $request,
                $bookingId,
                true
            );

            // Memastikan status penitipan masih aktif

            if ($booking->status !== 'checked_in') {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak dapat diperbarui.',
                ], 409);
            }

            // Mencari laporan berdasarkan ID

            $report = $booking->dailyReports()
                ->lockForUpdate()
                ->findOrFail($reportId);

            // Memeriksa tanggal laporan

            $this->validateReportDate(
                $booking,
                $validated['report_date']
            );

            // ======================================
            // REVISI: MENCEGAH DUPLIKASI TANGGAL
            // Menggunakan whereDate()
            // ======================================

            $existingReport = $booking->dailyReports()
                ->whereDate(
                    'report_date',
                    $validated['report_date']
                )
                ->where('id', '!=', $report->id)
                ->lockForUpdate()
                ->first();

            if ($existingReport) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan pada tanggal tersebut sudah tersedia.',
                ], 409);
            }

            // Memperbarui laporan harian

            $report->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Laporan harian berhasil diperbarui.',
                'data' => $report->refresh(),
            ]);

        }, 3);
    }

    // ==========================================
    // MENGHAPUS LAPORAN HARIAN
    // KHUSUS ADMIN
    // ==========================================

    public function destroy(
        Request $request,
        $bookingId,
        $reportId
    ) {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin yang dapat menghapus laporan.',
            ], 403);
        }

        return DB::transaction(function () use (
            $request,
            $bookingId,
            $reportId
        ) {
            $booking = $this->findBooking(
                $request,
                $bookingId,
                true
            );

            $report = $booking->dailyReports()
                ->lockForUpdate()
                ->findOrFail($reportId);

            // Menghapus laporan harian

            $report->delete();

            return response()->json([
                'success' => true,
                'message' => 'Laporan harian berhasil dihapus.',
            ]);

        }, 3);
    }
}
