<?php
// login.php - User authentication and token generation

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    sendJson(['error' => 'Method not allowed'], 405);
}

$pdo = getDB();

// Get credentials from Basic Auth header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (!preg_match('/Basic\s+(.+)/', $authHeader, $matches)) {
    sendJson(['error' => 'Missing or invalid Authorization header'], 400);
}

$credentials = base64_decode($matches[1]);
list($email, $password) = explode(':', $credentials, 2);

if (empty($email) || empty($password)) {
    sendJson(['error' => 'Missing email or password'], 400);
}

// Verify user credentials
$stmt = $pdo->prepare("
    SELECT u.*, r.name as role_name 
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    sendJson(['error' => 'Invalid credentials'], 401);
}

// Generate session token
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

// Store session
$stmt = $pdo->prepare("
    INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([
    $user['id'],
    $token,
    $_SERVER['REMOTE_ADDR'] ?? null,
    $_SERVER['HTTP_USER_AGENT'] ?? null,
    $expiresAt
]);

// Return token and user info
sendJson([
    'token' => $token,
    'expires_at' => $expiresAt,
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role_name']
    ]
], 200);