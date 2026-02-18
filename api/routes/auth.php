<?php
/**
 * FILE: routes/auth.php
 * MỤC ĐÍCH: API Authentication - Register, Login, Logout
 */

// Xác định base path để require
if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__ . '/..');
}

require BASE_PATH . '/config.php';
require BASE_PATH . '/helpers.php';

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

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'POST' && $action === 'register') {
        // === ĐĂNG KÝ NGƯỜI DÙNG MỚI ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate dữ liệu
        if (!$data['name'] || !$data['email'] || !$data['password']) {
            throw new Exception('Name, email, password không được để trống');
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email không hợp lệ');
        }
        
        // Validate password strength (tối thiểu 6 ký tự)
        if (strlen($data['password']) < 6) {
            throw new Exception('Password phải tối thiểu 6 ký tự');
        }
        
        // Kiểm tra email đã tồn tại
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            throw new Exception('Email đã được đăng ký');
        }
        
        // Thêm user mới
        $query = "INSERT INTO users (name, email, password, phone, role, approval_status, approved_by, approved_at) 
                  VALUES (:name, :email, :password, :phone, :role, :approval_status, :approved_by, :approved_at)";
        
        $stmt = $pdo->prepare($query);

        // Mặc định đăng ký là user
        $role = $data['role'] ?? 'user';
        $approval_status = 'approved'; // User/Saler auto-approved
        $approved_by = null;
        $approved_at = date('Y-m-d H:i:s');

        // Bootstrap: nếu chưa có admin nào, cho phép tạo admin đầu tiên
        if ($role === 'admin') {
            $adminCheck = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")->fetch();
            if (($adminCheck['total'] ?? 0) == 0) {
                $role = 'admin';
                $approval_status = 'approved';
                $approved_at = date('Y-m-d H:i:s');
            }
        }
        
        $stmt->execute([
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':phone' => $data['phone'] ?? null,
            ':role' => $role,
            ':approval_status' => $approval_status,
            ':approved_by' => $approved_by,
            ':approved_at' => $approved_at
        ]);
        
        $user_id = $pdo->lastInsertId();
        
        // Tạo token (JWT đơn giản)
        $token = generateToken($user_id, $data['email'], $role);
        
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Đăng ký thành công',
            'token' => $token,
            'user' => [
                'id' => $user_id,
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $role
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        
    } elseif ($method === 'POST' && $action === 'admin-login') {
        // === ĐĂNG NHẬP ADMIN ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['email'] || !$data['password']) {
            throw new Exception('Email và password không được để trống');
        }
        
        // Tìm user
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, approval_status FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('Email hoặc password không chính xác');
        }
        
        // Kiểm tra password
        if (!password_verify($data['password'], $user['password'])) {
            throw new Exception('Email hoặc password không chính xác');
        }
        
        if (($user['approval_status'] ?? 'pending') !== 'approved') {
            throw new Exception('Tài khoản đang chờ admin duyệt');
        }
        
        if (($user['role'] ?? 'user') !== 'admin') {
            throw new Exception('Chỉ tài khoản admin mới được đăng nhập trang này');
        }

        // Tạo token
        $token = generateToken($user['id'], $user['email'], $user['role']);
        
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Đăng nhập admin thành công',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'POST' && $action === 'login') {
        // === ĐĂNG NHẬP ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['email'] || !$data['password']) {
            throw new Exception('Email và password không được để trống');
        }
        
        // Tìm user
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, approval_status FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('Email hoặc password không chính xác');
        }
        
        // Kiểm tra password
        if (!password_verify($data['password'], $user['password'])) {
            throw new Exception('Email hoặc password không chính xác');
        }
        
        // Check approval status
        if (($user['approval_status'] ?? 'pending') !== 'approved') {
            throw new Exception('Tài khoản đang chờ admin duyệt');
        }

        // Tạo token
        $token = generateToken($user['id'], $user['email'], $user['role']);
        
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Đăng nhập thành công',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        
    } elseif ($method === 'POST' && $action === 'logout') {
        // === ĐĂNG XUẤT ===
        // Token có thể gửi lên và xóa từ database nếu muốn
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Đăng xuất thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        
    } else {
        throw new Exception('Action không hợp lệ. Dùng: register, login, logout');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * Tạo JWT Token (đơn giản)
 * Format: base64(header).base64(payload).signature
 */
function generateToken($user_id, $email, $role = 'user') {
    $secret = 'realstate-secret-key-2026'; // Thay đổi trong production!
    
    // Header
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    
    // Payload
    $payload = json_encode([
        'user_id' => $user_id,
        'email' => $email,
        'role' => $role,
        'iat' => time(),
        'exp' => time() + (7 * 24 * 60 * 60) // Hết hạn sau 7 ngày
    ]);
    
    // Encode
    $header64 = base64_url_encode($header);
    $payload64 = base64_url_encode($payload);
    
    // Signature
    $signature = base64_url_encode(
        hash_hmac('sha256', "$header64.$payload64", $secret, true)
    );
    
    return "$header64.$payload64.$signature";
}

?>
