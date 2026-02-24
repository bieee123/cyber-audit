<?php
/**
 * Security Audit Sessions - Module 6: Control Audit Checklist
 * View and manage audit sessions
 *
 * NOTE: POST handling is done in index.php router
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$pageTitle = 'Security Audits';
$action = get('action');
$id = get('id');
$orgId = get('org');

// Get audit for editing/viewing
$editAudit = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM audit_sessions WHERE id = ?');
        $stmt->execute([$id]);
        $editAudit = $stmt->fetch();
    } catch (PDOException $e) {
        setFlash('error', 'Audit session not found.');
        header('Location: /?page=audit');
        exit;
    }
}

// Get audit sessions
try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    $sql = 'SELECT a.*, o.name as org_name, u.full_name as auditor_name 
            FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            JOIN users u ON a.auditor_id = u.id';
    $params = [];
    
    if ($orgId) {
        $sql .= ' WHERE a.organization_id = ?';
        $params[] = $orgId;
    }
    
    $sql .= ' ORDER BY a.created_at DESC';
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $audits = $stmt->fetchAll();
} catch (PDOException $e) {
    $audits = [];
}

// Get organizations for filter
try {
    $db = getDB();
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT id, name FROM organizations ORDER BY name');
    } else {
        $stmt = $db->prepare('
            SELECT o.id, o.name FROM organizations o
            INNER JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY o.name
        ');
        $stmt->execute([$userId]);
    }
    $organizations = $stmt->fetchAll();
} catch (PDOException $e) {
    $organizations = [];
}

// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/header.php';
endif;
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-clipboard-check mr-3"></i>Security Audit Sessions
        </h1>
        <?php if ($action !== 'create'): ?>
        <a href="/?page=audit&action=create" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-plus mr-2"></i>New Audit Session
        </a>
        <?php endif; ?>
    </div>
    
    <?php if ($action === 'create'): ?>
    <!-- Create Audit Session Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4">Create New Audit Session</h2>

        <form method="POST" action="/?page=audit">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="create_audit">
            <?php if ($orgId): ?>
            <input type="hidden" name="org" value="<?= $orgId ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Organization *</label>
                    <select name="organization_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select Organization...</option>
                        <?php foreach ($organizations as $org): ?>
                        <option value="<?= $org['id'] ?>" <?= post('organization_id') == $org['id'] ? 'selected' : '' ?>>
                            <?= e($org['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Session Name *</label>
                    <input type="text" name="session_name" value="<?= e(post('session_name') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" 
                           placeholder="e.g., Q1 2026 Security Audit" required>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Scope Description</label>
                    <textarea name="scope_description" rows="3" 
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Describe the scope of this audit session..."><?= e(post('scope_description') ?? '') ?></textarea>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Start Date</label>
                    <input type="date" name="start_date" value="<?= e(post('start_date') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">End Date</label>
                    <input type="date" name="end_date" value="<?= e(post('end_date') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>Create Session
                </button>
                <a href="/?page=audit<?= $orgId ? '&org=' . $orgId : '' ?>" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <?php else: ?>
    <!-- Filter -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="/?page=audit" class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Organization</label>
                <select name="org" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Organizations</option>
                    <?php foreach ($organizations as $org): ?>
                    <option value="<?= $org['id'] ?>" <?= $orgId == $org['id'] ? 'selected' : '' ?>>
                        <?= e($org['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>
    
    <!-- Audit Sessions Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Session</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Organization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Auditor</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date Range</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($audits as $audit): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= e($audit['session_name']) ?></div>
                        <?php if ($audit['scope_description']): ?>
                        <div class="text-sm text-gray-500"><?= e(substr($audit['scope_description'], 0, 50)) ?>...</div>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-500"><?= e($audit['org_name']) ?></td>
                    <td class="px-6 py-4 text-gray-500"><?= e($audit['auditor_name']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            <?= $audit['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                               ($audit['status'] === 'in_progress' ? 'bg-blue-100 text-blue-800' : 
                               ($audit['status'] === 'planning' ? 'bg-gray-100 text-gray-800' : 'bg-gray-100 text-gray-800')) ?>">
                            <?= e(ucfirst(str_replace('_', ' ', $audit['status']))) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?php if ($audit['start_date']): ?>
                        <?= formatDate($audit['start_date'], 'M d, Y') ?>
                        <?php if ($audit['end_date']): ?>
                        - <?= formatDate($audit['end_date'], 'M d, Y') ?>
                        <?php endif; ?>
                        <?php else: ?>
                        Not set
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="/modules/audits/view.php?id=<?= $audit['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-eye mr-1"></i>View
                        </a>
                        <?php if ($audit['status'] !== 'completed'): ?>
                        <form method="POST" action="/?page=audit" class="inline mr-3" onsubmit="return confirm('Mark this audit as completed?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="complete_audit">
                            <input type="hidden" name="id" value="<?= $audit['id'] ?>">
                            <button type="submit" class="text-green-600 hover:text-green-900">
                                <i class="fas fa-check mr-1"></i>Complete
                            </button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" action="/?page=audit" class="inline" onsubmit="return confirm('Are you sure you want to delete this audit session?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="delete_audit">
                            <input type="hidden" name="id" value="<?= $audit['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($audits)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-clipboard-check text-6xl mb-4 text-gray-300"></i>
            <p>No audit sessions found. Create your first audit session to get started.</p>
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
