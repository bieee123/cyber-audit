<?php
/**
 * Audit Findings - Module 9: Audit Findings Generator
 * View and manage audit findings
 * 
 * NOTE: POST handling is done in index.php router
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$pageTitle = 'Audit Findings';
$action = get('action');
$id = get('id');
$auditId = get('audit');

// Get finding for editing
$editFinding = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM findings WHERE id = ?');
        $stmt->execute([$id]);
        $editFinding = $stmt->fetch();
        if ($editFinding) {
            $auditId = $editFinding['audit_session_id'];
        }
    } catch (PDOException $e) {
        setFlash('error', 'Finding not found.');
        header('Location: /?page=findings');
        exit;
    }
}

// Get findings
try {
    $db = getDB();

    $sql = 'SELECT f.*, a.session_name as audit_name, o.name as org_name,
                   ast.asset_name, c.control_name
            FROM findings f
            JOIN audit_sessions a ON f.audit_session_id = a.id
            JOIN organizations o ON a.organization_id = o.id
            LEFT JOIN assets ast ON f.asset_id = ast.id
            LEFT JOIN audit_controls c ON f.control_id = c.id';
    $params = [];

    if ($auditId) {
        $sql .= ' WHERE f.audit_session_id = ?';
        $params[] = $auditId;
    }

    $sql .= ' ORDER BY
        CASE f.severity
            WHEN "critical" THEN 1
            WHEN "high" THEN 2
            WHEN "medium" THEN 3
            WHEN "low" THEN 4
        END,
        f.created_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $findings = $stmt->fetchAll();

    // Get summary (filtered by audit if selected)
    if ($auditId) {
        $stmt = $db->prepare('
            SELECT
                SUM(CASE WHEN severity = "critical" THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN severity = "high" THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN severity = "medium" THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN severity = "low" THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN status = "open" THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN status = "resolved" THEN 1 ELSE 0 END) as resolved
            FROM findings WHERE audit_session_id = ?
        ');
        $stmt->execute([$auditId]);
    } else {
        $stmt = $db->prepare('
            SELECT
                SUM(CASE WHEN severity = "critical" THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN severity = "high" THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN severity = "medium" THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN severity = "low" THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN status = "open" THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN status = "resolved" THEN 1 ELSE 0 END) as resolved
            FROM findings
        ');
        $stmt->execute();
    }
    $summary = $stmt->fetch();
    
} catch (PDOException $e) {
    $findings = [];
    $summary = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'open' => 0, 'resolved' => 0];
}

// Get audit sessions for filter
try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT id, session_name FROM audit_sessions ORDER BY session_name');
    } else {
        $stmt = $db->prepare('
            SELECT a.id, a.session_name FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY a.session_name
        ');
        $stmt->execute([$userId]);
    }
    $auditSessions = $stmt->fetchAll();
} catch (PDOException $e) {
    $auditSessions = [];
}

// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/header.php';
endif;
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-bug mr-3"></i>Audit Findings
        </h1>
        <?php if ($action !== 'create' && $action !== 'edit'): ?>
        <div class="flex gap-2">
            <?php if ($auditId): ?>
            <a href="/?page=findings&audit=<?= $auditId ?>&action=generate_from_audit"
               class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition"
               onclick="return confirm('Auto-generate findings from non-compliant controls and high risks?')">
                <i class="fas fa-magic mr-2"></i>Auto-Generate
            </a>
            <?php endif; ?>
            <a href="/?page=findings&action=create<?= $auditId ? '&audit=' . $auditId : '' ?>"
               class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>Add Finding
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
        <div class="bg-red-50 rounded-lg shadow p-4 border-l-4 border-red-500">
            <p class="text-red-600 text-sm">Critical</p>
            <p class="text-2xl font-bold text-red-700"><?= $summary['critical'] ?? 0 ?></p>
        </div>
        <div class="bg-orange-50 rounded-lg shadow p-4 border-l-4 border-orange-500">
            <p class="text-orange-600 text-sm">High</p>
            <p class="text-2xl font-bold text-orange-700"><?= $summary['high'] ?? 0 ?></p>
        </div>
        <div class="bg-yellow-50 rounded-lg shadow p-4 border-l-4 border-yellow-500">
            <p class="text-yellow-600 text-sm">Medium</p>
            <p class="text-2xl font-bold text-yellow-700"><?= $summary['medium'] ?? 0 ?></p>
        </div>
        <div class="bg-green-50 rounded-lg shadow p-4 border-l-4 border-green-500">
            <p class="text-green-600 text-sm">Low</p>
            <p class="text-2xl font-bold text-green-700"><?= $summary['low'] ?? 0 ?></p>
        </div>
        <div class="bg-blue-50 rounded-lg shadow p-4 border-l-4 border-blue-500">
            <p class="text-blue-600 text-sm">Open</p>
            <p class="text-2xl font-bold text-blue-700"><?= $summary['open'] ?? 0 ?></p>
        </div>
        <div class="bg-gray-50 rounded-lg shadow p-4 border-l-4 border-gray-500">
            <p class="text-gray-600 text-sm">Resolved</p>
            <p class="text-2xl font-bold text-gray-700"><?= $summary['resolved'] ?? 0 ?></p>
        </div>
    </div>
    
    <?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Finding Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4"><?= $action === 'create' ? 'Create New Finding' : 'Edit Finding' ?></h2>
        
        <form method="POST" action="/?page=findings">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update_finding' : 'create_finding' ?>">
            <?php if ($action === 'edit' && $id): ?>
            <input type="hidden" name="finding_id" value="<?= $id ?>">
            <?php endif; ?>
            <?php if ($auditId): ?>
            <input type="hidden" name="audit" value="<?= $auditId ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Audit Session *</label>
                    <select name="audit_session_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select Audit Session...</option>
                        <?php foreach ($auditSessions as $as): ?>
                        <option value="<?= $as['id'] ?>" 
                            <?= (post('audit_session_id') ?? $editFinding['audit_session_id'] ?? $auditId) == $as['id'] ? 'selected' : '' ?>>
                            <?= e($as['session_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Finding Title *</label>
                    <input type="text" name="finding_title" value="<?= e(post('finding_title') ?? $editFinding['finding_title'] ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Severity *</label>
                    <select name="severity" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="low" <?= (post('severity') ?? $editFinding['severity']) === 'low' ? 'selected' : '' ?>>Low</option>
                        <option value="medium" <?= (post('severity') ?? $editFinding['severity']) === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="high" <?= (post('severity') ?? $editFinding['severity']) === 'high' ? 'selected' : '' ?>>High</option>
                        <option value="critical" <?= (post('severity') ?? $editFinding['severity']) === 'critical' ? 'selected' : '' ?>>Critical</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Related Asset</label>
                    <select name="asset_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">None</option>
                        <?php
                        if ($auditId) {
                            $stmt = $db->prepare('SELECT id, asset_name FROM assets WHERE organization_id = (SELECT organization_id FROM audit_sessions WHERE id = ?)');
                            $stmt->execute([$auditId]);
                            $assets = $stmt->fetchAll();
                            foreach ($assets as $asset) {
                                echo '<option value="' . $asset['id'] . '"' . ((post('asset_id') ?? $editFinding['asset_id']) == $asset['id'] ? ' selected' : '') . '>' . e($asset['asset_name']) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Related Control</label>
                    <select name="control_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">None</option>
                        <?php
                        $stmt = $db->query('SELECT id, control_code, control_name FROM audit_controls ORDER BY control_code');
                        $controls = $stmt->fetchAll();
                        foreach ($controls as $control) {
                            echo '<option value="' . $control['id'] . '"' . ((post('control_id') ?? $editFinding['control_id']) == $control['id'] ? ' selected' : '') . '>' . e($control['control_code']) . ' - ' . e($control['control_name']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Issue Description *</label>
                    <textarea name="issue_description" rows="3" 
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required><?= e(post('issue_description') ?? $editFinding['issue_description'] ?? '') ?></textarea>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Risk Description</label>
                    <textarea name="risk_description" rows="2" 
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"><?= e(post('risk_description') ?? $editFinding['risk_description'] ?? '') ?></textarea>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Recommendation</label>
                    <textarea name="recommendation" rows="2" 
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"><?= e(post('recommendation') ?? $editFinding['recommendation'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>Save
                </button>
                <a href="index.php<?= $auditId ? '?audit=' . $auditId : '' ?>" 
                   class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
    
    <?php else: ?>
    <!-- Filter -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="/?page=findings" class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Audit Session</label>
                <select name="audit" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Audit Sessions</option>
                    <?php foreach ($auditSessions as $as): ?>
                    <option value="<?= $as['id'] ?>" <?= $auditId == $as['id'] ? 'selected' : '' ?>>
                        <?= e($as['session_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <?php if ($auditId): ?>
                <a href="/?page=findings" class="ml-2 bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Clear
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Findings Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Finding</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Audit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Severity</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($findings as $finding): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= e($finding['finding_title']) ?></div>
                        <div class="text-sm text-gray-500"><?= e(substr($finding['issue_description'], 0, 80)) ?>...</div>
                        <?php if ($finding['asset_name']): ?>
                        <span class="inline-block mt-1 px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded">
                            <?= e($finding['asset_name']) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-500">
                        <?= e($finding['audit_name']) ?>
                        <div class="text-xs text-gray-400"><?= e($finding['org_name']) ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 text-xs font-bold rounded-full 
                            <?= $finding['severity'] === 'critical' ? 'bg-red-600 text-white' : 
                               ($finding['severity'] === 'high' ? 'bg-orange-500 text-white' : 
                               ($finding['severity'] === 'medium' ? 'bg-yellow-500 text-black' : 'bg-green-500 text-white')) ?>">
                            <?= e(ucfirst($finding['severity'])) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <form method="POST" action="/?page=findings" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="update_finding_status">
                            <input type="hidden" name="finding_id" value="<?= $finding['id'] ?>">
                            <select name="status" onchange="this.form.submit()" class="text-sm border rounded px-2 py-1
                                <?= $finding['status'] === 'resolved' ? 'bg-green-100 text-green-800' :
                                   ($finding['status'] === 'in_progress' ? 'bg-blue-100 text-blue-800' :
                                   ($finding['status'] === 'accepted' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800')) ?>">
                                <option value="open" <?= $finding['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                <option value="in_progress" <?= $finding['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="resolved" <?= $finding['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                <option value="accepted" <?= $finding['status'] === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                            </select>
                        </form>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?= formatDate($finding['created_at'], 'M d, Y') ?>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="/?page=findings&action=edit&id=<?= $finding['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form method="POST" action="/?page=findings" class="inline" onsubmit="return confirm('Are you sure you want to delete this finding?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="delete_finding">
                            <input type="hidden" name="id" value="<?= $finding['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($findings)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-bug text-6xl mb-4 text-gray-300"></i>
            <p>No findings found. Create findings manually or auto-generate from an audit session.</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php 
// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/footer.php';
endif;
?>
