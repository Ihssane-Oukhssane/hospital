-- =========================================
-- BASE DE DONNÉES COMPLÈTE POUR LE LAB RBAC
-- hospital_db
-- =========================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS hospital_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_db;

-- =========================================
-- TABLES DE BASE
-- =========================================

-- Table: roles
CREATE TABLE IF NOT EXISTS roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    description VARCHAR(255)
);

-- Table: permissions
CREATE TABLE IF NOT EXISTS permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) UNIQUE NOT NULL,
    description VARCHAR(255)
);

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL
);

-- Table: patients
CREATE TABLE IF NOT EXISTS patients (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other'),
    phone VARCHAR(20),
    email VARCHAR(150),
    address TEXT,
    owner_id BIGINT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table: appointments
CREATE TABLE IF NOT EXISTS appointments (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    patient_id BIGINT NOT NULL,
    clinician_id BIGINT NOT NULL,
    date_time DATETIME NOT NULL,
    reason TEXT,
    status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
    owner_id BIGINT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (clinician_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table: sessions (pour les tokens d'authentification)
CREATE TABLE IF NOT EXISTS sessions (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_expires (expires_at)
);

-- =========================================
-- TABLES RBAC (Role-Based Access Control)
-- =========================================

-- Table: role_permissions (rôles -> permissions)
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Table: user_roles (utilisateurs -> rôles multiples)
CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

-- Table: user_permissions (permissions directes pour utilisateurs)
CREATE TABLE IF NOT EXISTS user_permissions (
    user_id BIGINT NOT NULL,
    permission_id INT NOT NULL,
    allowed TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, permission_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Table: permission_groups (groupes de permissions)
CREATE TABLE IF NOT EXISTS permission_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    description VARCHAR(255)
);

-- Table: group_permissions (groupes -> permissions)
CREATE TABLE IF NOT EXISTS group_permissions (
    group_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (group_id, permission_id),
    FOREIGN KEY (group_id) REFERENCES permission_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Table: user_groups (utilisateurs -> groupes)
CREATE TABLE IF NOT EXISTS user_groups (
    user_id BIGINT NOT NULL,
    group_id INT NOT NULL,
    PRIMARY KEY (user_id, group_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES permission_groups(id) ON DELETE CASCADE
);

-- Table: resource_acl (ACL par ressource)
CREATE TABLE IF NOT EXISTS resource_acl (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    resource_type VARCHAR(100) NOT NULL,
    resource_id VARCHAR(255) NOT NULL,
    subject_type ENUM('user','role') NOT NULL,
    subject_id VARCHAR(255) NOT NULL,
    permission_id INT NOT NULL,
    allowed TINYINT(1) DEFAULT 1,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    INDEX idx_resource (resource_type, resource_id),
    INDEX idx_subject (subject_type, subject_id)
);

-- =========================================
-- DONNÉES DE TEST
-- =========================================

-- Insertion des rôles
INSERT INTO roles (name, description) VALUES
('admin', 'Administrator with full access'),
('clinician', 'Medical doctor or healthcare provider'),
('nurse', 'Nursing staff'),
('receptionist', 'Front desk and scheduling staff');

-- Insertion des permissions
INSERT INTO permissions (name, description) VALUES
('appointments:view', 'View appointments'),
('appointments:create', 'Create new appointments'),
('appointments:update', 'Update existing appointments'),
('appointments:delete', 'Delete appointments'),
('patients:view', 'View patient records'),
('patients:create', 'Create patient records'),
('patients:update', 'Update patient records'),
('patients:delete', 'Delete patient records'),
('billing:view', 'View billing information'),
('billing:update', 'Update billing information'),
('users:manage', 'Manage user accounts'),
('reports:export', 'Export reports and data'),
('medical_notes:view', 'View medical notes'),
('medical_notes:create', 'Create medical notes');

-- Attribution des permissions aux rôles
-- Admin : toutes les permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Clinician : permissions médicales
INSERT INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE name IN (
    'appointments:view', 'appointments:create', 'appointments:update',
    'patients:view', 'patients:update',
    'medical_notes:view', 'medical_notes:create',
    'reports:export'
);

-- Nurse : permissions limitées
INSERT INTO role_permissions (role_id, permission_id)
SELECT 3, id FROM permissions WHERE name IN (
    'appointments:view', 'appointments:update',
    'patients:view',
    'medical_notes:view'
);

-- Receptionist : gestion des rendez-vous
INSERT INTO role_permissions (role_id, permission_id)
SELECT 4, id FROM permissions WHERE name IN (
    'appointments:view', 'appointments:create', 'appointments:update',
    'patients:view', 'patients:create'
);

-- Insertion des groupes de permissions
INSERT INTO permission_groups (name, description) VALUES
('Medical Staff', 'Basic permissions for medical staff members'),
('Billing Department', 'Permissions for billing and financial operations'),
('Administrative', 'Administrative and management permissions');

-- Attribution des permissions aux groupes
-- Medical Staff group
INSERT INTO group_permissions (group_id, permission_id)
SELECT 1, id FROM permissions WHERE name IN (
    'appointments:view', 'appointments:create',
    'patients:view', 'medical_notes:view'
);

-- Billing Department group
INSERT INTO group_permissions (group_id, permission_id)
SELECT 2, id FROM permissions WHERE name IN (
    'billing:view', 'billing:update',
    'appointments:view', 'patients:view'
);

-- Administrative group
INSERT INTO group_permissions (group_id, permission_id)
SELECT 3, id FROM permissions WHERE name IN (
    'users:manage', 'appointments:delete',
    'patients:delete', 'reports:export'
);

-- Création d'utilisateurs de test
-- Mot de passe: "password123" (hashé avec bcrypt)
-- Pour générer: password_hash('password123', PASSWORD_DEFAULT)
INSERT INTO users (name, email, password, role_id) VALUES
('Admin User', 'admin@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Dr. John Smith', 'john.smith@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('Dr. Sarah Johnson', 'sarah.johnson@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('Nurse Mary Brown', 'mary.brown@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
('Receptionist Jane Doe', 'jane.doe@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4);

-- Attribution de rôles multiples à certains utilisateurs (exemple)
INSERT INTO user_roles (user_id, role_id) VALUES
(1, 1), -- Admin a le rôle admin
(2, 2), -- Dr. Smith a le rôle clinician
(3, 2); -- Dr. Johnson a le rôle clinician

-- Attribution de groupes aux utilisateurs
INSERT INTO user_groups (user_id, group_id) VALUES
(2, 1), -- Dr. Smith dans Medical Staff
(3, 1), -- Dr. Johnson dans Medical Staff
(4, 1); -- Nurse dans Medical Staff

-- Création de patients de test
INSERT INTO patients (name, date_of_birth, gender, phone, email, address, owner_id) VALUES
('Patient One', '1980-05-15', 'Male', '555-0001', 'patient1@email.com', '123 Main St', 2),
('Patient Two', '1975-08-22', 'Female', '555-0002', 'patient2@email.com', '456 Oak Ave', 2),
('Patient Three', '1990-12-10', 'Male', '555-0003', 'patient3@email.com', '789 Pine Rd', 3);

-- Création de rendez-vous de test
INSERT INTO appointments (patient_id, clinician_id, date_time, reason, status, owner_id) VALUES
(1, 2, '2025-01-20 10:00:00', 'Regular checkup', 'Scheduled', 2),
(2, 2, '2025-01-20 11:00:00', 'Follow-up consultation', 'Scheduled', 2),
(3, 3, '2025-01-21 09:00:00', 'Lab results review', 'Scheduled', 3),
(1, 3, '2025-01-21 14:00:00', 'Vaccination', 'Scheduled', 3);

-- =========================================
-- VUES UTILES (OPTIONAL)
-- =========================================

-- Vue: utilisateurs avec leurs rôles et permissions
CREATE OR REPLACE VIEW user_access_summary AS
SELECT 
    u.id,
    u.name,
    u.email,
    r.name as primary_role,
    GROUP_CONCAT(DISTINCT ur_roles.name) as all_roles,
    GROUP_CONCAT(DISTINCT p.name) as permissions
FROM users u
LEFT JOIN roles r ON u.role_id = r.id
LEFT JOIN user_roles ur ON u.id = ur.user_id
LEFT JOIN roles ur_roles ON ur.role_id = ur_roles.id
LEFT JOIN role_permissions rp ON ur.role_id = rp.role_id
LEFT JOIN permissions p ON rp.permission_id = p.id
GROUP BY u.id, u.name, u.email, r.name;

-- =========================================
-- INDEX POUR PERFORMANCES
-- =========================================

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_appointments_patient ON appointments(patient_id);
CREATE INDEX idx_appointments_clinician ON appointments(clinician_id);
CREATE INDEX idx_appointments_datetime ON appointments(date_time);
CREATE INDEX idx_patients_owner ON patients(owner_id);

-- =========================================
-- AFFICHER UN RÉSUMÉ
-- =========================================

SELECT 'Database setup complete!' as status;
SELECT COUNT(*) as total_roles FROM roles;
SELECT COUNT(*) as total_permissions FROM permissions;
SELECT COUNT(*) as total_users FROM users;
SELECT COUNT(*) as total_patients FROM patients;
SELECT COUNT(*) as total_appointments FROM appointments;
SELECT COUNT(*) as total_groups FROM permission_groups;