<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// معالجة وضع الصيانة
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// تحميل Composer
require __DIR__.'/../vendor/autoload.php';

// إعدادات CORS
$allowedOrigins = [
    'http://localhost:5173',
    'https://skillswap-frontend-ob4m.onrender.com',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// تطبيق CORS على مسارات API فقط
$isApiRequest = str_starts_with($requestUri, '/api/');

if ($isApiRequest && $origin && in_array($origin, $allowedOrigins, true)) {

    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

    $requestedHeaders = $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']
        ?? 'Content-Type, Authorization, X-Requested-With, Accept, Origin';

    header('Access-Control-Allow-Headers: ' . $requestedHeaders);
    header('Access-Control-Max-Age: 86400');

    // إنهاء طلب Preflight قبل تشغيل Laravel
    if ($requestMethod === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// تشغيل Laravel
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
