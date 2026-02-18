<?php
require 'api/config.php';

// Lấy tất cả admin accounts
$query = "SELECT id, name, email, role, approval_status, password FROM users WHERE role='admin' LIMIT 5";
$stmt = $pdo->prepare($query);
$stmt->execute();
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($admins) === 0) {
    echo "❌ Không tìm thấy admin account nào!\n";
    echo "Tạo admin account mới...\n\n";
    
    // Create default admin
    $name = 'Admin Test';
    $email = 'admin@test.com';
    $password = password_hash('admin123', PASSWORD_BCRYPT);
    
    $insert = "INSERT INTO users (name, email, password, role, approval_status) 
               VALUES (?, ?, ?, 'admin', 'approved')";
    $stmt = $pdo->prepare($insert);
    $stmt->execute([$name, $email, $password]);
    
    echo "✅ Admin account tạo thành công!\n\n";
    echo "📧 Email: $email\n";
    echo "🔑 Password: admin123\n";
} else {
    echo "✅ Tìm thấy " . count($admins) . " admin account(s):\n\n";
    foreach ($admins as $admin) {
        echo "ID: {$admin['id']}\n";
        echo "Tên: {$admin['name']}\n";
        echo "Email: {$admin['email']}\n";
        echo "Trạng thái: {$admin['approval_status']}\n";
        echo "---\n";
    }
}
?>
