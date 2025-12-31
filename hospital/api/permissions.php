<?php
// permissions.php - Manage permissions

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDB();

// GET - List all permissions
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT id, name, description FROM permissions ORDER BY name");
    $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    sendJson($permissions);
}

// POST - Create new permission
if ($method === 'POST') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['name'])) {
        sendJson(['error' => 'Missing required field: name'], 400);
    }
    
    $stmt = $pdo->prepare("INSERT INTO permissions (name, description) VALUES (?, ?)");
    $stmt->execute([$input['name'], $input['description'] ?? '']);
    
    sendJson(['message' => 'Permission created', 'id' => $pdo->lastInsertId()], 201);
}