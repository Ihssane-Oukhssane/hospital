<?php
// users.php - Manage users and their roles/permissions/groups

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDB();

// GET - List users or get specific user details
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $userId = $_GET['id'];
        
        // Get user info
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email, u.role_id, r.name as role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            sendJson(['error' => 'User not found'], 404);
        }
        
        // Get user roles
        $stmt = $pdo->prepare("
            SELECT r.id, r.name
            FROM user_roles ur
            JOIN roles r ON ur.role_id = r.id
            WHERE ur.user_id = ?
        ");
        $stmt->execute([$userId]);
        $user['roles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user permissions
        $stmt = $pdo->prepare("
            SELECT p.id, p.name, up.allowed
            FROM user_permissions up
            JOIN permissions p ON up.permission_id = p.id
            WHERE up.user_id = ?
        ");
        $stmt->execute([$userId]);
        $user['permissions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user groups
        $stmt = $pdo->prepare("
            SELECT g.id, g.name
            FROM user_groups ug
            JOIN permission_groups g ON ug.group_id = g.id
            WHERE ug.user_id = ?
        ");
        $stmt->execute([$userId]);
        $user['groups'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJson($user);
    } else {
        // List all users
        $stmt = $pdo->query("
            SELECT u.id, u.name, u.email, r.name as role
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            ORDER BY u.name
        ");
        sendJson($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// PUT - Update user roles/permissions/groups
if ($method === 'PUT') {
    $user = authenticate();
    if (!hasRole($user, 'admin')) {
        sendJson(['error' => 'Forbidden - Admin only'], 403);
    }
    
    $userId = $_GET['id'] ?? null;
    if (!$userId) {
        sendJson(['error' => 'Missing user ID'], 400);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Update roles
    if (isset($input['roles'])) {
        $stmt = $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $stmt = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
        foreach ($input['roles'] as $roleId) {
            $stmt->execute([$userId, $roleId]);
        }
    }
    
    // Update permissions
    if (isset($input['permissions'])) {
        $stmt = $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $stmt = $pdo->prepare("INSERT INTO user_permissions (user_id, permission_id, allowed) VALUES (?, ?, ?)");
        foreach ($input['permissions'] as $perm) {
            $stmt->execute([$userId, $perm['id'], $perm['allowed'] ?? 1]);
        }
    }
    
    // Update groups
    if (isset($input['groups'])) {
        $stmt = $pdo->prepare("DELETE FROM user_groups WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $stmt = $pdo->prepare("INSERT INTO user_groups (user_id, group_id) VALUES (?, ?)");
        foreach ($input['groups'] as $groupId) {
            $stmt->execute([$userId, $groupId]);
        }
    }
    
    sendJson(['message' => 'User updated successfully']);
}