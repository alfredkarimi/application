<?php
// Update these values to match your MySQL database credentials.
$host = 'localhost';
$dbname = 'mukure_bursary';
$username = 'root';
$password = '';

// Admin login for admin.php. Change the username and replace the password hash before going live.
// Default password for this starter hash is: Admin@12345
const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD_HASH = '$2y$12$8Gb.HpgzlWUvRVNOYBCbRu6evck.mwWy1d4a2vxnGXtnD.doilqFC';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unable to connect to the application database. Please contact the administrator.']);
    exit;
}
