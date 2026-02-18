<?php
require 'api/config.php';

// Tạo admin test account
$name = 'Admin Test';
$email = 'admin@test.com';
$password = password_hash('admin123', PASSWORD_BCRYPT);

try {
    $insert = "INSERT INTO users (name, email, password, role, approval_status) 
               VALUES (?, ?, ?, 'admin', 'approved')";
    $stmt = $pdo->prepare($insert);
    $stmt->execute([$name, $email, $password]);
    
    echo "✅ Tài khoản admin test đã tạo thành công!\n\n";
    echo "================================\n";
    echo "📧 Email: admin@test.com\n";
    echo "🔑 Password: admin123\n";
    echo "================================\n\n";
    echo "Hãy đăng nhập tại: http://localhost:3000/login.html\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
        echo "⚠️  Tài khoản admin@test.com đã tồn tại!\n\n";
        echo "================================\n";
        echo "📧 Email: admin@test.com\n";
        echo "🔑 Password: admin123\n";
        echo "================================\n\n";
    } else {
        echo "❌ Lỗi: " . $e->getMessage() . "\n";
    }
}
?>
