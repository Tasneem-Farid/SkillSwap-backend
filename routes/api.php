
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Foundation\Http\Kernel;
use ReflectionClass;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SkillController;
use App\Http\Controllers\ExchangeRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ChatbotController;

// إنشاء حساب وتسجيل الدخول
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// مسار مؤقت لفحص إعدادات CORS والـ Middleware على Render
Route::get('/debug-cors', function (Request $request) {

    $kernel = app(Kernel::class);

    $reflection = new ReflectionClass($kernel);
    $property = $reflection->getProperty('middleware');

    return response()->json([
        'cors_config' => config('cors'),
        'app_environment' => app()->environment(),
        'request_origin' => $request->header('Origin'),
        'global_middleware' => $property->getValue($kernel),
    ]);
});

// المسارات المحمية للمستخدمين المسجلين
Route::middleware('auth:sanctum')->group(function () {

    // مسارات المستخدم
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // مسارات المهارات
    Route::get('/skills', [SkillController::class, 'index']);
    Route::post('/skills', [SkillController::class, 'store']);
    Route::get('/skills/{skill}', [SkillController::class, 'show']);
    Route::put('/skills/{skill}', [SkillController::class, 'update']);
    Route::patch('/skills/{skill}', [SkillController::class, 'update']);
    Route::delete('/skills/{skill}', [SkillController::class, 'destroy']);

    // مسارات طلبات تبادل المهارات
    Route::get('/exchange-requests', [ExchangeRequestController::class, 'index']);
    Route::post('/exchange-requests', [ExchangeRequestController::class, 'store']);
    Route::patch('/exchange-requests/{exchangeRequest}/status', [
        ExchangeRequestController::class,
        'updateStatus'
    ]);

    // مسارات الإشعارات
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/{notification}/read', [
        NotificationController::class,
        'markAsRead'
    ]);
    Route::delete('/notifications/{notification}', [
        NotificationController::class,
        'destroy'
    ]);

    // مسارات المحادثات والرسائل
    Route::get('/exchange-requests/{exchangeRequest}/messages', [
        MessageController::class,
        'index'
    ]);

    Route::post('/exchange-requests/{exchangeRequest}/messages', [
        MessageController::class,
        'store'
    ]);

    // تحميل المرفقات
    Route::get('/attachments/{attachment}/download', [
        MessageController::class,
        'download'
    ]);

    // مسارات البلاغات للمستخدمين
    Route::post('/reports', [ReportController::class, 'store']);

    // مسارات المدير فقط
    Route::middleware('admin')->group(function () {

        Route::get('/admin/dashboard', function () {
            return response()->json([
                'message' => 'مرحباً بك في لوحة تحكم المدير',
                'status' => 'success'
            ]);
        });

        // عرض البلاغات
        Route::get('/admin/reports', [ReportController::class, 'index']);

        // حذف بلاغ
        Route::delete('/admin/reports/{report}', [
            ReportController::class,
            'destroy'
        ]);
    });

    // المساعد الذكي للبحث عن المهارات
    Route::post('/chatbot/search', [ChatbotController::class, 'search']);
});
