<?php
// groups.php - Manage groups and group permissions

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDB();

// GET - List all groups with their permissions
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        // Get specific group with permissions
        $stmt = $pdo->prepare("
            SELECT g.id, g.name, g.description,
                   JSON_ARRAYAGG(JSON_OBJECT('id', p.id, 'name', p.name)) as permissions
            FROM permission_groups g
            LEFT JOIN group_permissions gp ON g.id = gp.group_id
            LEFT JOIN permissions p ON gp.permission_id = p.id
            WHERE g.id = ?
            GROUP BY g.id
        ");
        $stmt->execute([$_GET['id']]);
        sendJson($stmt->fetch(PDO::FETCH_ASSOC));
    } else {
        // Get all groups
        $stmt = $pdo->query("
            SELECT g.id, g.name, g.description,
                   COUNT(gp.permission_id) as permission_count
            FROM permission_groups g
            LEFT JOIN group_permissions gp ON g.id = gp.group_id
            GROUP BY g.id
            ORDER BY g.name
        ");
        sendJson($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST - Create new group
if ($method === 'POST') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['name'])) {
        sendJson(['error' => 'Missing required field: name'], 400);
    }
    
    $stmt = $pdo->prepare("INSERT INTO permission_groups (name, description) VALUES (?, ?)");
    $stmt->execute([$input['name'], $input['description'] ?? '']);
    
    sendJson(['message' => 'Group created', 'id' => $pdo->lastInsertId()], 201);
}

// PUT - Update group permissions
if ($method === 'PUT' && isset($_GET['permissions'])) {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $groupId = $_GET['id'] ?? null;
    if (!$groupId) {
        sendJson(['error' => 'Missing group ID'], 400);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $permissions = $input['permissions'] ?? [];
    
    // Delete existing permissions
    $stmt = $pdo->prepare("DELETE FROM group_permissions WHERE group_id = ?");
    $stmt->execute([$groupId]);
    
    // Add new permissions
    $stmt = $pdo->prepare("INSERT INTO group_permissions (group_id, permission_id) VALUES (?, ?)");
    foreach ($permissions as $permId) {
        $stmt->execute([$groupId, $permId]);
    }
    
    sendJson(['message' => 'Group permissions updated']);
}