<?php
/**
 * FILE: index.php
 * MỤC ĐÍCH: Router chính - chuyển request đến các API endpoints
 */

require 'config.php';
require 'helpers.php';

// Define base path
define('BASE_PATH', __DIR__);

// CORS Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse URL để lấy path
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_method = $_SERVER['REQUEST_METHOD'];

// Route mapping
$routes = [
    '/api/' => 'home',
    '/api/auth' => 'routes/auth.php',
    '/api/users' => 'routes/users.php',
    '/api/properties' => 'routes/properties.php'
];

try {
    // Kiểm tra route
    if ($request_uri === '/api/' || $request_uri === '/api' || $request_uri === '/') {
        // Home endpoint - kiểm tra server
        $query = "SELECT name FROM sqlite_master WHERE type='table'";
        $tables = $pdo->query($query)->fetchAll();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'API hoạt động tốt!',
            'tables' => array_column($tables, 'name'),
            'endpoints' => [
                'POST /api/auth?action=register or /auth?action=register' => 'Đăng ký',
                'POST /api/auth?action=login or /auth?action=login' => 'Đăng nhập',
                'POST /api/admin?action=create-property or /admin?action=create-property' => 'Tạo bất động sản',
                'GET /api/admin?action=all-properties or /admin?action=all-properties' => 'Lấy danh sách'
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($request_uri === '/api/auth' || $request_uri === '/auth' || strpos($request_uri, '/api/auth?') === 0 || strpos($request_uri, '/auth?') === 0) {
        // Route auth
        include 'routes/auth.php';
        
    } elseif ($request_uri === '/api/properties' || $request_uri === '/properties' || strpos($request_uri, '/api/properties') === 0 || strpos($request_uri, '/properties') === 0) {
        // Route properties (includes /api/properties/:id)
        include 'routes/properties.php';
        
    } elseif ($request_uri === '/api/admin' || $request_uri === '/admin' || strpos($request_uri, '/api/admin?') === 0 || strpos($request_uri, '/admin?') === 0) {
        // Route admin
        include 'routes/admin.php';
        
    } elseif (strpos($request_uri, '/uploads/') === 0) {
        // Serve uploaded files
        $filename = basename($request_uri);
        $filepath = __DIR__ . '/uploads/' . $filename;
        
        if (file_exists($filepath) && is_file($filepath)) {
            // Determine MIME type
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $mimes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp'
            ];
            
            $mime = $mimes[$ext] ?? 'application/octet-stream';
            header('Content-Type: ' . $mime);
            header('Cache-Control: public, max-age=3600');
            readfile($filepath);
            exit;
        } else {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'File not found'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
    } elseif ($request_uri === '/api/upload') {
        // Route upload hình ảnh
        include 'routes/upload.php';
        
    } elseif (isset($routes[$request_uri])) {
        // Route tồn tại - include file
        include $routes[$request_uri];
        
    } else {
        // Route không tồn tại
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Endpoint không tìm thấy',
            'path' => $request_uri
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
