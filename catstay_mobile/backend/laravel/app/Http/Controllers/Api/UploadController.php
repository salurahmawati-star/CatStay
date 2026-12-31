<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Throwable;

class UploadController extends Controller
{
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
    // MENYIMPAN DAN MENGGANTI FILE
    // ==========================================

    private function saveFile(
        Request $request,
        $model,
        string $column,
        string $directory
    ) {
        $path = $request->file('file')
            ->store($directory, 'local');

        if (!$path) {
            abort(500, 'File gagal disimpan.');
        }

        try {
            $oldPath = DB::transaction(function () use (
                $model,
                $column,
                $path
            ) {
                $record = $model->newQuery()
                    ->lockForUpdate()
                    ->findOrFail($model->id);

                $oldPath = $record->{$column};

                $record->{$column} = $path;
                $record->save();

                return $oldPath;
            });

        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'File berhasil diunggah.',
            'data' => $model->refresh(),
        ]);
    }

    // ==========================================
    // MENAMPILKAN FILE PRIVATE
    // ==========================================

    private function showFile(?string $path)
    {
        if (
            !$path ||
            !Storage::disk('local')->exists($path)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response(
            $path,
            null,
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    // ==========================================
    // UPLOAD FOTO PROFIL
    // ==========================================

    public function uploadProfile(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ]);

        return $this->saveFile(
            $request,
            $request->user(),
            'photo',
            'profiles'
        );
    }

    // ==========================================
    // MENAMPILKAN FOTO PROFIL
    // ==========================================

    public function showProfile(Request $request)
    {
        return $this->showFile(
            $request->user()->photo
        );
    }

    // ==========================================
    // UPLOAD FOTO KUCING
    // ==========================================

    public function uploadCat(Request $request, $id)
    {
        $cat = $request->user()
            ->cats()
            ->findOrFail($id);

        $request->validate([
            'file' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        return $this->saveFile(
            $request,
            $cat,
            'photo',
            'cats'
        );
    }

    // ==========================================
    // MENAMPILKAN FOTO KUCING
    // ==========================================

    public function showCat(Request $request, $id)
    {
        $cat = $request->user()
            ->cats()
            ->findOrFail($id);

        return $this->showFile($cat->photo);
    }

    // ==========================================
    // UPLOAD FOTO LAPORAN HARIAN
    // ==========================================

    public function uploadReport(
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

        $booking = Booking::findOrFail($bookingId);

        $report = $booking->dailyReports()
            ->findOrFail($reportId);

        $request->validate([
            'file' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        return $this->saveFile(
            $request,
            $report,
            'photo',
            'daily_reports'
        );
    }

    // ==========================================
    // MENAMPILKAN FOTO LAPORAN HARIAN
    // ==========================================

    public function showReport(
        Request $request,
        $bookingId,
        $reportId
    ) {
        $query = Booking::query();

        if (!$this->isOfficer($request)) {
            $query->where(
                'user_id',
                $request->user()->id
            );
        }

        $booking = $query->findOrFail($bookingId);

        $report = $booking->dailyReports()
            ->findOrFail($reportId);

        return $this->showFile($report->photo);
    }

    // ==========================================
    // UPLOAD BUKTI PEMBAYARAN
    // ==========================================

    public function uploadPayment(
        Request $request,
        $bookingId
    ) {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $path = $request->file('file')
            ->store('payment_proofs', 'local');

        if (!$path) {
            abort(500, 'File gagal disimpan.');
        }

        try {
            $result = DB::transaction(function () use (
                $request,
                $bookingId,
                $path
            ) {
                $booking = $request->user()
                    ->bookings()
                    ->lockForUpdate()
                    ->findOrFail($bookingId);

                $payment = $booking->payment()
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $booking->status !== 'pending' ||
                    $payment->status !== 'pending'
                ) {
                    abort(
                        409,
                        'Bukti pembayaran tidak dapat diubah.'
                    );
                }

                if ($payment->payment_method === 'cash') {
                    abort(
                        409,
                        'Pembayaran tunai tidak memerlukan bukti transfer.'
                    );
                }

                $oldPath = $payment->payment_proof;

                $payment->payment_proof = $path;
                $payment->save();

                return [
                    'payment' => $payment,
                    'old_path' => $oldPath,
                ];
            });

        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($result['old_path']) {
            Storage::disk('local')
                ->delete($result['old_path']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah.',
            'data' => $result['payment'],
        ]);
    }

    // ==========================================
    // MENAMPILKAN BUKTI PEMBAYARAN
    // ==========================================

    public function showPayment(
        Request $request,
        $bookingId
    ) {
        $query = Booking::query();

        if (!$this->isOfficer($request)) {
            $query->where(
                'user_id',
                $request->user()->id
            );
        }

        $booking = $query->findOrFail($bookingId);

        $payment = $booking->payment()
            ->firstOrFail();

        return $this->showFile(
            $payment->payment_proof
        );
    }
}
