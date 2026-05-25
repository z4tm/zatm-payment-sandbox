<?php
$host = 'localhost';
$dbname = 'your';  // phpMyAdminde oluşturacağın DB adı
$username = 'your';   // DB kullanıcı adın
$password = 'your';  // DB şifren

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database Connection Error']);
    exit;
}
?>