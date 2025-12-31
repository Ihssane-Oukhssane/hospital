<?php
// demo_endpoints.php - 7 demo API endpoints for testing RBAC

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = $_GET['endpoint'] ?? '';

// Endpoint definitions with required roles
$endpoints = [
    'view_patients' => ['role' => 'clinician', 'action' => 'View Patients List'],
    'create_appointment' => ['role' => 'admin', 'action' => 'Create Appointment'],
    'update_billing' => ['role' => 'admin', 'action' => 'Update Billing Info'],
    'delete_user' => ['role' => 'admin', 'action' => 'Delete User Account'],
    'view_medical_notes' => ['role' => 'clinician', 'action' => 'View Medical Notes'],
    'manage_roles' => ['role' => 'admin', 'action' => 'Manage Roles'],
    'export_reports' => ['role' => 'clinician', 'action' => 'Export Reports']
];

if (!isset($endpoints[$path])) {
    sendJson(['error' => 'Invalid endpoint'], 404);
}

$endpoint = $endpoints[$path];

// Try to authenticate
try {
    $user = authenticate();
} catch (Exception $e) {
    // Return 401 if authentication fails
    sendJson(['error' => 'Unauthorized - Authentication required'], 401);
}

// Check if user has required role
if (!hasRole($user, $endpoint['role'])) {
    sendJson([
        'error' => 'Forbidden - Insufficient permissions',
        'required_role' => $endpoint['role'],
        'your_role' => $user['role_name']
    ], 403);
}

// Success - user is authenticated and has correct role
sendJson([
    'message' => 'Success',
    'action' => $endpoint['action'],
    'endpoint' => $path,
    'user' => $user['name'],
    'role' => $user['role_name'],
    'timestamp' => date('Y-m-d H:i:s')
], 200);