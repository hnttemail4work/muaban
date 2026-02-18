<?php
/**
 * FILE: routes/properties.php
 * Quản lý bất động sản (sản phẩm)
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
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', $path);
$property_id = end($parts) === 'properties' ? null : end($parts);

try {
    if ($method === 'GET') {
        if ($property_id && is_numeric($property_id)) {
            // === LẤY CHI TIẾT BẤT ĐỘNG SẢN ===
            $query = "SELECT * FROM properties WHERE id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$property_id]);
            $property = $stmt->fetch();
            
            if ($property) {
                http_response_code(200);
                echo json_encode([
                    'status' => 'success',
                    'data' => $property
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Bất động sản không tìm thấy'
                ]);
            }
        } else {
            // === DANH SÁCH TẤT CẢ BẤT ĐỘNG SẢN + FILTER ===
            
            $conditions = [];
            $params = [];
            
            // 1. Filter by search (title/name)
            if (!empty($_GET['search'])) {
                $search = '%' . $_GET['search'] . '%';
                $conditions[] = "(title LIKE ? OR description LIKE ?)";
                $params[] = $search;
                $params[] = $search;
            }
            
            // 2. Filter by price range
            if (!empty($_GET['price_min'])) {
                $conditions[] = "price >= ?";
                $params[] = (float)$_GET['price_min'];
            }
            
            if (!empty($_GET['price_max'])) {
                $conditions[] = "price <= ?";
                $params[] = (float)$_GET['price_max'];
            }
            
            // 3. Filter by location (province/city)
            if (!empty($_GET['location'])) {
                $location = '%' . $_GET['location'] . '%';
                $conditions[] = "location LIKE ?";
                $params[] = $location;
            }
            
            // 4. Filter by area range
            if (!empty($_GET['area_min'])) {
                $conditions[] = "area >= ?";
                $params[] = (float)$_GET['area_min'];
            }
            
            if (!empty($_GET['area_max'])) {
                $conditions[] = "area <= ?";
                $params[] = (float)$_GET['area_max'];
            }
            
            // 5. Filter by status
            if (!empty($_GET['status'])) {
                $conditions[] = "status = ?";
                $params[] = $_GET['status'];
            }
            
            // Build query
            $query = "SELECT * FROM properties";
            if (!empty($conditions)) {
                $query .= " WHERE " . implode(" AND ", $conditions);
            }
            $query .= " ORDER BY created_at DESC";
            
            // Execute
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetchAll();
            
            http_response_code(200);
            echo json_encode([
                'status' => 'success',
                'data' => $result,
                'count' => count($result),
                'filters' => [
                    'search' => $_GET['search'] ?? null,
                    'price_min' => $_GET['price_min'] ?? null,
                    'price_max' => $_GET['price_max'] ?? null,
                    'location' => $_GET['location'] ?? null,
                    'area_min' => $_GET['area_min'] ?? null,
                    'area_max' => $_GET['area_max'] ?? null,
                    'status' => $_GET['status'] ?? null
                ]
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        
    } elseif ($method === 'POST') {
        // === TẠO BẤT ĐỘNG SẢN MỚI ===
        
        // Kiểm tra authentication
        $auth = checkAuth();
        if (!$auth) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bạn cần đăng nhập để tạo bất động sản'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Chỉ cho phép saler và admin tạo
        $role = $auth['role'] ?? 'user';
        if (!in_array($role, ['saler', 'admin'])) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Chỉ Saler và Admin mới có thể tạo bài đăng'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validation
        if (!$data || !isset($data['title']) || !isset($data['price']) || !isset($data['location'])) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Thiếu thông tin bắt buộc: title, price, location'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Get user ID from token
        $token = getTokenFromHeader();
        $decoded = verifyToken($token);
        $user_id = $decoded['user_id'];
        
        try {
            // Insert into database
            // Admin posts are auto-approved, saler posts go to pending
            $approval_status = ($role === 'admin') ? 'approved' : 'pending';
            $approved_by = ($role === 'admin') ? $user_id : null;
            $approved_at = ($role === 'admin') ? date('Y-m-d H:i:s') : null;
            
            $query = "INSERT INTO properties (user_id, title, description, price, location, area, bedrooms, bathrooms, land_type, legal_status, term, frontage, land_shape, image_url, status, approval_status, approved_by, approved_at, created_at, updated_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
            
            $stmt = $pdo->prepare($query);
            $params = [
                (int)$user_id,
                $data['title'] ?? '',
                $data['description'] ?? '',
                (float)($data['price'] ?? 0),
                $data['location'] ?? '',
                (float)($data['area'] ?? 0),
                (int)($data['bedrooms'] ?? 0),
                (int)($data['bathrooms'] ?? 0),
                $data['land_type'] ?? null,
                $data['legal_status'] ?? null,
                $data['term'] ?? null,
                (float)($data['frontage'] ?? 0),
                $data['land_shape'] ?? null,
                $data['image_url'] ?? '',
                $data['status'] ?? 'active',
                $approval_status,
                $approved_by,
                $approved_at
            ];
            
            $result = $stmt->execute($params);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception('Execute failed: ' . (isset($errorInfo[2]) ? $errorInfo[2] : 'Unknown error'));
            }
            
            $property_id = $pdo->lastInsertId();
            
            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'message' => $approval_status === 'pending' ? '✅ Bài đăng đã được tạo, chờ duyệt' : '✅ Tạo bất động sản thành công',
                'property_id' => (int)$property_id,
                'approval_status' => $approval_status
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (Exception $ex) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Lỗi khi tạo: ' . $ex->getMessage()
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        
    } elseif ($method === 'PUT') {
        // === CẬP NHẬT BẤT ĐỘNG SẢN ===
        
        if (!$property_id || !is_numeric($property_id)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'ID bất động sản không hợp lệ'
            ]);
            exit;
        }
        
        // Kiểm tra authentication
        if (!checkAuth()) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bạn cần đăng nhập để cập nhật'
            ]);
            exit;
        }
        
        // Check ownership and approval status
        $token = getTokenFromHeader();
        $decoded = verifyToken($token);
        $user_id = $decoded['user_id'];
        $role = $decoded['role'] ?? 'user';
        
        $query = "SELECT user_id, approval_status FROM properties WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$property_id]);
        $property = $stmt->fetch();
        
        if (!$property) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bất động sản không tìm thấy'
            ]);
            exit;
        }
        
        // Chỉ owner hoặc admin mới được edit
        if ($property['user_id'] != $user_id && $role !== 'admin') {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bạn không có quyền cập nhật bất động sản này'
            ]);
            exit;
        }
        
        // Saler không được edit bài đã được duyệt
        if ($role === 'saler' && $property['approval_status'] === 'approved') {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Không thể chỉnh sửa bà đăng đã được duyệt'
            ]);
            exit;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Update
        $updateFields = [];
        $values = [];
        
        foreach (['title', 'description', 'price', 'location', 'area', 'bedrooms', 'bathrooms', 'land_type', 'legal_status', 'term', 'frontage', 'land_shape', 'image_url', 'status'] as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Không có dữ liệu cập nhật'
            ]);
            exit;
        }
        
        $updateFields[] = "updated_at = CURRENT_TIMESTAMP";
        $values[] = $property_id;
        
        $query = "UPDATE properties SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($values);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Cập nhật bất động sản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($method === 'DELETE') {
        // === XÓA BẤT ĐỘNG SẢN ===
        
        if (!$property_id || !is_numeric($property_id)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'ID bất động sản không hợp lệ'
            ]);
            exit;
        }
        
        // Kiểm tra authentication
        if (!checkAuth()) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bạn cần đăng nhập để xóa'
            ]);
            exit;
        }
        
        // Check ownership and role
        $token = getTokenFromHeader();
        $decoded = verifyToken($token);
        $user_id = $decoded['user_id'];
        $role = $decoded['role'] ?? 'user';
        
        // Chỉ admin mới được xóa
        if ($role !== 'admin') {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Chỉ Admin mới có thể xóa bài đăng'
            ]);
            exit;
        }
        
        $query = "SELECT id FROM properties WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$property_id]);
        $property = $stmt->fetch();
        
        if (!$property) {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Bất động sản không tìm thấy'
            ]);
            exit;
        }
        
        // Delete
        $query = "DELETE FROM properties WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$property_id]);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => '✅ Xóa bất động sản thành công'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(405);
        echo json_encode([
            'status' => 'error',
            'message' => 'Phương thức không được hỗ trợ'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi: ' . $e->getMessage(),
        'error_code' => get_class($e)
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi: ' . $e->getMessage(),
        'error_code' => get_class($e)
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
