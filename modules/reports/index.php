<?php
/**
 * Report Generator - Module 11: PDF Report Export
 * Generate comprehensive audit reports
 * 
 * NOTE: POST handling is done in index.php router
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$pageTitle = 'Audit Reports';
$action = get('action');
$id = get('id');

// Get audit sessions
try {
    $db = getDB();
    $userId = getCurrentUserId();

    if (hasRole('admin')) {
        $stmt = $db->query('
            SELECT a.*, o.name as org_name,
                   (SELECT COUNT(*) FROM findings f WHERE f.audit_session_id = a.id) as finding_count
            FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            ORDER BY a.created_at DESC
        ');
    } else {
        $stmt = $db->prepare('
            SELECT a.*, o.name as org_name,
                   (SELECT COUNT(*) FROM findings f WHERE f.audit_session_id = a.id) as finding_count
            FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY a.created_at DESC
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
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-file-pdf mr-3"></i>Audit Reports
        </h1>
        <p class="text-gray-600 mt-1">Generate and download comprehensive audit reports</p>
    </div>
    
    <!-- Reports List -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Audit Session</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Organization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Findings</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Generated</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($auditSessions as $audit): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= e($audit['session_name']) ?></div>
                        <div class="text-sm text-gray-500">
                            <?= $audit['start_date'] ? formatDate($audit['start_date']) : 'No date' ?>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-gray-500"><?= e($audit['org_name']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            <?= $audit['status'] === 'completed' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?>">
                            <?= e(ucfirst(str_replace('_', ' ', $audit['status']))) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($audit['finding_count'] > 0): ?>
                        <span class="text-orange-600 font-semibold"><?= $audit['finding_count'] ?> findings</span>
                        <?php else: ?>
                        <span class="text-gray-400">No findings</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?= formatDate($audit['created_at'], 'M d, Y') ?>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($audit['status'] === 'completed' || $audit['finding_count'] > 0): ?>
                        <form method="POST" action="/?page=reports" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="generate_report">
                            <input type="hidden" name="id" value="<?= $audit['id'] ?>">
                            <button type="submit" class="text-blue-600 hover:text-blue-900">
                                <i class="fas fa-file-pdf mr-1"></i>Generate Report
                            </button>
                        </form>
                        <?php else: ?>
                        <span class="text-gray-400 text-sm">Complete audit first</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($auditSessions)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-file-pdf text-6xl mb-4 text-gray-300"></i>
            <p>No audit sessions available. Complete an audit to generate a report.</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Report Info -->
    <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-blue-800 mb-2">
            <i class="fas fa-info-circle mr-2"></i>About Report Generation
        </h3>
        <p class="text-blue-700 text-sm">
            The generated report includes:
        </p>
        <ul class="text-blue-700 text-sm mt-2 space-y-1">
            <li><i class="fas fa-check mr-2"></i>Executive Summary with AI-assisted insights</li>
            <li><i class="fas fa-check mr-2"></i>Audit Scope and Methodology (ISO 27001)</li>
            <li><i class="fas fa-check mr-2"></i>Asset Inventory Summary</li>
            <li><i class="fas fa-check mr-2"></i>Risk Assessment Results</li>
            <li><i class="fas fa-check mr-2"></i>Compliance Percentage and Analysis</li>
            <li><i class="fas fa-check mr-2"></i>Detailed Audit Findings</li>
            <li><i class="fas fa-check mr-2"></i>Final Audit Opinion</li>
        </ul>
    </div>
</div>

<?php 
// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/footer.php';
endif;
?>
