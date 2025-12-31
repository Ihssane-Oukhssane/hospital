<?php
// config.php - Database configuration and utilities

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection
function getDB() {
    $host = 'localhost';
    $dbname = 'hospital_db';
    $username = 'root';
    $password = '';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed']);
        exit();
    }
}

// Send JSON response
function sendJson($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

// Authenticate user from Bearer token
function authenticate() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    
    if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        sendJson(['error' => 'Unauthorized - No token provided'], 401);
    }
    
    $token = $matches[1];
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT u.*, r.name as role_name 
        FROM sessions s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN roles r ON u.role_id = r.id
        WHERE s.session_token = ? 
        AND s.expires_at > NOW() 
        AND s.revoked_at IS NULL
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        sendJson(['error' => 'Unauthorized - Invalid or expired token'], 401);
    }
    
    return $user;
}

// Check if user has required role
function hasRole($user, $requiredRole) {
    return $user['role_name'] === $requiredRole;
}

// Check if user has required permission
function hasPermission($userId, $permissionName) {
    $pdo = getDB();
    
    // Check via role permissions
    $stmt = $pdo->prepare("
        SELECT 1 FROM role_permissions rp
        JOIN user_roles ur ON ur.role_id = rp.role_id
        JOIN permissions p ON p.id = rp.permission_id
        WHERE ur.user_id = ? AND p.name = ?
        LIMIT 1
    ");
    $stmt->execute([$userId, $permissionName]);
    
    if ($stmt->fetch()) {
        return true;
    }
    
    // Check direct user permissions
    $stmt = $pdo->prepare("
        SELECT allowed FROM user_permissions up
        JOIN permissions p ON p.id = up.permission_id
        WHERE up.user_id = ? AND p.name = ?
        LIMIT 1
    ");
    $stmt->execute([$userId, $permissionName]);
    $result = $stmt->fetch();
    
    return $result && $result['allowed'];
}