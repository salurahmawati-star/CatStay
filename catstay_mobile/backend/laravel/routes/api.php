<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\AdditionalServiceController;
use App\Http\Controllers\Api\CatController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\DailyReportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\StaffController;

// ==========================================
// PUBLIC ROUTES
// ==========================================

Route::post('/register', [
    AuthController::class, 'register'
])->middleware('throttle:5,1');

Route::post('/login', [
    AuthController::class, 'login'
])->middleware('throttle:5,1');

Route::get('/rooms', [
    RoomController::class, 'index'
]);

Route::get('/rooms/{id}', [
    RoomController::class, 'show'
])->whereNumber('id');

Route::get('/additional-services', [
    AdditionalServiceController::class, 'index'
]);

Route::get('/additional-services/{id}', [
    AdditionalServiceController::class, 'show'
])->whereNumber('id');

// ==========================================
// AUTHENTICATED ROUTES
// ==========================================

Route::middleware('auth:sanctum')->group(function () {

    // PROFILE

    Route::get('/profile', [
        AuthController::class, 'profile'
    ]);

    Route::put('/profile', [
        AuthController::class, 'updateProfile'
    ]);

    Route::put('/change-password', [
        AuthController::class, 'changePassword'
    ]);

    Route::post('/logout', [
        AuthController::class, 'logout'
    ]);

    Route::post('/profile/photo', [
        UploadController::class, 'uploadProfile'
    ]);

    Route::get('/profile/photo', [
        UploadController::class, 'showProfile'
    ]);

    // NOTIFICATIONS

    Route::get('/notifications', [
        NotificationController::class, 'index'
    ]);

    Route::get('/notifications/unread-count', [
        NotificationController::class, 'unreadCount'
    ]);

    Route::put('/notifications/read-all', [
        NotificationController::class, 'markAllAsRead'
    ]);

    Route::get('/notifications/{id}', [
        NotificationController::class, 'show'
    ])->whereNumber('id');

    Route::put('/notifications/{id}/read', [
        NotificationController::class, 'markAsRead'
    ])->whereNumber('id');

    // ======================================
    // CUSTOMER ROUTES
    // ======================================

    Route::middleware('role:customer')->group(function () {

        // CATS

        Route::get('/cats', [
            CatController::class, 'index'
        ]);

        Route::post('/cats', [
            CatController::class, 'store'
        ]);

        Route::get('/cats/{id}', [
            CatController::class, 'show'
        ])->whereNumber('id');

        Route::put('/cats/{id}', [
            CatController::class, 'update'
        ])->whereNumber('id');

        Route::delete('/cats/{id}', [
            CatController::class, 'destroy'
        ])->whereNumber('id');

        Route::post('/cats/{id}/photo', [
            UploadController::class, 'uploadCat'
        ])->whereNumber('id');

        Route::get('/cats/{id}/photo', [
            UploadController::class, 'showCat'
        ])->whereNumber('id');

        // BOOKINGS

        Route::get('/bookings', [
            BookingController::class, 'index'
        ]);

        Route::post('/bookings/estimate', [
            BookingController::class, 'estimate'
        ]);

        Route::post('/bookings', [
            BookingController::class, 'store'
        ]);

        Route::get('/bookings/{id}', [
            BookingController::class, 'show'
        ])->whereNumber('id');

        Route::put('/bookings/{id}/cancel', [
            BookingController::class, 'cancel'
        ])->whereNumber('id');

        // PAYMENTS

        Route::get('/bookings/{bookingId}/payment', [
            PaymentController::class, 'show'
        ])->whereNumber('bookingId');

        Route::post('/bookings/{bookingId}/payment', [
            PaymentController::class, 'store'
        ])->whereNumber('bookingId');

        Route::post('/bookings/{bookingId}/payment/proof', [
            UploadController::class, 'uploadPayment'
        ])->whereNumber('bookingId');

    });

    // ======================================
    // SHARED ROUTES
    // ======================================

    Route::get('/bookings/{bookingId}/payment/proof', [
        UploadController::class, 'showPayment'
    ])->whereNumber('bookingId');

    Route::get('/bookings/{bookingId}/reports', [
        DailyReportController::class, 'index'
    ])->whereNumber('bookingId');

    Route::get('/bookings/{bookingId}/reports/{reportId}', [
        DailyReportController::class, 'show'
    ])->whereNumber(['bookingId', 'reportId']);

    Route::get(
        '/bookings/{bookingId}/reports/{reportId}/photo',
        [UploadController::class, 'showReport']
    )->whereNumber(['bookingId', 'reportId']);

    // ======================================
    // ADMIN AND STAFF ROUTES
    // ======================================

    Route::middleware('role:admin,staff')->group(function () {

        Route::put('/bookings/{bookingId}/payment/verify', [
            PaymentController::class, 'verify'
        ])->whereNumber('bookingId');

        Route::post('/bookings/{bookingId}/reports', [
            DailyReportController::class, 'store'
        ])->whereNumber('bookingId');

        Route::put('/bookings/{bookingId}/reports/{reportId}', [
            DailyReportController::class, 'update'
        ])->whereNumber(['bookingId', 'reportId']);

        Route::post(
            '/bookings/{bookingId}/reports/{reportId}/photo',
            [UploadController::class, 'uploadReport']
        )->whereNumber(['bookingId', 'reportId']);

        Route::prefix('staff')->group(function () {

            Route::get('/bookings', [
                StaffController::class, 'bookings'
            ]);

            Route::get('/bookings/{id}', [
                StaffController::class, 'showBooking'
            ])->whereNumber('id');

            Route::put('/bookings/{id}/check-in', [
                StaffController::class, 'checkIn'
            ])->whereNumber('id');

            Route::put('/bookings/{id}/check-out', [
                StaffController::class, 'checkOut'
            ])->whereNumber('id');

        });

    });

    // ======================================
    // ADMIN ONLY ROUTES
    // ======================================

    Route::middleware('role:admin')->group(function () {

        Route::delete(
            '/bookings/{bookingId}/reports/{reportId}',
            [DailyReportController::class, 'destroy']
        )->whereNumber(['bookingId', 'reportId']);

        Route::prefix('admin')->group(function () {

            // DASHBOARD

            Route::get('/dashboard', [
                AdminController::class, 'dashboard'
            ]);

            // ROOMS

            Route::get('/rooms', [
                AdminController::class, 'rooms'
            ]);

            Route::post('/rooms', [
                AdminController::class, 'storeRoom'
            ]);

            Route::put('/rooms/{id}', [
                AdminController::class, 'updateRoom'
            ])->whereNumber('id');

            Route::put('/rooms/{id}/deactivate', [
                AdminController::class, 'deactivateRoom'
            ])->whereNumber('id');

            // ADDITIONAL SERVICES

            Route::get('/additional-services', [
                AdminController::class, 'services'
            ]);

            Route::post('/additional-services', [
                AdminController::class, 'storeService'
            ]);

            Route::put('/additional-services/{id}', [
                AdminController::class, 'updateService'
            ])->whereNumber('id');

            Route::put('/additional-services/{id}/deactivate', [
                AdminController::class, 'deactivateService'
            ])->whereNumber('id');

            // USER MANAGEMENT

            Route::get('/users', [
                AdminController::class, 'users'
            ]);

            Route::post('/staff', [
                AdminController::class, 'storeStaff'
            ]);

            Route::put('/users/{id}/role', [
                AdminController::class, 'updateRole'
            ])->whereNumber('id');

        });

    });

});
