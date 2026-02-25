-- AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
-- Database Schema
-- Author: Gabrielle Briliant Lintong
-- Course: SRM & Audit 2026

CREATE DATABASE IF NOT EXISTS cybersecurity_audit;
USE cybersecurity_audit;

-- =============================================
-- MODULE 1: Users & Role Management
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'auditor', 'auditee') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1,
    INDEX idx_role (role),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 2: Organization Profile
-- =============================================
CREATE TABLE organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    business_sector VARCHAR(100) NOT NULL,
    num_employees INT NOT NULL,
    system_type ENUM('web', 'mobile', 'internal', 'cloud', 'hybrid') NOT NULL,
    exposure_level ENUM('low', 'medium', 'high') NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_exposure (exposure_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Organization-User relationship (for auditees)
CREATE TABLE organization_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    user_id INT NOT NULL,
    role_in_org ENUM('owner', 'member', 'auditor_assigned') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_org_user (organization_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 3: Asset Inventory
-- =============================================
CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    asset_name VARCHAR(200) NOT NULL,
    owner VARCHAR(100) NOT NULL,
    location VARCHAR(100),
    asset_type ENUM('application', 'server', 'data', 'network', 'hardware', 'personnel') NOT NULL,
    cia_confidentiality ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    cia_integrity ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    cia_availability ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    criticality_score INT GENERATED ALWAYS AS (
        (CASE cia_confidentiality WHEN 'high' THEN 3 WHEN 'medium' THEN 2 WHEN 'low' THEN 1 END) +
        (CASE cia_integrity WHEN 'high' THEN 3 WHEN 'medium' THEN 2 WHEN 'low' THEN 1 END) +
        (CASE cia_availability WHEN 'high' THEN 3 WHEN 'medium' THEN 2 WHEN 'low' THEN 1 END)
    ) STORED,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    INDEX idx_org (organization_id),
    INDEX idx_type (asset_type),
    INDEX idx_criticality (criticality_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 4: Vulnerabilities (OWASP-Based)
-- =============================================
CREATE TABLE vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vuln_code VARCHAR(20) UNIQUE NOT NULL,
    vuln_name VARCHAR(200) NOT NULL,
    category ENUM(
        'injection',
        'broken_authentication',
        'sensitive_data_exposure',
        'access_control_failures',
        'security_misconfiguration',
        'cross_site_attacks',
        'logging_monitoring_failure',
        'dependency_issues'
    ) NOT NULL,
    description TEXT NOT NULL,
    likelihood INT NOT NULL COMMENT '1-3 scale',
    impact INT NOT NULL COMMENT '1-3 scale',
    risk_score INT GENERATED ALWAYS AS (likelihood * impact) STORED,
    risk_level ENUM('low', 'medium', 'high', 'critical') GENERATED ALWAYS AS (
        CASE
            WHEN likelihood * impact >= 10 THEN 'critical'
            WHEN likelihood * impact >= 7 THEN 'high'
            WHEN likelihood * impact >= 4 THEN 'medium'
            ELSE 'low'
        END
    ) STORED,
    suggested_control TEXT,
    related_control_codes VARCHAR(255) COMMENT 'Comma-separated ISO 27001 control codes',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_risk_level (risk_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Asset-Vulnerability relationship
CREATE TABLE asset_vulnerabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    vulnerability_id INT NOT NULL,
    likelihood INT DEFAULT 1,
    impact INT DEFAULT 1,
    status ENUM('identified', 'mitigated', 'accepted', 'false_positive') DEFAULT 'identified',
    discovered_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    mitigated_date TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (vulnerability_id) REFERENCES vulnerabilities(id) ON DELETE CASCADE,
    UNIQUE KEY unique_asset_vuln (asset_id, vulnerability_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 5 & 6: Audit Sessions & Controls
-- =============================================
CREATE TABLE audit_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    auditor_id INT NOT NULL,
    session_name VARCHAR(200) NOT NULL,
    scope_description TEXT,
    status ENUM('planning', 'in_progress', 'completed', 'archived') DEFAULT 'planning',
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
    FOREIGN KEY (auditor_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_status (status),
    INDEX idx_org (organization_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ISO 27001 Control Checklist
CREATE TABLE audit_controls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    control_code VARCHAR(20) UNIQUE NOT NULL,
    control_name VARCHAR(200) NOT NULL,
    iso_category ENUM('A.5', 'A.6', 'A.9', 'A.12', 'A.16') NOT NULL,
    description TEXT NOT NULL,
    audit_procedure TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (iso_category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Results (control assessments)
CREATE TABLE audit_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_session_id INT NOT NULL,
    control_id INT NOT NULL,
    asset_id INT NULL,
    compliance_status ENUM('compliant', 'partially_compliant', 'non_compliant', 'not_applicable') NOT NULL,
    evidence_required TINYINT(1) DEFAULT 0,
    notes TEXT,
    assessed_by INT NOT NULL,
    assessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_session_id) REFERENCES audit_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (control_id) REFERENCES audit_controls(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE SET NULL,
    FOREIGN KEY (assessed_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_session_control (audit_session_id, control_id, asset_id),
    INDEX idx_compliance (compliance_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 7: Audit Evidence Collection
-- =============================================
CREATE TABLE audit_evidence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_session_id INT NOT NULL,
    audit_result_id INT NULL,
    evidence_type ENUM('screenshot', 'document', 'configuration', 'photo', 'log', 'other') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    description TEXT,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_session_id) REFERENCES audit_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (audit_result_id) REFERENCES audit_results(id) ON DELETE SET NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_session (audit_session_id),
    INDEX idx_type (evidence_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 9: Audit Findings
-- =============================================
CREATE TABLE findings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_session_id INT NOT NULL,
    asset_id INT NULL,
    control_id INT NULL,
    finding_title VARCHAR(255) NOT NULL,
    issue_description TEXT NOT NULL,
    risk_description TEXT,
    recommendation TEXT,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    status ENUM('open', 'in_progress', 'resolved', 'accepted') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (audit_session_id) REFERENCES audit_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE SET NULL,
    FOREIGN KEY (control_id) REFERENCES audit_controls(id) ON DELETE SET NULL,
    INDEX idx_severity (severity),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 10: AI Logs
-- =============================================
CREATE TABLE ai_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_session_id INT NULL,
    request_type ENUM('vulnerability_explainer', 'executive_summary', 'audit_conclusion', 'mitigation_recommendation') NOT NULL,
    prompt_text TEXT,
    response_text TEXT,
    tokens_used INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_session_id) REFERENCES audit_sessions(id) ON DELETE SET NULL,
    INDEX idx_type (request_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MODULE 11: Report Storage
-- =============================================
CREATE TABLE audit_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    audit_session_id INT NOT NULL,
    report_type ENUM('draft', 'final') DEFAULT 'draft',
    file_path VARCHAR(500),
    executive_summary TEXT,
    final_opinion ENUM('secure', 'acceptable_risk', 'needs_immediate_action'),
    compliance_percentage DECIMAL(5,2),
    total_critical_risks INT DEFAULT 0,
    total_high_risks INT DEFAULT 0,
    generated_by INT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_session_id) REFERENCES audit_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INITIAL DATA: Vulnerabilities (OWASP-Based)
-- Module 4.5: Each vulnerability maps to ISO 27001 controls for automatic checklist generation
-- =============================================
INSERT INTO vulnerabilities (vuln_code, vuln_name, category, description, likelihood, impact, suggested_control, related_control_codes) VALUES
-- Injection
('INJ-001', 'SQL Injection', 'injection', 'Malicious SQL code is inserted into application queries through user input fields.', 3, 3, 'Implement parameterized queries and input validation for all user-supplied data.', 'A.12.5,A.9.1'),
('INJ-002', 'Command Injection', 'injection', 'Attackers execute arbitrary system commands by injecting malicious input.', 2, 3, 'Avoid system command execution; use safe APIs and validate all inputs.', 'A.12.5,A.12.1'),
('INJ-003', 'LDAP Injection', 'injection', 'Malicious LDAP queries are constructed from untrusted input.', 2, 3, 'Use parameterized LDAP queries and sanitize user input.', 'A.12.5,A.9.1'),

-- Broken Authentication
('AUTH-001', 'Weak Password Policy', 'broken_authentication', 'Password requirements are insufficient, allowing weak passwords.', 3, 2, 'Verify password policy enforces minimum 8 characters with complexity requirements.', 'A.9.3,A.9.1'),
('AUTH-002', 'No Account Lockout', 'broken_authentication', 'No mechanism to lock accounts after multiple failed login attempts.', 3, 2, 'Implement account lockout after 5 failed attempts with progressive delays.', 'A.9.3,A.9.2'),
('AUTH-003', 'Session Hijacking', 'broken_authentication', 'Session tokens can be stolen or predicted by attackers.', 2, 3, 'Use secure session management with HTTPS, regenerate session IDs after login.', 'A.9.3,A.9.4'),

-- Sensitive Data Exposure
('DATA-001', 'No HTTPS/TLS', 'sensitive_data_exposure', 'Data transmitted in plain text without encryption.', 3, 3, 'Enforce HTTPS/TLS for all communications; implement HSTS.', 'A.12.3,A.12.1'),
('DATA-002', 'Weak Encryption', 'sensitive_data_exposure', 'Outdated or weak encryption algorithms are used for sensitive data.', 2, 3, 'Use AES-256 for data at rest and TLS 1.2+ for data in transit.', 'A.12.3,A.12.1'),
('DATA-003', 'Exposed Database Backup', 'sensitive_data_exposure', 'Database backups are accessible without proper authentication.', 2, 3, 'Encrypt backups and store in secure, access-controlled locations.', 'A.12.3,A.9.1'),

-- Access Control Failures
('AC-001', 'IDOR (Insecure Direct Object Reference)', 'access_control_failures', 'Users can access objects belonging to other users by manipulating identifiers.', 3, 2, 'Implement proper authorization checks for all object access.', 'A.9.1,A.9.4'),
('AC-002', 'Privilege Escalation', 'access_control_failures', 'Users can gain elevated privileges beyond their assigned role.', 2, 3, 'Enforce role-based access control and validate permissions server-side.', 'A.9.4,A.9.1'),

-- Security Misconfiguration
('MIS-001', 'Default Credentials', 'security_misconfiguration', 'Systems are using default usernames and passwords.', 3, 3, 'Change all default credentials before deployment; enforce password rotation.', 'A.9.3,A.9.2'),
('MIS-002', 'Directory Listing Enabled', 'security_misconfiguration', 'Web server directory listing exposes file structure to attackers.', 2, 2, 'Disable directory listing on all web servers.', 'A.12.5,A.12.1'),
('MIS-003', 'Exposed Admin Panel', 'security_misconfiguration', 'Administrative interfaces are publicly accessible.', 3, 2, 'Restrict admin panel access by IP; implement MFA for admin accounts.', 'A.9.4,A.9.1'),
('MIS-004', 'Open Unnecessary Ports', 'security_misconfiguration', 'Network services are exposed on unnecessary ports.', 2, 2, 'Conduct regular port scans; close or firewall unnecessary ports.', 'A.12.5,A.12.1'),

-- Cross-Site Attacks
('XSS-001', 'Cross-Site Scripting (XSS)', 'cross_site_attacks', 'Malicious scripts are injected into web pages viewed by other users.', 3, 2, 'Implement output encoding and Content Security Policy headers.', 'A.12.5,A.12.1'),
('XSS-002', 'Cross-Site Request Forgery (CSRF)', 'cross_site_attacks', 'Users are tricked into performing unintended actions on authenticated sites.', 2, 2, 'Implement CSRF tokens for all state-changing operations.', 'A.12.5,A.12.1'),

-- Logging & Monitoring Failure
('LOG-001', 'No Audit Logs', 'logging_monitoring_failure', 'System does not maintain logs of security-relevant events.', 2, 3, 'Implement comprehensive logging for authentication, access control, and data changes.', 'A.12.4,A.16.1'),

-- Dependency Issues
('DEP-001', 'Outdated Server Software', 'dependency_issues', 'Server software contains known vulnerabilities due to outdated versions.', 3, 2, 'Implement patch management; regularly update all software components.', 'A.12.5,A.12.1');

-- =============================================
-- INITIAL DATA: ISO 27001 Audit Controls
-- =============================================
INSERT INTO audit_controls (control_code, control_name, iso_category, description, audit_procedure) VALUES
-- A.5: Information Security Policies
('A.5.1', 'Information Security Policy Document', 'A.5', 'An information security policy document shall be approved by management and published.', 'Review the existence and approval of security policy document.'),
('A.5.2', 'Review of Information Security Policy', 'A.5', 'The information security policy shall be reviewed at planned intervals.', 'Verify policy review records and update history.'),

-- A.6: Organization of Information Security
('A.6.1', 'Information Security Roles and Responsibilities', 'A.6', 'All information security responsibilities shall be defined and allocated.', 'Review job descriptions and responsibility assignments.'),
('A.6.2', 'Segregation of Duties', 'A.6', 'Conflicting duties and areas of responsibility shall be segregated.', 'Verify separation of development, testing, and production access.'),
('A.6.3', 'Contact with Authorities', 'A.6', 'Appropriate contacts with relevant authorities shall be maintained.', 'Check contact lists and communication records with authorities.'),

-- A.9: Access Control
('A.9.1', 'Access Control Policy', 'A.9', 'An access control policy shall be established and documented.', 'Review access control policy documentation.'),
('A.9.2', 'User Registration and De-registration', 'A.9', 'A formal user registration and de-registration process shall be implemented.', 'Verify user provisioning and de-provisioning procedures.'),
('A.9.3', 'User Password Management', 'A.9', 'Password management shall enforce minimum security requirements.', 'Test password policy settings and complexity requirements.'),
('A.9.4', 'Privileged Access Management', 'A.9', 'Privileged access shall be restricted and controlled.', 'Review privileged account inventory and access logs.'),
('A.9.5', 'Access Review', 'A.9', 'User access rights shall be reviewed at regular intervals.', 'Verify access review records and remediation actions.'),

-- A.12: Operations Security
('A.12.1', 'Documented Operating Procedures', 'A.12', 'Operating procedures shall be documented and maintained.', 'Review operational procedure documentation.'),
('A.12.2', 'Protection Against Malware', 'A.12', 'Protection against malware shall be implemented.', 'Verify antivirus/anti-malware deployment and updates.'),
('A.12.3', 'Backup', 'A.12', 'Backup copies of information shall be maintained.', 'Review backup schedules, logs, and restoration tests.'),
('A.12.4', 'Logging and Monitoring', 'A.12', 'Audit logs shall be maintained and regularly reviewed.', 'Verify log generation, storage, and review processes.'),
('A.12.5', 'Vulnerability Management', 'A.12', 'Technical vulnerabilities shall be identified and addressed.', 'Review vulnerability scanning and patch management records.'),

-- A.16: Information Security Incident Management
('A.16.1', 'Incident Management Process', 'A.16', 'A formal incident management process shall be established.', 'Review incident management procedures and escalation paths.'),
('A.16.2', 'Incident Reporting', 'A.16', 'Security incidents shall be reported through appropriate channels.', 'Verify incident reporting mechanisms and records.'),
('A.16.3', 'Incident Response and Recovery', 'A.16', 'Incidents shall be responded to and recovered from effectively.', 'Review incident response records and lessons learned.');

-- =============================================
-- DEFAULT ADMIN USER (password: Admin@123)
-- =============================================
INSERT INTO users (username, email, password_hash, role, full_name) VALUES
('admin', 'admin@audit.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator');
