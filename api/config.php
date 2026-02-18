<?php
/**
 * FILE: config.php
 * MỤC ĐÍCH: Kết nối tới Database SQLite
 * 
 * SQLite là database NHỎ GỌỌN - đươc lưu trữ trong 1 file duy nhất
 * Không cần cài đặt MySQL phức tạp
 */

// 1. ĐỊNH NGHĨA ĐƯỜNG DẪN DATABASE
$db_path = __DIR__ . '/database.sqlite';
// __DIR__ = thư mục hiện tại (api/)
// database.sqlite = file database

// 2. SỬ DỤNG SQLITE DRIVER
// PDO = PHP Data Objects (cách kết nối database chuẩn)
try {
    $pdo = new PDO('sqlite:' . $db_path);
    // sqlite: = dùng driver SQLite
    // $db_path = đường dẫn file database
    
    // 3. CẤU HÌNH DATABASE
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // ERRMODE_EXCEPTION = hiển thị lỗi chi tiết (giúp debug)
    
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // FETCH_ASSOC = trả về dữ liệu dạng mảng key => value (dễ dùng nhất)
    
} catch (PDOException $e) {
    // Nếu kết nối không thành công, hiển thị lỗi
    die("❌ Lỗi kết nối database: " . $e->getMessage());
}

// 4. HÀNG HÀNG HÀNG: ECHOING EMPTY LINE
// Nếu bạn load file này và thấy trống, tức là kết nối thành công!
?>
