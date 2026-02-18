<?php
/**
 * FILE: helpers.php
 * MỤC ĐÍCH: Hàm helper dùng chung
 */

// Guard để không require nhiều lần
if (!function_exists('base64_url_encode')) {

/**
 * Base64 URL Safe Encoding
 */
function base64_url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Base64 URL Safe Decoding
 */
function base64_url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
}

/**
 * Verify JWT Token
 */
function verifyToken($token) {
    $secret = 'realstate-secret-key-2026';
    
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    
    $header64 = $parts[0];
    $payload64 = $parts[1];
    $signature = $parts[2];
    
    // Verify signature
    $expected_signature = base64_url_encode(
        hash_hmac('sha256', "$header64.$payload64", $secret, true)
    );
    
    if ($signature !== $expected_signature) {
        return null;
    }
    
    // Decode payload
    $payload = json_decode(base64_url_decode($payload64), true);
    
    // Check expiration
    if ($payload['exp'] < time()) {
        return null;
    }
    
    return $payload;
}

/**
 * Lấy token từ request header
 * Authorization: Bearer <token>
 */
function getTokenFromHeader() {
    // Try getallheaders first (works in Apache, Nginx with php-fpm via fallback)
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        // Fallback for some server configurations
        foreach ($_SERVER as $key => $value) {
            if (substr($key, 0, 5) === 'HTTP_') {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$header] = $value;
            }
        }
    }
    
    if (!isset($headers['Authorization'])) {
        return null;
    }
    
    $auth = $headers['Authorization'];
    if (preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
        return $matches[1];
    }
    
    return null;
}

/**
 * Kiểm tra người dùng đã login
 */
function checkAuth() {
    $token = getTokenFromHeader();
    if (!$token) {
        return null;
    }
    
    return verifyToken($token);
}

/**
 * Kiểm tra người dùng có role cần thiết
 */
function checkRole($required_role) {
    $token = getTokenFromHeader();
    if (!$token) {
        return false;
    }
    
    $decoded = verifyToken($token);
    if (!$decoded) {
        return false;
    }
    
    if (is_array($required_role)) {
        return in_array($decoded['role'] ?? 'user', $required_role);
    }
    
    return ($decoded['role'] ?? 'user') === $required_role;
}

} // Close if (!function_exists('base64_url_encode'))
