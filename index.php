<?php
/**
 * Main Application Router
 * AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
 */

error_reporting(E_ALL);
ini_set('display_errors', 1); // Enable for debugging
ini_set('log_errors', 1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    header('Location: /modules/auth/login.php');
    exit;
}

// ============================================
// HANDLE POST REQUESTS (Before any HTML)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_once __DIR__ . '/includes/helpers.php';
    
    $csrfToken = post('csrf_token');
    $action = post('action');
    
    // TEMPORARILY DISABLE CSRF FOR DEBUGGING
    // if (!verifyCSRFToken($csrfToken)) {
    //     setFlash('error', 'Invalid security token.');
    //     header('Location: /?page=users');
    //     exit;
    // }
    
    // Handle User Management POST
    if ($action === 'create' || $action === 'update' || $action === 'delete') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireRole('admin');
        
        if ($action === 'create' || $action === 'update') {
            $username = trim(post('username'));
            $email = trim(post('email'));
            $fullName = trim(post('full_name'));
            $role = post('role');
            $password = post('password');
            $isActive = post('is_active') ? 1 : 0;
            $id = post('id');

            // Debug: Make sure we have an ID for update
            if ($action === 'update' && empty($id)) {
                setFlash('error', 'ERROR: User ID is missing!');
                header('Location: /?page=users&action=edit');
                exit;
            }
            
            $errors = [];
            
            if (empty($username)) $errors[] = 'Username is required.';
            if (empty($email)) $errors[] = 'Email is required.';
            if (!isValidEmail($email)) $errors[] = 'Invalid email address.';
            if (empty($fullName)) $errors[] = 'Full name is required.';
            if (!in_array($role, ['admin', 'auditor', 'auditee'])) $errors[] = 'Invalid role.';
            
            if ($action === 'create' && empty($password)) {
                $errors[] = 'Password is required for new users.';
            } elseif ($action === 'update' && !empty($password)) {
                if (strlen($password) < 8) {
                    $errors[] = 'Password must be at least 8 characters.';
                }
            }
            
            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=users&action=' . $action . ($id ? '&id=' . $id : ''));
                exit;
            }
            
            try {
                $db = getDB();
                
                if ($action === 'create') {
                    $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
                    $stmt->execute([$username, $email]);
                    if ($stmt->fetch()) {
                        setFlash('error', 'Username or email already exists.');
                        header('Location: /?page=users&action=create');
                        exit;
                    }
                    
                    $stmt = $db->prepare('INSERT INTO users (username, email, password_hash, role, full_name, is_active) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role, $fullName, $isActive]);
                    
                    setFlash('success', 'User created successfully.');
                    header('Location: /?page=users');
                    exit;
                    
                } else {
                    if (!empty($password)) {
                        $stmt = $db->prepare('UPDATE users SET username = ?, email = ?, role = ?, full_name = ?, is_active = ?, password_hash = ? WHERE id = ?');
                        $stmt->execute([$username, $email, $role, $fullName, $isActive, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $stmt = $db->prepare('UPDATE users SET username = ?, email = ?, role = ?, full_name = ?, is_active = ? WHERE id = ?');
                        $stmt->execute([$username, $email, $role, $fullName, $isActive, $id]);
                    }

                    setFlash('success', 'User updated successfully.');
                    header('Location: /?page=users');
                    exit;
                }
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=users&action=' . $action);
                exit;
            }
        }
        
        elseif ($action === 'delete') {
            $id = post('id');
            try {
                $db = getDB();
                if ($id == getCurrentUserId()) {
                    setFlash('error', 'You cannot delete your own account.');
                } else {
                    $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
                    $stmt->execute([$id]);
                    setFlash('success', 'User deleted successfully.');
                }
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred.');
            }
            header('Location: /?page=users');
            exit;
        }
    }

    // Handle Organization Management POST
    if ($action === 'create_org' || $action === 'update_org' || $action === 'delete_org') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAuth();

        if ($action === 'create_org' || $action === 'update_org') {
            $name = trim(post('name'));
            $businessSector = trim(post('business_sector'));
            $numEmployees = (int)post('num_employees');
            $systemType = post('system_type');
            $id = post('id');

            $errors = [];

            if (empty($name)) $errors[] = 'Organization name is required.';
            if (empty($businessSector)) $errors[] = 'Business sector is required.';
            if ($numEmployees <= 0) $errors[] = 'Number of employees must be greater than 0.';
            if (!in_array($systemType, ['web', 'mobile', 'internal', 'cloud', 'hybrid'])) {
                $errors[] = 'Invalid system type.';
            }

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=organizations&action=' . ($action === 'update_org' ? 'edit' : 'create') . ($id ? '&id=' . $id : ''));
                exit;
            }

            try {
                $db = getDB();
                $userId = getCurrentUserId();

                // Calculate exposure level
                $exposureLevel = calculateExposureLevel($systemType, $numEmployees, $businessSector);

                if ($action === 'create_org') {
                    $stmt = $db->prepare('
                        INSERT INTO organizations (name, business_sector, num_employees, system_type, exposure_level, created_by)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([$name, $businessSector, $numEmployees, $systemType, $exposureLevel, $userId]);
                    $orgId = $db->lastInsertId();

                    // Assign creator to organization
                    $stmt = $db->prepare('
                        INSERT INTO organization_users (organization_id, user_id, role_in_org)
                        VALUES (?, ?, ?)
                    ');
                    $stmt->execute([$orgId, $userId, 'owner']);

                    setFlash('success', 'Organization created successfully.');
                    header('Location: /?page=organizations');
                    exit;

                } else {
                    $stmt = $db->prepare('
                        UPDATE organizations
                        SET name = ?, business_sector = ?, num_employees = ?, system_type = ?, exposure_level = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([$name, $businessSector, $numEmployees, $systemType, $exposureLevel, $id]);
                    setFlash('success', 'Organization updated successfully.');
                    header('Location: /?page=organizations');
                    exit;
                }
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=organizations&action=' . ($action === 'update_org' ? 'edit' : 'create'));
                exit;
            }
        }

        elseif ($action === 'delete_org') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('DELETE FROM organizations WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Organization deleted successfully.');
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
            }
            header('Location: /?page=organizations');
            exit;
        }
    }

    // Handle Asset Management POST
    if ($action === 'create_asset' || $action === 'update_asset' || $action === 'delete_asset') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAuth();

        if ($action === 'create_asset' || $action === 'update_asset') {
            $organizationId = (int)post('organization_id');
            $assetName = trim(post('asset_name'));
            $owner = trim(post('owner'));
            $location = trim(post('location'));
            $assetType = post('asset_type');
            $ciaConfidentiality = post('cia_confidentiality');
            $ciaIntegrity = post('cia_integrity');
            $ciaAvailability = post('cia_availability');
            $description = trim(post('description'));
            $id = post('id');
            $org = post('org');

            $errors = [];

            if (empty($organizationId)) $errors[] = 'Organization is required.';
            if (empty($assetName)) $errors[] = 'Asset name is required.';
            if (empty($owner)) $errors[] = 'Owner is required.';
            if (!in_array($assetType, ['application', 'server', 'data', 'network', 'hardware', 'personnel'])) {
                $errors[] = 'Invalid asset type.';
            }
            if (!in_array($ciaConfidentiality, ['high', 'medium', 'low'])) $errors[] = 'Invalid confidentiality level.';
            if (!in_array($ciaIntegrity, ['high', 'medium', 'low'])) $errors[] = 'Invalid integrity level.';
            if (!in_array($ciaAvailability, ['high', 'medium', 'low'])) $errors[] = 'Invalid availability level.';

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=assets&action=' . ($action === 'update_asset' ? 'edit' : 'create') . ($id ? '&id=' . $id : '') . ($org ? '&org=' . $org : ''));
                exit;
            }

            try {
                $db = getDB();

                if ($action === 'create_asset') {
                    $stmt = $db->prepare('
                        INSERT INTO assets (organization_id, asset_name, owner, location, asset_type,
                                cia_confidentiality, cia_integrity, cia_availability, description)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $organizationId, $assetName, $owner, $location, $assetType,
                        $ciaConfidentiality, $ciaIntegrity, $ciaAvailability, $description
                    ]);
                    setFlash('success', 'Asset created successfully.');
                    header('Location: /?page=assets' . ($org ? '&org=' . $org : ''));
                    exit;
                } else {
                    $stmt = $db->prepare('
                        UPDATE assets
                        SET asset_name = ?, owner = ?, location = ?, asset_type = ?,
                            cia_confidentiality = ?, cia_integrity = ?, cia_availability = ?, description = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([
                        $assetName, $owner, $location, $assetType,
                        $ciaConfidentiality, $ciaIntegrity, $ciaAvailability, $description, $id
                    ]);
                    setFlash('success', 'Asset updated successfully.');
                    header('Location: /?page=assets' . ($org ? '&org=' . $org : ''));
                    exit;
                }
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=assets&action=' . ($action === 'update_asset' ? 'edit' : 'create'));
                exit;
            }
        }

        elseif ($action === 'delete_asset') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('DELETE FROM assets WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Asset deleted successfully.');
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
            }
            header('Location: /?page=assets');
            exit;
        }
    }

    // Handle Vulnerability Management POST
    if ($action === 'add_vuln' || $action === 'update_vuln' || $action === 'remove_vuln') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAuth();

        if ($action === 'add_vuln' || $action === 'update_vuln') {
            $assetId = (int)post('asset_id');
            $vulnerabilityId = (int)post('vulnerability_id');
            $likelihood = (int)post('likelihood');
            $impact = (int)post('impact');
            $status = post('status');
            $discoveredDate = post('discovered_date');
            $notes = trim(post('notes'));
            $id = post('id');
            $asset = post('asset');

            $errors = [];

            if (empty($assetId)) $errors[] = 'Asset is required.';
            if (empty($vulnerabilityId)) $errors[] = 'Vulnerability is required.';
            if ($likelihood < 1 || $likelihood > 3) $errors[] = 'Likelihood must be between 1 and 3.';
            if ($impact < 1 || $impact > 3) $errors[] = 'Impact must be between 1 and 3.';
            if (!in_array($status, ['identified', 'mitigated', 'accepted', 'false_positive'])) {
                $errors[] = 'Invalid status.';
            }

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=vulnerabilities&action=' . ($action === 'update_vuln' ? 'edit' : 'add') . ($id ? '&id=' . $id : '') . ($asset ? '&asset=' . $asset : ''));
                exit;
            }

            try {
                $db = getDB();

                if ($action === 'add_vuln') {
                    // Check if vulnerability already exists for this asset
                    $stmt = $db->prepare('SELECT id FROM asset_vulnerabilities WHERE asset_id = ? AND vulnerability_id = ?');
                    $stmt->execute([$assetId, $vulnerabilityId]);
                    if ($stmt->fetch()) {
                        setFlash('error', 'This vulnerability is already added to the selected asset.');
                        header('Location: /?page=vulnerabilities&action=add' . ($asset ? '&asset=' . $asset : ''));
                        exit;
                    }

                    $stmt = $db->prepare('
                        INSERT INTO asset_vulnerabilities (asset_id, vulnerability_id, likelihood, impact, status, discovered_date, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([$assetId, $vulnerabilityId, $likelihood, $impact, $status, $discoveredDate, $notes]);
                    setFlash('success', 'Vulnerability added successfully.');
                    header('Location: /?page=vulnerabilities' . ($asset ? '&asset=' . $asset : ''));
                    exit;
                } else {
                    $stmt = $db->prepare('
                        UPDATE asset_vulnerabilities
                        SET likelihood = ?, impact = ?, status = ?, discovered_date = ?, notes = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([$likelihood, $impact, $status, $discoveredDate, $notes, $id]);
                    setFlash('success', 'Vulnerability updated successfully.');
                    header('Location: /?page=vulnerabilities' . ($asset ? '&asset=' . $asset : ''));
                    exit;
                }
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=vulnerabilities&action=' . ($action === 'update_vuln' ? 'edit' : 'add'));
                exit;
            }
        }

        elseif ($action === 'remove_vuln') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('DELETE FROM asset_vulnerabilities WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Vulnerability removed successfully.');
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
            }
            header('Location: /?page=vulnerabilities');
            exit;
        }
    }

    // Handle Audit Management POST
    if ($action === 'create_audit' || $action === 'delete_audit' || $action === 'complete_audit') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        if ($action === 'create_audit') {
            $organizationId = (int)post('organization_id');
            $sessionName = trim(post('session_name'));
            $scopeDescription = trim(post('scope_description'));
            $startDate = post('start_date') ?: null;
            $endDate = post('end_date') ?: null;
            $org = post('org');

            $errors = [];
            if (empty($organizationId)) $errors[] = 'Organization is required.';
            if (empty($sessionName)) $errors[] = 'Session name is required.';

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=audit&action=create' . ($org ? '&org=' . $org : ''));
                exit;
            }

            try {
                $db = getDB();
                $stmt = $db->prepare('
                    INSERT INTO audit_sessions (organization_id, auditor_id, session_name, scope_description, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, "in_progress")
                ');
                $stmt->execute([
                    $organizationId, getCurrentUserId(), $sessionName, $scopeDescription, $startDate, $endDate
                ]);
                $auditId = $db->lastInsertId();

                // Initialize audit controls for this session
                $stmt = $db->query('SELECT id FROM audit_controls WHERE is_active = 1');
                $controls = $stmt->fetchAll();

                $stmt = $db->prepare('
                    INSERT INTO audit_results (audit_session_id, control_id, compliance_status, assessed_by)
                    VALUES (?, ?, "not_applicable", ?)
                ');
                foreach ($controls as $control) {
                    $stmt->execute([$auditId, $control['id'], getCurrentUserId()]);
                }

                setFlash('success', 'Audit session created successfully.');
                header('Location: /modules/audits/view.php?id=' . $auditId);
                exit;
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=audit&action=create');
                exit;
            }
        }

        elseif ($action === 'delete_audit') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('DELETE FROM audit_sessions WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Audit session deleted successfully.');
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
            }
            header('Location: /?page=audit');
            exit;
        }

        elseif ($action === 'complete_audit') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('UPDATE audit_sessions SET status = "completed", completed_at = NOW() WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Audit session marked as completed.');
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred.');
            }
            header('Location: /?page=audit');
            exit;
        }
    }

    // Handle Audit Result Update POST
    if ($action === 'update_result') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        $resultId = (int)post('result_id');
        $status = post('compliance_status');
        $notes = trim(post('notes'));
        $assetId = post('asset_id') ?: null;
        $view = post('view');
        $tab = post('tab') ?: 'checklist';

        // Check if this is an AJAX request
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

        if (in_array($status, ['compliant', 'partially_compliant', 'non_compliant', 'not_applicable'])) {
            try {
                $db = getDB();
                $stmt = $db->prepare('
                    UPDATE audit_results
                    SET compliance_status = ?, notes = ?, asset_id = ?
                    WHERE id = ?
                ');
                $stmt->execute([$status, $notes, $assetId, $resultId]);
                
                if ($isAjax) {
                    echo json_encode(['success' => true, 'message' => 'Control updated successfully.']);
                    exit;
                } else {
                    setFlash('success', 'Audit result updated.');
                    header('Location: /modules/audits/view.php?id=' . $view . '&tab=' . $tab);
                    exit;
                }
            } catch (PDOException $e) {
                if ($isAjax) {
                    echo json_encode(['success' => false, 'message' => 'Failed to update control.']);
                    exit;
                } else {
                    setFlash('error', 'An error occurred.');
                    header('Location: /modules/audits/view.php?id=' . $view . '&tab=' . $tab);
                    exit;
                }
            }
        } else {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Invalid status.']);
                exit;
            }
        }
    }

    // Handle Evidence Upload POST
    if ($action === 'upload_evidence') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        $resultId = post('result_id') ?: null;
        $evidenceType = post('evidence_type');
        $description = trim(post('description'));
        $view = post('view');

        $config = require __DIR__ . '/config/app.php';
        $uploadDir = $config['upload_dir'];

        if (!empty($_FILES['file']['name']) && in_array($evidenceType, ['screenshot', 'document', 'configuration', 'photo', 'log', 'other'])) {
            $file = $_FILES['file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $config['allowed_extensions']) && $file['size'] <= $config['max_file_size']) {
                try {
                    $fileName = generateId() . '.' . $ext;
                    $filePath = $uploadDir . $fileName;

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    if (move_uploaded_file($file['tmp_name'], $filePath)) {
                        $db = getDB();
                        $stmt = $db->prepare('
                            INSERT INTO audit_evidence (audit_session_id, audit_result_id, evidence_type, file_name, file_path, file_size, mime_type, description, uploaded_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $view,
                            $resultId,
                            $evidenceType,
                            $file['name'],
                            $fileName,
                            $file['size'],
                            $file['type'],
                            $description,
                            getCurrentUserId()
                        ]);
                        setFlash('success', 'Evidence uploaded successfully.');
                        header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
                        exit;
                    } else {
                        setFlash('error', 'Failed to upload file.');
                        header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
                        exit;
                    }
                } catch (PDOException $e) {
                    setFlash('error', 'An error occurred.');
                    header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
                    exit;
                }
            } else {
                setFlash('error', 'Invalid file type or size exceeds limit (max 10MB).');
                header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
                exit;
            }
        } else {
            setFlash('error', 'Please select a file to upload.');
            header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
            exit;
        }
    }

    // Handle Evidence Delete POST
    if ($action === 'delete_evidence') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        $evidenceId = (int)post('evidence_id');
        $view = post('view');

        try {
            $db = getDB();
            $stmt = $db->prepare('SELECT file_path FROM audit_evidence WHERE id = ?');
            $stmt->execute([$evidenceId]);
            $evidenceData = $stmt->fetch();

            $config = require __DIR__ . '/config/app.php';
            $filePath = $config['upload_dir'] . $evidenceData['file_path'];

            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $stmt = $db->prepare('DELETE FROM audit_evidence WHERE id = ?');
            $stmt->execute([$evidenceId]);
            setFlash('success', 'Evidence deleted.');
            header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'An error occurred.');
            header('Location: /modules/audits/view.php?id=' . $view . '&tab=evidence');
            exit;
        }
    }

    // Handle Findings Management POST
    if ($action === 'create_finding' || $action === 'update_finding' || $action === 'update_finding_status' || $action === 'delete_finding' || $action === 'generate_from_audit') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        if ($action === 'create_finding') {
            $auditSessionId = (int)post('audit_session_id');
            $assetId = post('asset_id') ?: null;
            $controlId = post('control_id') ?: null;
            $findingTitle = trim(post('finding_title'));
            $issueDescription = trim(post('issue_description'));
            $riskDescription = trim(post('risk_description'));
            $recommendation = trim(post('recommendation'));
            $severity = post('severity');
            $audit = post('audit');

            $errors = [];
            if (empty($auditSessionId)) $errors[] = 'Audit session is required.';
            if (empty($findingTitle)) $errors[] = 'Finding title is required.';
            if (empty($issueDescription)) $errors[] = 'Issue description is required.';
            if (!in_array($severity, ['low', 'medium', 'high', 'critical'])) $errors[] = 'Invalid severity.';

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=findings&action=create' . ($audit ? '&audit=' . $audit : ''));
                exit;
            }

            try {
                $db = getDB();
                $stmt = $db->prepare('
                    INSERT INTO findings (audit_session_id, asset_id, control_id, finding_title, issue_description, risk_description, recommendation, severity)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $auditSessionId, $assetId, $controlId, $findingTitle, $issueDescription, $riskDescription, $recommendation, $severity
                ]);
                setFlash('success', 'Finding created successfully.');
                header('Location: /?page=findings' . ($audit ? '&audit=' . $audit : ''));
                exit;
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred. Please try again.');
                header('Location: /?page=findings&action=create' . ($audit ? '&audit=' . $audit : ''));
                exit;
            }
        }

        elseif ($action === 'update_finding') {
            $findingId = (int)post('finding_id');
            $audit = post('audit');
            $auditSessionId = (int)post('audit_session_id');
            $assetId = post('asset_id') ?: null;
            $controlId = post('control_id') ?: null;
            $findingTitle = trim(post('finding_title'));
            $issueDescription = trim(post('issue_description'));
            $riskDescription = trim(post('risk_description'));
            $recommendation = trim(post('recommendation'));
            $severity = post('severity');

            $errors = [];
            if (empty($auditSessionId)) $errors[] = 'Audit session is required.';
            if (empty($findingTitle)) $errors[] = 'Finding title is required.';
            if (empty($issueDescription)) $errors[] = 'Issue description is required.';
            if (!in_array($severity, ['low', 'medium', 'high', 'critical'])) $errors[] = 'Invalid severity.';

            if (!empty($errors)) {
                setFlash('error', implode(' ', $errors));
                header('Location: /?page=findings&action=edit&id=' . $findingId . ($audit ? '&audit=' . $audit : ''));
                exit;
            }

            try {
                $db = getDB();
                $stmt = $db->prepare('
                    UPDATE findings SET
                        audit_session_id = ?, asset_id = ?, control_id = ?, finding_title = ?,
                        issue_description = ?, risk_description = ?, recommendation = ?, severity = ?
                    WHERE id = ?
                ');
                $stmt->execute([
                    $auditSessionId, $assetId, $controlId, $findingTitle, $issueDescription, $riskDescription, $recommendation, $severity, $findingId
                ]);
                setFlash('success', 'Finding updated successfully.');
                header('Location: /?page=findings' . ($audit ? '&audit=' . $audit : ''));
                exit;
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred.');
                header('Location: /?page=findings&action=edit&id=' . $findingId . ($audit ? '&audit=' . $audit : ''));
                exit;
            }
        }

        elseif ($action === 'update_finding_status') {
            $findingId = (int)post('finding_id');
            $status = post('status');

            if (in_array($status, ['open', 'in_progress', 'resolved', 'accepted'])) {
                try {
                    $db = getDB();
                    $stmt = $db->prepare('
                        UPDATE findings SET status = ?, resolved_at = CASE WHEN ? = "resolved" THEN NOW() ELSE NULL END WHERE id = ?
                    ');
                    $stmt->execute([$status, $status, $findingId]);
                    setFlash('success', 'Finding status updated.');
                    header('Location: /?page=findings');
                    exit;
                } catch (PDOException $e) {
                    setFlash('error', 'An error occurred.');
                    header('Location: /?page=findings');
                    exit;
                }
            }
        }

        elseif ($action === 'delete_finding') {
            $id = post('id');
            try {
                $db = getDB();
                $stmt = $db->prepare('DELETE FROM findings WHERE id = ?');
                $stmt->execute([$id]);
                setFlash('success', 'Finding deleted successfully.');
                header('Location: /?page=findings');
                exit;
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred.');
                header('Location: /?page=findings');
                exit;
            }
        }

        elseif ($action === 'generate_from_audit') {
            $auditId = post('audit');
            if ($auditId) {
                try {
                    $db = getDB();

                    // Get non-compliant controls
                    $stmt = $db->prepare('
                        SELECT ar.*, ac.control_name, a.asset_name
                        FROM audit_results ar
                        JOIN audit_controls ac ON ar.control_id = ac.id
                        LEFT JOIN assets a ON ar.asset_id = a.id
                        WHERE ar.audit_session_id = ? AND ar.compliance_status = "non_compliant"
                    ');
                    $stmt->execute([$auditId]);
                    $nonCompliant = $stmt->fetchAll();

                    foreach ($nonCompliant as $nc) {
                        $stmt = $db->prepare('
                            INSERT INTO findings (audit_session_id, asset_id, control_id, finding_title, issue_description, recommendation, severity)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $auditId,
                            $nc['asset_id'],
                            $nc['control_id'],
                            'Non-Compliant: ' . $nc['control_name'],
                            'The control "' . $nc['control_name'] . '" was found to be non-compliant during the audit.' . ($nc['asset_name'] ? ' This affects the asset: ' . $nc['asset_name'] : ''),
                            'Review and implement the control according to ISO 27001 requirements.',
                            'high'
                        ]);
                    }

                    // Get critical/high risks
                    $stmt = $db->prepare('
                        SELECT a.id as asset_id, v.vuln_name, v.description, v.suggested_control
                        FROM asset_vulnerabilities av
                        JOIN vulnerabilities v ON av.vulnerability_id = v.id
                        JOIN assets a ON av.asset_id = a.id
                        JOIN audit_sessions au ON a.organization_id = au.organization_id
                        WHERE au.id = ? AND av.status = "identified" AND v.risk_level IN ("critical", "high")
                    ');
                    $stmt->execute([$auditId]);
                    $risks = $stmt->fetchAll();

                    foreach ($risks as $risk) {
                        $stmt = $db->prepare('
                            INSERT INTO findings (audit_session_id, asset_id, finding_title, issue_description, risk_description, recommendation, severity)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $auditId,
                            $risk['asset_id'],
                            'High Risk Vulnerability: ' . $risk['vuln_name'],
                            'A ' . strtolower($risk['vuln_name']) . ' was identified in the asset.',
                            $risk['description'],
                            $risk['suggested_control'] ?: 'Implement appropriate security controls.',
                            'critical'
                        ]);
                    }

                    setFlash('success', 'Findings generated: ' . count($nonCompliant) . ' from controls, ' . count($risks) . ' from risks.');
                    header('Location: /?page=findings&audit=' . $auditId);
                    exit;
                } catch (PDOException $e) {
                    setFlash('error', 'An error occurred.');
                    header('Location: /?page=findings&audit=' . $auditId);
                    exit;
                }
            }
        }
    }

    // Handle Report Generation POST
    if ($action === 'generate_report') {
        require_once __DIR__ . '/includes/db.php';
        require_once __DIR__ . '/includes/auth.php';
        requireAnyRole(['admin', 'auditor']);

        $id = post('id');

        try {
            $db = getDB();

            // Get audit session data
            $stmt = $db->prepare('
                SELECT a.*, o.name as org_name, o.business_sector, o.num_employees, o.system_type, o.exposure_level,
                       u.full_name as auditor_name
                FROM audit_sessions a
                JOIN organizations o ON a.organization_id = o.id
                JOIN users u ON a.auditor_id = u.id
                WHERE a.id = ?
            ');
            $stmt->execute([$id]);
            $audit = $stmt->fetch();

            if ($audit) {
                // Get compliance data
                $stmt = $db->prepare('
                    SELECT
                        SUM(CASE WHEN compliance_status = "compliant" THEN 1 ELSE 0 END) as compliant,
                        SUM(CASE WHEN compliance_status = "partially_compliant" THEN 1 ELSE 0 END) as partial,
                        SUM(CASE WHEN compliance_status = "non_compliant" THEN 1 ELSE 0 END) as non_compliant,
                        SUM(CASE WHEN compliance_status = "not_applicable" THEN 1 ELSE 0 END) as na,
                        COUNT(*) as total
                    FROM audit_results WHERE audit_session_id = ?
                ');
                $stmt->execute([$id]);
                $compliance = $stmt->fetch();

                $applicable = $compliance['total'] - $compliance['na'];
                $compliancePct = $applicable > 0 ? ($compliance['compliant'] / $applicable) * 100 : 0;

                // Get findings
                $stmt = $db->prepare('
                    SELECT f.*, a.asset_name, c.control_name
                    FROM findings f
                    LEFT JOIN assets a ON f.asset_id = a.id
                    LEFT JOIN audit_controls c ON f.control_id = c.id
                    WHERE f.audit_session_id = ?
                    ORDER BY
                        CASE f.severity WHEN "critical" THEN 1 WHEN "high" THEN 2 WHEN "medium" THEN 3 WHEN "low" THEN 4 END,
                        f.created_at DESC
                ');
                $stmt->execute([$id]);
                $findings = $stmt->fetchAll();

                // Get risk summary
                $stmt = $db->prepare('
                    SELECT
                        SUM(CASE WHEN v.risk_level = "critical" THEN 1 ELSE 0 END) as critical,
                        SUM(CASE WHEN v.risk_level = "high" THEN 1 ELSE 0 END) as high,
                        SUM(CASE WHEN v.risk_level = "medium" THEN 1 ELSE 0 END) as medium,
                        SUM(CASE WHEN v.risk_level = "low" THEN 1 ELSE 0 END) as low
                    FROM asset_vulnerabilities av
                    JOIN vulnerabilities v ON av.vulnerability_id = v.id
                    JOIN assets a ON av.asset_id = a.id
                    WHERE a.organization_id = ? AND av.status = "identified"
                ');
                $stmt->execute([$audit['organization_id']]);
                $risks = $stmt->fetch();

                // Get assets
                $stmt = $db->prepare('SELECT * FROM assets WHERE organization_id = ? ORDER BY criticality_score DESC');
                $stmt->execute([$audit['organization_id']]);
                $assets = $stmt->fetchAll();

                // Generate AI executive summary
                $executiveSummary = generateExecutiveSummary($audit, $compliancePct, $findings, $risks);

                // Determine audit opinion
                $highRisks = ($risks['critical'] ?? 0) + ($risks['high'] ?? 0);
                if ($compliancePct >= 85 && $highRisks === 0) {
                    $opinion = 'secure';
                    $opinionText = 'SECURE';
                    $opinionDesc = 'The organization demonstrates a strong security posture with adequate controls in place.';
                } elseif ($compliancePct >= 60) {
                    $opinion = 'acceptable_risk';
                    $opinionText = 'ACCEPTABLE RISK';
                    $opinionDesc = 'The organization has an acceptable security posture but should address identified gaps.';
                } else {
                    $opinion = 'needs_immediate_action';
                    $opinionText = 'NEEDS IMMEDIATE ACTION';
                    $opinionDesc = 'The organization faces significant security risks requiring immediate attention.';
                }

                // Store report data in session for view
                $_SESSION['report_data'] = [
                    'audit' => $audit,
                    'compliance' => $compliance,
                    'compliance_percentage' => $compliancePct,
                    'findings' => $findings,
                    'risks' => $risks,
                    'assets' => $assets,
                    'executive_summary' => $executiveSummary,
                    'opinion' => $opinion,
                    'opinion_text' => $opinionText,
                    'opinion_desc' => $opinionDesc,
                    'generated_at' => date('Y-m-d H:i:s'),
                ];

                // Save to database
                $stmt = $db->prepare('
                    INSERT INTO audit_reports (audit_session_id, report_type, compliance_percentage, final_opinion,
                            total_critical_risks, total_high_risks, generated_by)
                    VALUES (?, "final", ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $id, $compliancePct, $opinion, $risks['critical'] ?? 0, $risks['high'] ?? 0, getCurrentUserId()
                ]);

                header('Location: /modules/reports/view.php?id=' . $id);
                exit;
            }
        } catch (PDOException $e) {
            setFlash('error', 'An error occurred while generating the report.');
            header('Location: /?page=reports');
            exit;
        }
    }
}

// Generate AI-assisted executive summary
function generateExecutiveSummary($audit, $compliancePct, $findings, $risks) {
    $summary = "This security audit report for " . $audit['org_name'] . " was conducted on " . date('F d, Y', strtotime($audit['created_at'])) . ". ";
    $summary .= "The audit assessed the organization's information security controls against ISO 27001 standards.\\n\\n";
    
    // Compliance assessment
    if ($compliancePct >= 85) {
        $summary .= "The organization demonstrates a STRONG compliance posture with " . number_format($compliancePct, 1) . "% of applicable controls implemented effectively. ";
    } elseif ($compliancePct >= 60) {
        $summary .= "The organization demonstrates a MODERATE compliance posture with " . number_format($compliancePct, 1) . "% of applicable controls implemented. ";
    } else {
        $summary .= "The organization demonstrates a WEAK compliance posture with only " . number_format($compliancePct, 1) . "% of applicable controls implemented. ";
    }
    
    // Risk assessment
    $totalRisks = ($risks['critical'] ?? 0) + ($risks['high'] ?? 0) + ($risks['medium'] ?? 0) + ($risks['low'] ?? 0);
    if ($totalRisks > 0) {
        $summary .= "\\n\\nA total of " . $totalRisks . " vulnerabilities were identified. ";
        if ($risks['critical'] > 0) {
            $summary .= "CRITICAL: " . $risks['critical'] . " vulnerabilities require immediate attention. ";
        }
        if ($risks['high'] > 0) {
            $summary .= "HIGH: " . $risks['high'] . " vulnerabilities should be addressed promptly. ";
        }
    }
    
    // Findings
    if (count($findings) > 0) {
        $summary .= "\\n\\n" . count($findings) . " audit findings were documented during this assessment. ";
        $criticalFindings = count(array_filter($findings, fn($f) => $f['severity'] === 'critical'));
        $highFindings = count(array_filter($findings, fn($f) => $f['severity'] === 'high'));
        if ($criticalFindings > 0 || $highFindings > 0) {
            $summary .= "Priority should be given to resolving " . ($criticalFindings + $highFindings) . " critical/high severity findings. ";
        }
    }
    
    $summary .= "\\n\\nIt is recommended that management review all findings and implement the suggested remediation actions within the specified timeframes.";
    
    return $summary;
}

// Get page from query parameter
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Sanitize page name - allow only alphanumeric and underscore
$page = preg_replace('/[^a-z0-9_]/i', '', $page);

// Whitelist of allowed pages
$allowedPages = [
    'dashboard',
    'organizations',
    'assets',
    'vulnerabilities',
    'risk',
    'audit',
    'findings',
    'reports',
    'users',
    'ai'
];

// Check if page is allowed
if (!in_array($page, $allowedPages)) {
    $page = '404';
}

// Role-based access control
$roleRestrictions = [
    'users' => ['admin'],
    'organizations' => ['admin', 'auditor'],
    'assets' => ['admin', 'auditor'],
    'vulnerabilities' => ['admin', 'auditor'],
    'risk' => ['admin', 'auditor'],
    'audit' => ['admin', 'auditor'],
    'findings' => ['admin', 'auditor'],
    'reports' => ['admin', 'auditor'],
    'ai' => ['admin', 'auditor'],
];

// Check if user has required role for the page
if (isset($roleRestrictions[$page]) && !hasAnyRole($roleRestrictions[$page])) {
    // Redirect to 403 page with role info
    header('Location: /?page=403&role=' . implode(',', $roleRestrictions[$page]) . '&page=' . $page);
    exit;
}

// Build page file path securely
$pageFile = __DIR__ . '/pages/' . $page . '.php';

// Prevent directory traversal - ensure file is within pages directory
$realPath = realpath($pageFile);
$pagesDir = realpath(__DIR__ . '/pages');
if ($realPath === false || strpos($realPath, $pagesDir) !== 0) {
    $page = '404';
    $pageFile = __DIR__ . '/pages/404.php';
}

// Set page title
$pageTitles = [
    'dashboard' => 'Dashboard',
    'organizations' => 'Organizations',
    'assets' => 'Asset Inventory',
    'risk' => 'Risk Assessment',
    'audit' => 'Security Audit',
    'findings' => 'Audit Findings',
    'reports' => 'Audit Reports',
    'users' => 'User Management',
    'ai' => 'AI Assistant',
    '403' => 'Access Denied',
    '404' => 'Page Not Found'
];

$pageTitle = $pageTitles[$page] ?? 'Dashboard';
$showSidebar = true;

// Set flag to tell modules they're being loaded via router (don't include header/footer)
$routerLoaded = true;

// Include header
include __DIR__ . '/includes/header.php';
?>

<!-- Main Content Area -->
<div class="py-6">
    <div class="max-w-7xl mx-auto">
        <?php
        // Include page content
        include $pageFile;
        ?>
    </div>
</div>

<?php
// Include footer
include __DIR__ . '/includes/footer.php';
