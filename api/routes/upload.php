<?php
/**
 * FILE: routes/upload.php
 * Xử lý upload hình ảnh
 */

// Set JSON response header immediately
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Prevent any output before JSON
ob_start();

// Set error handler to capture errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi PHP: ' . $errstr . ' (dòng ' . $errline . ')',
        'errno' => $errno
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

// Set exception handler
set_exception_handler(function($e) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

require __DIR__ . '/../config.php';
require __DIR__ . '/../helpers.php';

// Clear any buffered output
ob_end_clean();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'ok'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Method không được hỗ trợ');
        }

        // Kiểm tra authentication
        $auth_result = checkAuth();
        if (!$auth_result) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bạn cần đăng nhập'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Kiểm tra file
        if (!isset($_FILES) || !isset($_FILES['image'])) {
            throw new Exception('Không tìm thấy file trong request');
        }

        if ($_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new Exception('Vui lòng chọn file hình ảnh');
        }

        $file = $_FILES['image'];
        
        // Kiểm tra upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Lỗi upload: ' . getUploadError($file['error']));
        }

        // Kiểm tra MIME type
        if (!function_exists('finfo_file')) {
            throw new Exception('Hàm finfo không available');
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            throw new Exception('Không thể mở finfo');
        }
        
        $mime = finfo_file($finfo, $file['tmp_name']);
        // Note: finfo_close() is deprecated in PHP 8.5+ and called automatically
        
        if (!$mime) {
            throw new Exception('Không thể xác định loại file');
        }
        
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowed_mimes)) {
            throw new Exception('Loại file không được hỗ trợ (' . $mime . '). Vui lòng upload JPG, PNG, GIF, WebP');
        }

        // Kiểm tra kích thước (max 5MB)
        $max_size = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $max_size) {
            throw new Exception('File quá lớn. Tối đa 5MB');
        }

        // Tạo folder uploads nếu chưa tồn tại
        $upload_dir = __DIR__ . '/../uploads';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('Không thể tạo thư mục uploads');
            }
        }

        // Generate tên file unique
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'img_' . time() . '_' . uniqid() . '.' . $ext;
        $filepath = $upload_dir . '/' . $filename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Không thể lưu file');
        }

        // Return absolute URL for accessing the image
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://") . $_SERVER['HTTP_HOST'];
        $file_url = $base_url . '/uploads/' . $filename;

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Upload hình ảnh thành công',
            'file_url' => $file_url,
            'file_path' => $filepath
        ], JSON_UNESCAPED_UNICODE);

    } catch (Exception $e) {
        throw $e;
    }
} catch (Exception $e) {
    ob_clean();
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

function getUploadError($code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File quá lớn (vượt qua php.ini)',
        UPLOAD_ERR_FORM_SIZE => 'File quá lớn (vượt qua form max size)',
        UPLOAD_ERR_PARTIAL => 'File chỉ được upload một phần',
        UPLOAD_ERR_NO_FILE => 'Không có file được chọn',
        UPLOAD_ERR_NO_TMP_DIR => 'Không tìm thấy thư mục tạm',
        UPLOAD_ERR_CANT_WRITE => 'Không thể ghi file',
        UPLOAD_ERR_EXTENSION => 'Upload bị chặn bởi extension'
    ];
    return $errors[$code] ?? 'Lỗi upload không xác định';
}
?>
