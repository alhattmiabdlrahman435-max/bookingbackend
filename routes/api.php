<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BannerController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CityController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Health check (for Render / Koyeb / Docker / uptime monitors)
    Route::get('health', function () {
        try {
            DB::connection()->getPdo();
            Cache::get('health_check');

            return response()->json([
                'status' => 'ok',
                'database' => DB::connection()->getDriverName(),
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Throwable $e) {
            error_log(sprintf(
                '[NAZEEL_HEALTH_ERR] pgsql_ext=%d app_key=%d db_url=%d | %s: %s',
                extension_loaded('pdo_pgsql') ? 1 : 0,
                filled(config('app.key')) ? 1 : 0,
                filled(config('database.connections.pgsql.url')) ? 1 : 0,
                $e::class,
                mb_substr($e->getMessage(), 0, 400)
            ));

            return response()->json([
                'status' => 'error',
                'message' => 'Service dependency unavailable',
            ], 503);
        }
    });

    // Public routes
    Route::middleware(['throttle:public'])->group(function () {
        // Auth
        Route::prefix('auth')->middleware('throttle:auth-attempts')->group(function () {
            Route::post('register', [AuthController::class, 'register']);
            Route::post('login', [AuthController::class, 'login']);
            Route::post('otp/send', [AuthController::class, 'sendOtp']);
            Route::post('otp/verify', [AuthController::class, 'verifyOtp']);
        });

        // Properties (static paths BEFORE dynamic {id})
        Route::prefix('properties')->group(function () {
            Route::get('/', [PropertyController::class, 'index']);
            Route::get('search', [PropertyController::class, 'index']);
            Route::get('featured', [PropertyController::class, 'featured']);
            Route::get('by-city/{cityId}', [PropertyController::class, 'byCity']);
            Route::get('by-category/{category}', [PropertyController::class, 'byCategory']);
            Route::get('{id}', [PropertyController::class, 'show']);
            Route::get('{propertyId}/rooms', [RoomController::class, 'byProperty']);
            Route::get('{propertyId}/reviews', [ReviewController::class, 'byProperty']);
        });

        // Rooms
        Route::prefix('rooms')->group(function () {
            Route::get('available', [RoomController::class, 'available']);
            Route::get('{id}', [RoomController::class, 'show']);
        });

        // Categories
        Route::prefix('categories')->group(function () {
            Route::get('/', [CategoryController::class, 'index']);
            Route::get('{id}', [CategoryController::class, 'show']);
        });

        // Cities
        Route::prefix('cities')->group(function () {
            Route::get('/', [CityController::class, 'index']);
            Route::get('popular', [CityController::class, 'popular']);
            Route::get('{id}', [CityController::class, 'show']);
        });

        // Banners & Settings
        Route::get('banners', [BannerController::class, 'index']);
        Route::get('settings', [SettingController::class, 'show']);

        // Coupons
        Route::post('coupons/validate', [CouponController::class, 'validateCoupon']);
    });

    // Authenticated routes
    Route::middleware(['auth:sanctum', 'throttle:authenticated'])->group(function () {
        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::delete('account', [AuthController::class, 'deleteAccount']);
        });

        // Users
        Route::prefix('users/me')->group(function () {
            Route::get('/', [UserController::class, 'me']);
            Route::put('/', [UserController::class, 'updateMe']);
            Route::put('complete-profile', [UserController::class, 'completeProfile']);
            Route::post('avatar', [UserController::class, 'uploadAvatar']);
            Route::put('fcm-token', [UserController::class, 'updateFcmToken']);
        });

        // Bookings
        Route::prefix('bookings')->group(function () {
            Route::post('/', [BookingController::class, 'store'])->middleware(\App\Http\Middleware\IdempotencyMiddleware::class);
            Route::get('my', [BookingController::class, 'myBookings']);
            Route::get('{id}', [BookingController::class, 'show']);
            Route::match(['put', 'post'], '{id}/cancel', [BookingController::class, 'cancel']);
        });

        // Payments
        Route::prefix('payments')->group(function () {
            Route::post('initiate', [PaymentController::class, 'initiate'])->middleware(\App\Http\Middleware\IdempotencyMiddleware::class);
            Route::get('{bookingId}/status', [PaymentController::class, 'status']);
        });

        // Favorites
        Route::prefix('favorites')->group(function () {
            Route::get('/', [FavoriteController::class, 'index']);
            Route::post('/', [FavoriteController::class, 'toggle']);
        });

        // Reviews
        Route::post('reviews', [ReviewController::class, 'store']);
        Route::post('properties/{propertyId}/reviews', [ReviewController::class, 'storeForProperty']);

        // Support Tickets
        Route::prefix('support-tickets')->group(function () {
            Route::post('/', [SupportTicketController::class, 'store']);
            Route::get('my', [SupportTicketController::class, 'myTickets']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::put('{id}/read', [NotificationController::class, 'markAsRead']);
            Route::put('read-all', [NotificationController::class, 'markAllAsRead']);
            Route::get('unread-count', [NotificationController::class, 'unreadCount']);
        });

        // Upload
        Route::post('upload', [UploadController::class, 'upload']);
    });

    // Admin routes
    Route::middleware(['auth:sanctum', 'admin', 'throttle:admin'])->group(function () {
        // Users
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::post('/', [UserController::class, 'store']);
            Route::get('{id}', [UserController::class, 'show']);
            Route::put('{id}', [UserController::class, 'update']);
            Route::delete('{id}', [UserController::class, 'destroy']);
        });

        // Properties
        Route::prefix('properties')->group(function () {
            Route::post('/', [PropertyController::class, 'store']);
            Route::put('{id}', [PropertyController::class, 'update']);
            Route::delete('{id}', [PropertyController::class, 'destroy']);
            Route::post('{id}/images', [PropertyController::class, 'uploadImages']);
            Route::post('{propertyId}/rooms', [RoomController::class, 'store']);
        });

        // Rooms
        Route::prefix('rooms')->group(function () {
            Route::get('/', [RoomController::class, 'index']);
            Route::put('{id}', [RoomController::class, 'update']);
            Route::delete('{id}', [RoomController::class, 'destroy']);
        });

        // Bookings
        Route::prefix('bookings')->group(function () {
            Route::get('/', [BookingController::class, 'index']);
            Route::put('{id}', [BookingController::class, 'update']);
            Route::put('{id}/status', [BookingController::class, 'updateStatus']);
            Route::delete('{id}', [BookingController::class, 'destroy']);
        });

        // Categories
        Route::prefix('categories')->group(function () {
            Route::post('/', [CategoryController::class, 'store']);
            Route::put('{id}', [CategoryController::class, 'update']);
            Route::delete('{id}', [CategoryController::class, 'destroy']);
        });

        // Cities
        Route::prefix('cities')->group(function () {
            Route::post('/', [CityController::class, 'store']);
            Route::put('{id}', [CityController::class, 'update']);
            Route::delete('{id}', [CityController::class, 'destroy']);
        });

        // Banners
        Route::prefix('banners')->group(function () {
            Route::get('all', [BannerController::class, 'all']);
            Route::post('/', [BannerController::class, 'store']);
            Route::put('reorder', [BannerController::class, 'reorder']);
            Route::put('{id}', [BannerController::class, 'update']);
            Route::delete('{id}', [BannerController::class, 'destroy']);
        });

        // Coupons
        Route::prefix('coupons')->group(function () {
            Route::get('/', [CouponController::class, 'index']);
            Route::post('/', [CouponController::class, 'store']);
            Route::put('{id}', [CouponController::class, 'update']);
            Route::delete('{id}', [CouponController::class, 'destroy']);
        });

        // Support Tickets
        Route::prefix('support-tickets')->group(function () {
            Route::get('/', [SupportTicketController::class, 'index']);
            Route::put('{id}/respond', [SupportTicketController::class, 'respond']);
            Route::put('{id}/close', [SupportTicketController::class, 'close']);
        });

        // Notifications
        Route::get('notifications/broadcasts', [NotificationController::class, 'broadcasts']);
        Route::get('notifications/stats', [NotificationController::class, 'stats']);
        Route::post('notifications/send', [NotificationController::class, 'send']);
        Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);

        // Analytics
        Route::prefix('analytics')->group(function () {
            Route::get('dashboard', [AnalyticsController::class, 'dashboard']);
            Route::get('revenue', [AnalyticsController::class, 'revenue']);
            Route::get('bookings-by-category', [AnalyticsController::class, 'bookingsByCategory']);
            Route::get('recent-activity', [AnalyticsController::class, 'recentActivity']);
            Route::get('occupancy-matrix', [AnalyticsController::class, 'occupancyMatrix']);
        });

        // Reviews
        Route::get('reviews', [ReviewController::class, 'index']);
        Route::put('reviews/{id}/reply', [ReviewController::class, 'reply']);
        Route::delete('reviews/{id}', [ReviewController::class, 'destroy']);

        // Platform Settings
        Route::put('settings', [SettingController::class, 'update']);
    });
});

// Webhook routes (no auth, no rate limiting)
Route::prefix('webhooks')->group(function () {
    Route::post('moyasar', [PaymentController::class, 'webhook']);
});
