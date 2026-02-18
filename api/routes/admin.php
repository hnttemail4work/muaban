<?php
/**
 * FILE: routes/admin.php
 * MỤC ĐÍCH: API cho admin management
 */

require __DIR__ . '/../config.php';
require __DIR__ . '/../helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    // === KIỂM TRA ADMIN PERMISSION ===
    $auth = checkAuth();
    if (!$auth || ($auth['role'] ?? 'user') !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Chỉ Admin mới có thể truy cập'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $admin_id = $auth['user_id'];
    
    if ($method === 'GET' && $action === 'pending-properties') {
        // === LẤY DANH SÁCH BÀI CHƯA DUYỆT ===
        $query = "SELECT p.*, u.name as user_name, u.email as user_email 
                  FROM properties p
                  JOIN users u ON p.user_id = u.id
                  WHERE p.approval_status = 'pending'
                  ORDER BY p.created_at ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $properties,
            'count' => count($properties)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'GET' && $action === 'all-properties') {
        // === LẤY DANH SÁCH TẤT CẢ BÀI ===
        $approval_status = $_GET['status'] ?? '';
        
        $query = "SELECT p.*, u.name as user_name, u.email as user_email,
                         a.name as approved_by_name
                  FROM properties p
                  JOIN users u ON p.user_id = u.id
                  LEFT JOIN users a ON p.approved_by = a.id
                  WHERE 1=1";
        
        $params = [];
        if ($approval_status) {
            $query .= " AND p.approval_status = ?";
            $params[] = $approval_status;
        }
        
        $query .= " ORDER BY p.created_at DESC LIMIT 100";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $properties,
            'count' => count($properties)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'GET' && $action === 'get-property') {
        // === LẤY CHI TIẾT BẤT ĐỘNG SẢN ===
        $property_id = $_GET['property_id'] ?? null;
        
        if (!$property_id) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'error' => 'property_id không được để trống'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        $query = "SELECT p.*, u.name as user_name, u.email as user_email,
                         a.name as approved_by_name
                  FROM properties p
                  JOIN users u ON p.user_id = u.id
                  LEFT JOIN users a ON p.approved_by = a.id
                  WHERE p.id = ?";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$property_id]);
        $property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$property) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'error' => 'Bất động sản không tồn tại'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Map approval_status to status field for consistency
        $property['status'] = $property['approval_status'] ?? 'pending';
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $property
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'GET' && $action === 'admin-logs') {
        // === LẤY DANH SÁCH HOẠT ĐỘNG ADMIN (PHÂN TRANG) ===
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = (int)($_GET['limit'] ?? 10);
        $limit = min(50, max(1, $limit));
        $offset = ($page - 1) * $limit;

        $countQuery = "SELECT COUNT(*) FROM admin_logs";
        $total = (int)$pdo->query($countQuery)->fetchColumn();

        $query = "SELECT l.*, a.name as admin_name, u.name as user_name, p.title as property_title
                  FROM admin_logs l
                  LEFT JOIN users a ON l.admin_id = a.id
                  LEFT JOIN users u ON l.user_id = u.id
                  LEFT JOIN properties p ON l.property_id = p.id
                  ORDER BY l.created_at DESC
                  LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($query);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $logs,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int)ceil($total / $limit)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'POST' && $action === 'approve') {
        // === DUYỆT BÀI ĐĂNG ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['property_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'property_id không được để trống'
            ]);
            exit;
        }
        
        $property_id = $data['property_id'];
        
        // Update property
        $query = "UPDATE properties 
                  SET approval_status = 'approved', approved_by = ?, approved_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ?";
        
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([$admin_id, $property_id]);
        
        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }
        
        // Log admin action
        $log_query = "INSERT INTO admin_logs (admin_id, action, property_id, reason) 
                      VALUES (?, 'approve', ?, ?)";
        $log_stmt = $pdo->prepare($log_query);
        $log_stmt->execute([$admin_id, $property_id, $data['reason'] ?? 'Approved']);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Duyệt bài đăng thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'POST' && $action === 'reject') {
        // === TỪ CHỐI BÀI ĐĂNG ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['property_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'property_id không được để trống'
            ]);
            exit;
        }
        
        $property_id = $data['property_id'];
        $reason = $data['reason'] ?? 'Không nêu lý do';
        
        // Update property
        $query = "UPDATE properties 
                  SET approval_status = 'rejected', approved_by = ?, approved_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ?";
        
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([$admin_id, $property_id]);
        
        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }
        
        // Log admin action
        $log_query = "INSERT INTO admin_logs (admin_id, action, property_id, reason) 
                      VALUES (?, 'reject', ?, ?)";
        $log_stmt = $pdo->prepare($log_query);
        $log_stmt->execute([$admin_id, $property_id, $reason]);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Từ chối bài đăng thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'GET' && $action === 'pending-users') {
        // === DANH SÁCH USER CHỜ DUYỆT ===
        $query = "SELECT id, name, email, phone, role, approval_status, created_at 
                  FROM users 
                  WHERE approval_status = 'pending'
                  ORDER BY created_at ASC";

        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $users,
            'count' => count($users)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'POST' && $action === 'approve-user') {
        // === DUYỆT TÀI KHOẢN ===
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['user_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'user_id không được để trống'
            ]);
            exit;
        }

        $user_id = $data['user_id'];

        $query = "UPDATE users 
                  SET approval_status = 'approved', approved_by = ?, approved_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ?";

        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([$admin_id, $user_id]);

        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }

        // Log admin action
        $log_query = "INSERT INTO admin_logs (admin_id, action, user_id, reason) 
                      VALUES (?, 'approve-user', ?, ?)";
        $log_stmt = $pdo->prepare($log_query);
        $log_stmt->execute([$admin_id, $user_id, $data['reason'] ?? 'Approved user']);

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Duyệt tài khoản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'POST' && $action === 'reject-user') {
        // === TỪ CHỐI TÀI KHOẢN ===
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['user_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'user_id không được để trống'
            ]);
            exit;
        }

        $user_id = $data['user_id'];
        $reason = $data['reason'] ?? 'Không nêu lý do';

        $query = "UPDATE users 
                  SET approval_status = 'rejected', approved_by = ?, approved_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                  WHERE id = ?";

        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([$admin_id, $user_id]);

        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }

        // Log admin action
        $log_query = "INSERT INTO admin_logs (admin_id, action, user_id, reason) 
                      VALUES (?, 'reject-user', ?, ?)";
        $log_stmt = $pdo->prepare($log_query);
        $log_stmt->execute([$admin_id, $user_id, $reason]);

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Từ chối tài khoản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'POST' && $action === 'create-user') {
        // === ADMIN TẠO TÀI KHOẢN ===
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data['name'] || !$data['email'] || !$data['password']) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'name, email, password không được để trống'
            ]);
            exit;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Email không hợp lệ'
            ]);
            exit;
        }

        $role = $data['role'] ?? 'user';
        if (!in_array($role, ['user', 'saler', 'admin'])) {
            $role = 'user';
        }

        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Email đã tồn tại'
            ]);
            exit;
        }

        $query = "INSERT INTO users (name, email, password, phone, role, approval_status, approved_by, approved_at) 
                  VALUES (?, ?, ?, ?, ?, 'approved', ?, CURRENT_TIMESTAMP)";
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([
            $data['name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['phone'] ?? null,
            $role,
            $admin_id
        ]);

        if (!$result) {
            throw new Exception('Lỗi tạo user');
        }

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Tạo tài khoản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'DELETE' && $action === 'delete-user') {
        // === XÓA TÀI KHOẢN ===
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['user_id'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'user_id không được để trống'
            ]);
            exit;
        }

        $user_id = $data['user_id'];

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $result = $stmt->execute([$user_id]);

        if (!$result) {
            throw new Exception('Lỗi xóa user');
        }

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Xóa tài khoản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } elseif ($method === 'GET' && $action === 'users') {
        // === DANH SÁCH NGƯỜI DÙNG ===
        $role = $_GET['role'] ?? '';
        
        $query = "SELECT id, name, email, phone, role, approval_status, approved_by, approved_at, created_at FROM users WHERE 1=1";
        $params = [];
        
        if ($role) {
            $query .= " AND role = ?";
            $params[] = $role;
        }
        
        $query .= " ORDER BY created_at DESC LIMIT 100";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $users,
            'count' => count($users)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'PUT' && $action === 'change-role') {
        // === THAY ĐỔI VAI TRÒ NGƯỜI DÙNG ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['user_id']) || !isset($data['role'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'user_id và role không được để trống'
            ]);
            exit;
        }
        
        if (!in_array($data['role'], ['user', 'saler', 'admin'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Vai trò không hợp lệ'
            ]);
            exit;
        }
        
        $query = "UPDATE users SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([$data['role'], $data['user_id']]);
        
        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Thay đổi vai trò thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'PUT' && $action === 'change-password') {
        // === ĐỔI MẬT KHẨU ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['user_id'] || !$data['new_password']) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'user_id và new_password không được để trống'
            ]);
            exit;
        }
        
        // Validate mật khẩu mới
        if (strlen($data['new_password']) < 6) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Mật khẩu phải tối thiểu 6 ký tự'
            ]);
            exit;
        }
        
        $query = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $result = $stmt->execute([
            password_hash($data['new_password'], PASSWORD_BCRYPT),
            $data['user_id']
        ]);
        
        if (!$result) {
            throw new Exception('Lỗi cập nhật database');
        }
        
        // Log vào admin_logs
        $logQuery = "INSERT INTO admin_logs (admin_id, user_id, action, reason) VALUES (?, ?, ?, ?)";
        $logStmt = $pdo->prepare($logQuery);
        $logStmt->execute([
            $admin_id,
            $data['user_id'],
            'change-password',
            'Reset mật khẩu bởi admin'
        ]);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Đổi mật khẩu thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'POST' && $action === 'create-property') {
        // === TẠO BẤT ĐỘNG SẢN ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['title'] || !$data['price'] || !$data['location'] || !$data['user_id']) {
            throw new Exception('title, price, location, user_id không được để trống');
        }
        
        $query = "INSERT INTO properties (user_id, title, description, price, location, area, length, width, land_type, legal_status, term, frontage, image_url, approval_status)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $data['user_id'],
            $data['title'],
            $data['description'] ?? null,
            (float)$data['price'],
            $data['location'],
            $data['area'] ?? null,
            $data['length'] ?? null,
            $data['width'] ?? null,
            $data['land_type'] ?? null,
            $data['legal_status'] ?? null,
            $data['term'] ?? null,
            $data['frontage'] ?? null,
            $data['image_url'] ?? null,
            'pending' // Mặc định chờ duyệt
        ]);
        
        $propertyId = $pdo->lastInsertId();

        $logQuery = "INSERT INTO admin_logs (admin_id, action, property_id, reason) VALUES (?, ?, ?, ?)";
        $logStmt = $pdo->prepare($logQuery);
        $logStmt->execute([
            $admin_id,
            'create-property',
            $propertyId,
            'Admin tao bai'
        ]);
        
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Tạo bất động sản thành công',
            'property_id' => $propertyId
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'PUT' && $action === 'update-property') {
        // === CẬP NHẬT BẤT ĐỘNG SẢN ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['property_id']) {
            throw new Exception('property_id không được để trống');
        }
        
        $updates = [];
        $params = [];
        
        if (array_key_exists('title', $data)) { $updates[] = "title = ?"; $params[] = $data['title']; }
        if (array_key_exists('description', $data)) { $updates[] = "description = ?"; $params[] = $data['description']; }
        if (array_key_exists('price', $data)) { $updates[] = "price = ?"; $params[] = (float)$data['price']; }
        if (array_key_exists('location', $data)) { $updates[] = "location = ?"; $params[] = $data['location']; }
        if (array_key_exists('area', $data)) { $updates[] = "area = ?"; $params[] = (float)$data['area']; }
        if (array_key_exists('length', $data)) { $updates[] = "length = ?"; $params[] = (float)$data['length']; }
        if (array_key_exists('width', $data)) { $updates[] = "width = ?"; $params[] = (float)$data['width']; }
        if (array_key_exists('land_type', $data)) { $updates[] = "land_type = ?"; $params[] = $data['land_type']; }
        if (array_key_exists('legal_status', $data)) { $updates[] = "legal_status = ?"; $params[] = $data['legal_status']; }
        if (array_key_exists('term', $data)) { $updates[] = "term = ?"; $params[] = $data['term']; }
        if (array_key_exists('frontage', $data)) { $updates[] = "frontage = ?"; $params[] = (float)$data['frontage']; }
        if (array_key_exists('image_url', $data)) { $updates[] = "image_url = ?"; $params[] = $data['image_url']; }
        
        $updates[] = "updated_at = CURRENT_TIMESTAMP";
        $params[] = $data['property_id'];
        
        $query = "UPDATE properties SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        $logQuery = "INSERT INTO admin_logs (admin_id, action, property_id, reason) VALUES (?, ?, ?, ?)";
        $logStmt = $pdo->prepare($logQuery);
        $logStmt->execute([
            $admin_id,
            'update-property',
            $data['property_id'],
            'Admin cap nhat'
        ]);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Cập nhật bất động sản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'DELETE' && $action === 'delete-property') {
        // === XÓA BẤT ĐỘNG SẢN ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['property_id']) {
            throw new Exception('property_id không được để trống');
        }
        
        $query = "DELETE FROM properties WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$data['property_id']]);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Xóa bất động sản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'POST' && $action === 'create-account') {
        // === TẠO TÀI KHOẢN USER/SALER ===
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data['name'] || !$data['email'] || !$data['password'] || !$data['role']) {
            throw new Exception('name, email, password, role không được để trống');
        }
        
        // Kiểm tra email tồn tại
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            throw new Exception('Email đã tồn tại');
        }
        
        if (!in_array($data['role'], ['user', 'saler'])) {
            throw new Exception('Role chỉ có thể là user hoặc saler');
        }
        
        $query = "INSERT INTO users (name, email, password, phone, role, approval_status, approved_at)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $data['name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['phone'] ?? null,
            $data['role'],
            'approved',
            date('Y-m-d H:i:s')
        ]);
        
        $userId = $pdo->lastInsertId();
        
        // Log hành động
        $logQuery = "INSERT INTO admin_logs (admin_id, user_id, action) VALUES (?, ?, ?)";
        $logStmt = $pdo->prepare($logQuery);
        $logStmt->execute([$admin_id, $userId, 'create-account']);
        
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Tạo tài khoản thành công',
            'user_id' => $userId
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } else {
        throw new Exception('Action không hợp lệ');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
