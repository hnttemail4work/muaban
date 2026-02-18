<?php
/**
 * FILE: setup/init-database.php
 * MỤC ĐÍCH: Tạo database và các bảng (tables)
 * 
 * KHÁI NIỆM:
 * - Database = kho lưu trữ
 * - Table = bảng (như Excel)
 * - Column = cột (Title, Price, Location...)
 * - Row = hàng (1 căn nhà, 1 bất động sản)
 */

require __DIR__ . '/../config.php';

try {
    // ============================================
    // 1. TẠO BẢNG "users" - LƯU THÔNG TIN NGƯỜI DÙNG
    // ============================================
    // SQL = Structured Query Language (ngôn ngữ câu lệnh database)
    
    $sql_users = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        -- id = định danh duy nhất, tự động tăng (1,2,3...)
        
        name TEXT NOT NULL,
        -- name = tên người dùng, không được bỏ trống (NOT NULL)
        
        email TEXT UNIQUE NOT NULL,
        -- email = email, phải duy nhất (UNIQUE), không được bỏ trống
        
        password TEXT NOT NULL,
        -- password = mật khẩu
        
        phone TEXT,
        -- phone = điện thoại, có thể bỏ trống
        
        role TEXT DEFAULT 'user',
        -- role = vai trò (user/saler/admin)

        approval_status TEXT DEFAULT 'pending',
        -- approval_status = trạng thái duyệt tài khoản (pending/approved/rejected)

        approved_by INTEGER,
        -- approved_by = admin user_id đã duyệt tài khoản

        approved_at DATETIME,
        -- approved_at = thời gian được duyệt
        
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        -- created_at = ngày tạo, tự động ghi thời gian hiện tại

        FOREIGN KEY (approved_by) REFERENCES users(id)
    )";
    
    $pdo->exec($sql_users);
    echo "✅ Bảng 'users' tạo thành công!\n";
    
    
    // ============================================
    // 2. TẠO BẢNG "properties" - LƯU THÔNG TIN BẤT ĐỘNG SẢN
    // ============================================
    
    $sql_properties = "CREATE TABLE IF NOT EXISTS properties (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        
        user_id INTEGER NOT NULL,
        -- user_id = người sở hữu bất động sản (liên kết với bảng users)
        
        title TEXT NOT NULL,
        -- title = tên/tiêu đề bất động sản
        
        description TEXT,
        -- description = mô tả chi tiết
        
        price REAL NOT NULL,
        -- price = giá, kiểu REAL (số thực: 1.5 triệu, 2.3 tỷ...)
        
        location TEXT NOT NULL,
        -- location = địa chỉ
        
        area REAL,
        -- area = diện tích (m²)
        
        bedrooms INTEGER,
        -- bedrooms = số phòng ngủ
        
        bathrooms INTEGER,
        -- bathrooms = số phòng tắm
        
        land_type TEXT,
        -- land_type = loại đất (Dân cư, Thương mại, Công nghiệp...)
        
        legal_status TEXT,
        -- legal_status = pháp lý sổ đỏ (Sổ đỏ, Sổ hồng, Giấy phép...)
        
        term TEXT,
        -- term = hạn sử dụng (Vĩnh viễn, 70 năm, 50 năm...)
        
        frontage REAL,
        -- frontage = mặt tiền (mét)
        
        land_shape TEXT,
        -- land_shape = hình dáng đất (Vuông, Chữ nhật, Hình chữ L...)
        
        image_url TEXT,
        -- image_url = đường dẫn ảnh
        
        status TEXT DEFAULT 'active',
        -- status = trạng thái (active/sold/pending/rented)
        
        approval_status TEXT DEFAULT 'pending',
        -- approval_status = trạng thái duyệt (pending/approved/rejected)
        
        approved_by INTEGER,
        -- approved_by = admin user_id đã duyệt bài
        
        approved_at DATETIME,
        -- approved_at = thời gian được duyệt
        
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (approved_by) REFERENCES users(id)
        -- FOREIGN KEY = liên kết với bảng users, nếu xóa user thì xóa properties
    )";
    
    $pdo->exec($sql_properties);
    echo "✅ Bảng 'properties' tạo thành công!\n";
    
    
    // ============================================
    // 3. TẠO BẢNG "admin_logs" - GHI NHÂN HOẠT ĐỘNG ADMIN
    // ============================================
    
    $sql_logs = "CREATE TABLE IF NOT EXISTS admin_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        admin_id INTEGER NOT NULL,
        action TEXT NOT NULL,
        property_id INTEGER,
        user_id INTEGER,
        reason TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES users(id),
        FOREIGN KEY (property_id) REFERENCES properties(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";
    
    $pdo->exec($sql_logs);
    echo "✅ Bảng 'admin_logs' tạo thành công!\\n";
    
    // ============================================
    // 4. TẠO ADMIN TÀI KHOẢN MẶC ĐỊNH
    // ============================================
    
    // Kiểm tra đã có admin chưa
    $adminCheck = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")->fetch();
    
    if (($adminCheck['total'] ?? 0) == 0) {
        $adminPassword = password_hash('admin', PASSWORD_BCRYPT); // Password: admin
        
        $adminInsert = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, approval_status, approved_at) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $adminInsert->execute([
            'Administrator',           // name
            'admin@realstate.local',   // email
            $adminPassword,            // password: admin
            '+84901234567',            // phone
            'admin',                   // role
            'approved',                // approval_status (auto-approved)
            date('Y-m-d H:i:s')       // approved_at
        ]);
        
        echo "✅ Tạo tài khoản Admin mặc định:\n";
        echo "   📧 Email: admin@realstate.local\n";
        echo "   🔑 Password: admin\n";
        echo "   ⚠️  VUI LÒNG ĐỔI MẬT KHẨU SAU KHI ĐĂNG NHẬP!\n";
    }
    
    echo "\n✅ DATABASE KHỞI TẠO XONG! Bây giờ có thể sử dụng.\n";
    
} catch (Exception $e) {
    die("❌ Lỗi: " . $e->getMessage());
}
?>
