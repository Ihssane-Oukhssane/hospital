<?php
// roles.php - Manage roles

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDB();

// GET - List all roles
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT id, name, description FROM roles ORDER BY name");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    sendJson($roles);
}

// POST - Create new role
if ($method === 'POST') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['name'])) {
        sendJson(['error' => 'Missing required field: name'], 400);
    }
    
    $stmt = $pdo->prepare("INSERT INTO roles (name, description) VALUES (?, ?)");
    $stmt->execute([$input['name'], $input['description'] ?? '']);
    
    sendJson(['message' => 'Role created', 'id' => $pdo->lastInsertId()], 201);
}

// PUT - Update role
if ($method === 'PUT') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $id = $_GET['id'] ?? null;
    if (!$id) {
        sendJson(['error' => 'Missing role ID'], 400);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("UPDATE roles SET name = ?, description = ? WHERE id = ?");
    $stmt->execute([$input['name'], $input['description'] ?? '', $id]);
    
    sendJson(['message' => 'Role updated']);
}

// DELETE - Remove role
if ($method === 'DELETE') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $id = $_GET['id'] ?? null;
    if (!$id) {
        sendJson(['error' => 'Missing role ID'], 400);
    }
    
    $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $stmt->execute([$id]);
    
    sendJson(['message' => 'Role deleted']);
}