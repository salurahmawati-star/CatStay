<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Controllers\Api\UploadController;

Route::get('/', function () {
    return view('welcome');
});

// ==========================================
// BUKTI PEMBAYARAN PRIVATE
// ==========================================

Route::get(
    '/admin/payment-proof/{bookingId}',
    function (
        Request $request,
        int $bookingId
    ) {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && ($user->isAdmin() || $user->isStaff()),
            403
        );

        return app(UploadController::class)
            ->showPayment(
                $request,
                $bookingId
            );
    }
)
    ->middleware('auth:web')
    ->whereNumber('bookingId')
    ->name('catstay.admin.payment-proof');

// ==========================================
// FOTO LAPORAN HARIAN PRIVATE
// ==========================================

Route::get(
    '/admin/report-photo/{bookingId}/{reportId}',
    function (
        Request $request,
        int $bookingId,
        int $reportId
    ) {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && ($user->isAdmin() || $user->isStaff()),
            403
        );

        return app(UploadController::class)
            ->showReport(
                $request,
                $bookingId,
                $reportId
            );
    }
)
    ->middleware('auth:web')
    ->whereNumber(['bookingId', 'reportId'])
    ->name('catstay.admin.report-photo');
