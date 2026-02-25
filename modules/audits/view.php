<?php
/**
 * Audit Session View - Module 6 & 7: Control Checklist & Evidence Collection
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$id = get('id');
$tab = get('tab') ?: 'checklist';

if (!$id) {
    header('Location: /?page=audit');
    exit;
}

try {
    $db = getDB();

    // Get audit session
    $stmt = $db->prepare('
        SELECT a.*, o.name as org_name, o.exposure_level, u.full_name as auditor_name
        FROM audit_sessions a
        JOIN organizations o ON a.organization_id = o.id
        JOIN users u ON a.auditor_id = u.id
        WHERE a.id = ?
    ');
    $stmt->execute([$id]);
    $audit = $stmt->fetch();

    if (!$audit) {
        setFlash('error', 'Audit session not found.');
        header('Location: /?page=audit');
        exit;
    }
    
    // Get assets for this organization
    $stmt = $db->prepare('SELECT id, asset_name FROM assets WHERE organization_id = ? ORDER BY asset_name');
    $stmt->execute([$audit['organization_id']]);
    $assets = $stmt->fetchAll();
    
    // Get audit results with controls
    $stmt = $db->prepare('
        SELECT ar.*, ac.control_code, ac.control_name, ac.iso_category, ac.description, ac.audit_procedure
        FROM audit_results ar
        JOIN audit_controls ac ON ar.control_id = ac.id
        WHERE ar.audit_session_id = ?
        ORDER BY ac.iso_category, ac.control_code
    ');
    $stmt->execute([$id]);
    $results = $stmt->fetchAll();
    
    // Get evidence for this session
    $stmt = $db->prepare('
        SELECT e.*, u.full_name as uploaded_by_name, ar.control_id
        FROM audit_evidence e
        JOIN users u ON e.uploaded_by = u.id
        LEFT JOIN audit_results ar ON e.audit_result_id = ar.id
        WHERE e.audit_session_id = ?
        ORDER BY e.uploaded_at DESC
    ');
    $stmt->execute([$id]);
    $evidence = $stmt->fetchAll();
    
    // Calculate compliance
    $compliantCount = 0;
    $partiallyCount = 0;
    $nonCompliantCount = 0;
    $notApplicableCount = 0;
    $totalCount = 0;
    
    foreach ($results as $result) {
        $totalCount++;
        switch ($result['compliance_status']) {
            case 'compliant': $compliantCount++; break;
            case 'partially_compliant': $partiallyCount++; break;
            case 'non_compliant': $nonCompliantCount++; break;
            case 'not_applicable': $notApplicableCount++; break;
        }
    }
    
    $applicableCount = $totalCount - $notApplicableCount;
    $compliancePercentage = $applicableCount > 0 ? ($compliantCount / $applicableCount) * 100 : 0;

} catch (PDOException $e) {
    setFlash('error', 'An error occurred.');
    header('Location: /?page=audit');
    exit;
}

// Handle auto-generate checklist from vulnerabilities (Module 4.5)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'auto_generate_checklist') {
    $csrfToken = post('csrf_token');
    
    if (verifyCSRFToken($csrfToken)) {
        try {
            $db = getDB();
            $generatedCount = 0;
            
            // Get all vulnerabilities for assets in this organization
            $stmt = $db->prepare('
                SELECT DISTINCT v.id, v.vuln_name, v.vuln_code, v.related_control_codes, v.suggested_control
                FROM vulnerabilities v
                INNER JOIN asset_vulnerabilities av ON v.id = av.vulnerability_id
                INNER JOIN assets a ON av.asset_id = a.id
                WHERE a.organization_id = ? AND av.status = "identified"
            ');
            $stmt->execute([$audit['organization_id']]);
            $vulnerabilities = $stmt->fetchAll();
            
            // Get existing controls for this audit
            $stmt = $db->prepare('SELECT control_id FROM audit_results WHERE audit_session_id = ?');
            $stmt->execute([$id]);
            $existingControls = array_column($stmt->fetchAll(), 'control_id');
            
            // Get all controls mapped from vulnerabilities
            $allControlCodes = [];
            foreach ($vulnerabilities as $vuln) {
                if (!empty($vuln['related_control_codes'])) {
                    $codes = explode(',', $vuln['related_control_codes']);
                    foreach ($codes as $code) {
                        $allControlCodes[trim($code)] = true;
                    }
                }
            }
            
            // For each control code, find the control and add to audit if not exists
            foreach (array_keys($allControlCodes) as $controlCode) {
                $stmt = $db->prepare('SELECT id FROM audit_controls WHERE control_code = ?');
                $stmt->execute([$controlCode]);
                $control = $stmt->fetch();
                
                if ($control && !in_array($control['id'], $existingControls)) {
                    $stmt = $db->prepare('
                        INSERT INTO audit_results (audit_session_id, control_id, compliance_status, assessed_by)
                        VALUES (?, ?, "partially_compliant", ?)
                    ');
                    $stmt->execute([$id, $control['id'], getCurrentUserId()]);
                    $generatedCount++;
                    $existingControls[] = $control['id'];
                }
            }
            
            setFlash('success', "Auto-generated {$generatedCount} checklist items from identified vulnerabilities!");
            header('Location: /modules/audits/view.php?id=' . $id . '&tab=checklist');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'An error occurred while generating checklist.');
        }
    }
}

// Handle updating audit result
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'update_result') {
    $csrfToken = post('csrf_token');
    
    if (verifyCSRFToken($csrfToken)) {
        $resultId = (int)post('result_id');
        $status = post('compliance_status');
        $notes = trim(post('notes'));
        $assetId = post('asset_id') ?: null;
        
        if (in_array($status, ['compliant', 'partially_compliant', 'non_compliant', 'not_applicable'])) {
            try {
                $stmt = $db->prepare('
                    UPDATE audit_results 
                    SET compliance_status = ?, notes = ?, asset_id = ?
                    WHERE id = ?
                ');
                $stmt->execute([$status, $notes, $assetId, $resultId]);
                setFlash('success', 'Audit result updated.');
                header('Location: /modules/audits/view.php?id=' . $id . '&tab=' . $tab);
                exit;
            } catch (PDOException $e) {
                setFlash('error', 'An error occurred.');
            }
        }
    }
}

// Handle evidence upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'upload_evidence') {
    $csrfToken = post('csrf_token');
    
    if (verifyCSRFToken($csrfToken)) {
        $resultId = post('result_id') ?: null;
        $evidenceType = post('evidence_type');
        $description = trim(post('description'));
        
        $config = require __DIR__ . '/../../config/app.php';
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
                        $stmt = $db->prepare('
                            INSERT INTO audit_evidence (audit_session_id, audit_result_id, evidence_type, file_name, file_path, file_size, mime_type, description, uploaded_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $id,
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
                        header('Location: /modules/audits/view.php?id=' . $id . '&tab=evidence');
                        exit;
                    } else {
                        setFlash('error', 'Failed to upload file.');
                    }
                } catch (PDOException $e) {
                    setFlash('error', 'An error occurred.');
                }
            } else {
                setFlash('error', 'Invalid file type or size exceeds limit (max 10MB).');
            }
        } else {
            setFlash('error', 'Please select a file to upload.');
        }
    }
}

// Handle evidence deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete_evidence') {
    $csrfToken = post('csrf_token');
    
    if (verifyCSRFToken($csrfToken)) {
        $evidenceId = (int)post('evidence_id');
        
        try {
            $stmt = $db->prepare('SELECT file_path FROM audit_evidence WHERE id = ?');
            $stmt->execute([$evidenceId]);
            $evidenceData = $stmt->fetch();
            
            $config = require __DIR__ . '/../../config/app.php';
            $filePath = $config['upload_dir'] . $evidenceData['file_path'];
            
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            $stmt = $db->prepare('DELETE FROM audit_evidence WHERE id = ?');
            $stmt->execute([$evidenceId]);
            setFlash('success', 'Evidence deleted.');
            header('Location: /modules/audits/view.php?id=' . $id . '&tab=evidence');
            exit;
        } catch (PDOException $e) {
            setFlash('error', 'An error occurred.');
        }
    }
}

$pageTitle = e($audit['session_name']) . ' - Audits';

// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/header.php';
endif;
?>

<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="/?page=audit" class="text-blue-600 hover:underline">
            <i class="fas fa-arrow-left mr-2"></i>Back to Audits
        </a>
    </div>
    
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <div class="flex justify-between items-start">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2"><?= e($audit['session_name']) ?></h1>
                <p class="text-gray-600">
                    <i class="fas fa-building mr-2"></i><?= e($audit['org_name']) ?>
                    <span class="mx-3">•</span>
                    <i class="fas fa-user mr-2"></i><?= e($audit['auditor_name']) ?>
                </p>
                <?php if ($audit['scope_description']): ?>
                <p class="text-gray-600 mt-2"><?= nl2br(e($audit['scope_description'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="text-right">
                <span class="px-4 py-2 text-sm font-semibold rounded-full
                    <?= $audit['status'] === 'completed' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?>">
                    <?= e(ucfirst(str_replace('_', ' ', $audit['status']))) ?>
                </span>
                <div class="mt-3">
                    <span class="text-sm text-gray-500">Compliance Score</span>
                    <div class="text-3xl font-bold <?= getComplianceClass($compliancePercentage) ?>">
                        <span class="compliance-percentage"><?= formatNumber($compliancePercentage, 1) ?>%</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="mt-4">
            <div class="flex justify-between text-sm mb-1">
                <span>Compliance Progress</span>
                <span class="compliance-counts"><?= $compliantCount ?> / <?= $applicableCount ?> controls</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-3">
                <div class="compliance-progress-bar h-3 rounded-full transition-all
                    <?= $compliancePercentage >= 85 ? 'bg-green-500' : ($compliancePercentage >= 60 ? 'bg-yellow-500' : 'bg-red-500') ?>"
                     style="width: <?= $compliancePercentage ?>%"></div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="flex border-b mb-6">
        <a href="/modules/audits/view.php?id=<?= $id ?>&tab=checklist"
           class="px-6 py-3 font-medium <?= $tab === 'checklist' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
            <i class="fas fa-list-check mr-2"></i>Control Checklist
        </a>
        <a href="/modules/audits/view.php?id=<?= $id ?>&tab=evidence"
           class="px-6 py-3 font-medium <?= $tab === 'evidence' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
            <i class="fas fa-folder-open mr-2"></i>Evidence (<?= count($evidence) ?>)
        </a>
    </div>

    <?php if ($tab === 'checklist'): ?>
    <!-- Control Checklist -->
    <div>
        <!-- Module 4.5: Auto-generate checklist from vulnerabilities -->
        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-semibold text-purple-800">
                        <i class="fas fa-magic mr-2"></i>Auto-Generate Checklist from Vulnerabilities
                    </h3>
                    <p class="text-sm text-purple-700 mt-1">
                        Automatically create checklist items based on vulnerabilities identified in assets.
                    </p>
                </div>
                <form method="POST" onsubmit="return confirm('This will add checklist items for all controls related to identified vulnerabilities. Continue?')">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="auto_generate_checklist">
                    <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                        <i class="fas fa-bolt mr-2"></i>Generate Checklist
                    </button>
                </form>
            </div>
        </div>
        
        <?php if (empty($results)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-clipboard-list text-6xl mb-4 text-gray-300"></i>
            <p>No checklist items yet. Use the auto-generate button above or add controls manually.</p>
        </div>
        <?php endif; ?>
        <?php
        $currentCategory = '';
        foreach ($results as $result):
            if ($currentCategory !== $result['iso_category']):
                if ($currentCategory !== '') echo '</div>';
                $currentCategory = $result['iso_category'];
        ?>
        <!-- Category Header -->
        <div class="bg-gray-50 rounded-lg p-4 mt-6 sticky top-0 z-10">
            <h3 class="font-bold text-lg text-gray-800">
                <?= e($currentCategory) ?> - <?=
                    $currentCategory === 'A.5' ? 'Information Security Policies' :
                    ($currentCategory === 'A.6' ? 'Organization of Information Security' :
                    ($currentCategory === 'A.9' ? 'Access Control' :
                    ($currentCategory === 'A.12' ? 'Operations Security' : 'Incident Management')))
                ?>
            </h3>
        </div>
        <!-- Controls Container -->
        <div class="space-y-4 mb-6">
        <?php endif; ?>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" class="audit-control-form" data-result-id="<?= $result['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="action" value="update_result">
                <input type="hidden" name="result_id" value="<?= $result['id'] ?>">
                <input type="hidden" name="view" value="<?= $id ?>">
                <input type="hidden" name="tab" value="<?= $tab ?>">

                <div class="flex justify-between items-start mb-3">
                    <div>
                        <h4 class="font-semibold text-lg"><?= e($result['control_code']) ?> - <?= e($result['control_name']) ?></h4>
                        <p class="text-gray-600 text-sm mt-1"><?= nl2br(e($result['description'])) ?></p>
                        <?php if ($result['audit_procedure']): ?>
                        <p class="text-gray-500 text-sm mt-2"><strong>Procedure:</strong> <?= e($result['audit_procedure']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="save-status" data-result-id="<?= $result['id'] ?>"></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Compliance Status</label>
                        <select name="compliance_status" class="compliance-select w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" data-result-id="<?= $result['id'] ?>">
                            <option value="compliant" <?= $result['compliance_status'] === 'compliant' ? 'selected' : '' ?>>Compliant</option>
                            <option value="partially_compliant" <?= $result['compliance_status'] === 'partially_compliant' ? 'selected' : '' ?>>Partially Compliant</option>
                            <option value="non_compliant" <?= $result['compliance_status'] === 'non_compliant' ? 'selected' : '' ?>>Non-Compliant</option>
                            <option value="not_applicable" <?= $result['compliance_status'] === 'not_applicable' ? 'selected' : '' ?>>Not Applicable</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Related Asset (Optional)</label>
                        <select name="asset_id" class="asset-select w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" data-result-id="<?= $result['id'] ?>">
                            <option value="">None</option>
                            <?php foreach ($assets as $asset): ?>
                            <option value="<?= $asset['id'] ?>" <?= $result['asset_id'] == $asset['id'] ? 'selected' : '' ?>>
                                <?= e($asset['asset_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <div class="flex gap-2">
                            <input type="text" name="notes" value="<?= e($result['notes'] ?? '') ?>"
                                   class="notes-input flex-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                                   placeholder="Add notes..." data-result-id="<?= $result['id'] ?>">
                            <button type="button" class="save-notes-btn px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition" data-result-id="<?= $result['id'] ?>" title="Save notes">
                                <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
        <?php if ($currentCategory !== '') echo '</div>'; ?>
    </div>

    <!-- Toast Notification Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <script>
    // AJAX Control Update
    document.addEventListener('DOMContentLoaded', function() {
        const auditId = '<?= $id ?>';
        const tab = '<?= $tab ?>';

        // Show toast notification
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `px-4 py-3 rounded-lg shadow-lg text-white transform transition-all duration-300 translate-x-full ${
                type === 'success' ? 'bg-green-600' : 'bg-red-600'
            }`;
            toast.innerHTML = `
                <div class="flex items-center gap-2">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;
            container.appendChild(toast);

            // Animate in
            setTimeout(() => toast.classList.remove('translate-x-full'), 10);

            // Remove after 3 seconds
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Show loading state
        function showLoading(resultId) {
            const statusEl = document.querySelector(`.save-status[data-result-id="${resultId}"]`);
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-yellow-600 text-sm"><i class="fas fa-spinner fa-spin mr-1"></i>Saving...</span>';
            }
        }

        // Hide loading state
        function hideLoading(resultId) {
            const statusEl = document.querySelector(`.save-status[data-result-id="${resultId}"]`);
            if (statusEl) {
                statusEl.innerHTML = '';
            }
        }

        // Show saved state
        function showSaved(resultId) {
            const statusEl = document.querySelector(`.save-status[data-result-id="${resultId}"]`);
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-green-600 text-sm"><i class="fas fa-check-circle mr-1"></i>Saved</span>';
                setTimeout(() => hideLoading(resultId), 2000);
            }
        }

        // Update control via AJAX and refresh compliance
        function updateControl(resultId, formData) {
            showLoading(resultId);

            formData.append('view', auditId);
            formData.append('tab', tab);

            fetch('/?page=audit', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading(resultId);
                if (data.success) {
                    showToast('Control updated successfully!', 'success');
                    showSaved(resultId);
                    // Refresh compliance percentage
                    refreshCompliance();
                } else {
                    showToast(data.message || 'Failed to update control.', 'error');
                }
            })
            .catch(error => {
                hideLoading(resultId);
                showToast('Failed to update control. Please try again.', 'error');
                console.error('Error:', error);
            });
        }

        // Refresh compliance percentage after update
        function refreshCompliance() {
            const compliantCount = document.querySelectorAll('.compliance-select option[value="compliant"]:checked').length;
            const partiallyCount = document.querySelectorAll('.compliance-select option[value="partially_compliant"]:checked').length;
            const nonCompliantCount = document.querySelectorAll('.compliance-select option[value="non_compliant"]:checked').length;
            const notApplicableCount = document.querySelectorAll('.compliance-select option[value="not_applicable"]:checked').length;
            const totalCount = document.querySelectorAll('.compliance-select').length;
            
            const applicableCount = totalCount - notApplicableCount;
            const compliancePercentage = applicableCount > 0 ? (compliantCount / applicableCount) * 100 : 0;
            
            // Update compliance score display
            const scoreEl = document.querySelector('.compliance-percentage');
            if (scoreEl) {
                scoreEl.textContent = compliancePercentage.toFixed(1) + '%';
                // Update color class
                scoreEl.className = 'text-3xl font-bold ' + getComplianceClass(compliancePercentage);
            }
            
            // Update progress bar
            const progressBar = document.querySelector('.compliance-progress-bar');
            if (progressBar) {
                progressBar.style.width = compliancePercentage + '%';
                // Update color based on percentage
                if (compliancePercentage >= 85) {
                    progressBar.className = 'h-3 rounded-full bg-green-500 transition-all';
                } else if (compliancePercentage >= 60) {
                    progressBar.className = 'h-3 rounded-full bg-yellow-500 transition-all';
                } else {
                    progressBar.className = 'h-3 rounded-full bg-red-500 transition-all';
                }
            }
            
            // Update counts display
            const countsEl = document.querySelector('.compliance-counts');
            if (countsEl) {
                countsEl.textContent = compliantCount + ' / ' + applicableCount + ' controls';
            }
        }

        // Get compliance class based on percentage
        function getComplianceClass(percentage) {
            if (percentage >= 85) return 'text-green-600';
            if (percentage >= 60) return 'text-yellow-600';
            return 'text-red-600';
        }

        // Auto-submit on compliance status change
        document.querySelectorAll('.compliance-select').forEach(select => {
            select.addEventListener('change', function() {
                const resultId = this.dataset.resultId;
                const form = this.closest('form');
                const formData = new FormData(form);
                formData.append('compliance_status', this.value);
                updateControl(resultId, formData);
            });
        });

        // Auto-submit on asset change
        document.querySelectorAll('.asset-select').forEach(select => {
            select.addEventListener('change', function() {
                const resultId = this.dataset.resultId;
                const form = this.closest('form');
                const formData = new FormData(form);
                formData.append('asset_id', this.value);
                updateControl(resultId, formData);
            });
        });

        // Save notes on button click
        document.querySelectorAll('.save-notes-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const resultId = this.dataset.resultId;
                const form = this.closest('form');
                const notesInput = form.querySelector('.notes-input[data-result-id="' + resultId + '"]');
                const formData = new FormData(form);
                formData.append('notes', notesInput.value);
                updateControl(resultId, formData);
            });
        });

        // Save notes on Enter key
        document.querySelectorAll('.notes-input').forEach(input => {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.nextElementSibling.click();
                }
            });
        });
    });
    </script>

    <?php else: ?>
    <!-- Evidence Tab -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Upload Form -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-6 sticky top-6">
                <h3 class="text-lg font-semibold mb-4">
                    <i class="fas fa-upload mr-2"></i>Upload Evidence
                </h3>
                
                <form method="POST" enctype="multipart/form-data" action="/?page=audit">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="action" value="upload_evidence">
                    <input type="hidden" name="view" value="<?= $id ?>">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Evidence Type</label>
                        <select name="evidence_type" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                            <option value="">Select...</option>
                            <option value="screenshot">Screenshot</option>
                            <option value="document">Document (PDF)</option>
                            <option value="configuration">Configuration Export</option>
                            <option value="photo">Photo</option>
                            <option value="log">Log File</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Link to Control (Optional)</label>
                        <select name="result_id" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">None</option>
                            <?php foreach ($results as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= e($r['control_code']) ?> - <?= e($r['control_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">File</label>
                        <input type="file" name="file" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <p class="text-xs text-gray-500 mt-1">Max 10MB. Allowed: jpg, png, pdf, doc, docx, txt, log</p>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                                  placeholder="Describe this evidence..."></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-upload mr-2"></i>Upload
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Evidence List -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">
                    <i class="fas fa-folder-open mr-2"></i>Uploaded Evidence
                </h3>
                
                <?php if ($evidence): ?>
                <div class="space-y-3">
                    <?php foreach ($evidence as $e): ?>
                    <div class="border rounded-lg p-4 flex justify-between items-start">
                        <div class="flex items-start gap-3">
                            <div class="bg-gray-100 p-3 rounded">
                                <?php
                                $icon = 'fa-file';
                                if (in_array($e['evidence_type'], ['screenshot', 'photo'])) $icon = 'fa-image';
                                elseif ($e['evidence_type'] === 'document') $icon = 'fa-file-pdf';
                                elseif ($e['evidence_type'] === 'configuration') $icon = 'fa-cog';
                                elseif ($e['evidence_type'] === 'log') $icon = 'fa-file-code';
                                ?>
                                <i class="fas <?= $icon ?> text-2xl text-gray-600"></i>
                            </div>
                            <div>
                                <p class="font-medium"><?= e($e['file_name']) ?></p>
                                <p class="text-sm text-gray-500"><?= formatFileSize($e['file_size']) ?> • <?= e(ucfirst($e['evidence_type'])) ?></p>
                                <?php if ($e['description']): ?>
                                <p class="text-sm text-gray-600 mt-1"><?= e($e['description']) ?></p>
                                <?php endif; ?>
                                <p class="text-xs text-gray-400 mt-1">
                                    Uploaded by <?= e($e['uploaded_by_name']) ?> on <?= formatDate($e['uploaded_at'], 'M d, Y H:i') ?>
                                </p>
                                <?php if ($e['control_id']): ?>
                                <span class="inline-block mt-1 px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded">
                                    Linked to Control
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <a href="/assets/uploads/<?= e($e['file_path']) ?>" target="_blank"
                               class="text-blue-600 hover:text-blue-900 mr-3">
                                <i class="fas fa-download"></i>
                            </a>
                            <form method="POST" action="/?page=audit" class="inline" onsubmit="return confirm('Delete this evidence?')">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="action" value="delete_evidence">
                                <input type="hidden" name="evidence_id" value="<?= $e['id'] ?>">
                                <input type="hidden" name="view" value="<?= $id ?>">
                                <button type="submit" class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 text-center py-8">No evidence uploaded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php 
// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/footer.php';
endif;
?>
