<?php
/**
 * Organization View Page - Display organization details
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAuth();

$showSidebar = true;
$pageTitle = 'Organization Details';
$id = get('id');

if (!$id) {
    setFlash('error', 'Organization ID is required.');
    header('Location: /?page=organizations');
    exit;
}

// Get organization details
try {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM organizations WHERE id = ?');
    $stmt->execute([$id]);
    $org = $stmt->fetch();

    if (!$org) {
        setFlash('error', 'Organization not found.');
        header('Location: /?page=organizations');
        exit;
    }

    // Check access (admin or member)
    $userId = getCurrentUserId();
    if (!hasRole('admin')) {
        $stmt = $db->prepare('SELECT 1 FROM organization_users WHERE organization_id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) {
            setFlash('error', 'You do not have access to this organization.');
            header('Location: /?page=organizations');
            exit;
        }
    }

    // Get related statistics
    $stats = [];
    
    // Assets count
    $stmt = $db->prepare('SELECT COUNT(*) FROM assets WHERE organization_id = ?');
    $stmt->execute([$id]);
    $stats['assets'] = $stmt->fetchColumn();

    // Audit sessions count
    $stmt = $db->prepare('SELECT COUNT(*) FROM audit_sessions WHERE organization_id = ?');
    $stmt->execute([$id]);
    $stats['audits'] = $stmt->fetchColumn();

    // Findings count
    $stmt = $db->prepare('SELECT COUNT(*) FROM findings f 
                          INNER JOIN audit_sessions a ON f.audit_session_id = a.id 
                          WHERE a.organization_id = ?');
    $stmt->execute([$id]);
    $stats['findings'] = $stmt->fetchColumn();

    // Users in organization
    $stmt = $db->prepare('SELECT u.*, ou.role_in_org FROM users u 
                          INNER JOIN organization_users ou ON u.id = ou.user_id 
                          WHERE ou.organization_id = ?');
    $stmt->execute([$id]);
    $orgUsers = $stmt->fetchAll();

} catch (PDOException $e) {
    setFlash('error', 'An error occurred while loading organization details.');
    header('Location: /?page=organizations');
    exit;
}

// Include header
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/header.php';
}

// Exposure level badge
$exposureBadge = match($org['exposure_level']) {
    'high' => '<span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800"><i class="fas fa-triangle-exclamation mr-1"></i>High Exposure</span>',
    'medium' => '<span class="px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800"><i class="fas fa-circle mr-1"></i>Medium Exposure</span>',
    'low' => '<span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>Low Exposure</span>',
};

// System type icon
$systemIcons = [
    'web' => 'fa-globe',
    'mobile' => 'fa-mobile-alt',
    'internal' => 'fa-desktop',
    'cloud' => 'fa-cloud',
    'hybrid' => 'fa-network-wired',
];
$systemIcon = $systemIcons[$org['system_type']] ?? 'fa-desktop';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="/?page=organizations" class="text-blue-600 hover:text-blue-800 text-sm mb-2 inline-block">
                <i class="fas fa-arrow-left mr-1"></i> Back to Organizations
            </a>
            <h1 class="text-3xl font-bold text-gray-800"><?= e($org['name']) ?></h1>
            <p class="text-gray-600 mt-1"><?= e($org['business_sector']) ?></p>
        </div>
        <div class="flex gap-2">
            <a href="/?page=organizations&action=edit&id=<?= $org['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <form method="POST" action="/?page=organizations" onsubmit="return confirm('Are you sure you want to delete this organization?\\n\\nWARNING: This will also delete all associated assets, vulnerabilities, audit sessions, and findings!')">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="action" value="delete_org">
                <input type="hidden" name="id" value="<?= $org['id'] ?>">
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Organization Details -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-building mr-2 text-blue-600"></i>Organization Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Organization Name</label>
                        <p class="font-medium text-gray-800"><?= e($org['name']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Business Sector</label>
                        <p class="font-medium text-gray-800"><?= e($org['business_sector']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Number of Employees</label>
                        <p class="font-medium text-gray-800"><?= number_format($org['num_employees']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">System Type</label>
                        <p class="font-medium text-gray-800">
                            <i class="fas <?= $systemIcon ?> mr-1"></i><?= e(ucfirst($org['system_type'])) ?>
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Exposure Level</label>
                        <div><?= $exposureBadge ?></div>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Created At</label>
                        <p class="font-medium text-gray-800"><?= formatDate($org['created_at'], 'M d, Y H:i') ?></p>
                    </div>
                </div>
            </div>

            <!-- Exposure Level Explanation -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>Exposure Level Analysis
                </h2>
                <div class="space-y-3">
                    <p class="text-gray-700">
                        The exposure level is calculated automatically based on three factors:
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li>
                            <i class="fas fa-check text-green-500 mr-2"></i>
                            <strong>System Type:</strong> <?= e(ucfirst($org['system_type'])) ?>
                            <?php if (in_array($org['system_type'], ['cloud', 'hybrid'])): ?>
                                <span class="text-orange-600 text-sm">(Higher exposure - internet-facing)</span>
                            <?php endif; ?>
                        </li>
                        <li>
                            <i class="fas fa-check text-green-500 mr-2"></i>
                            <strong>Company Size:</strong> <?= number_format($org['num_employees']) ?> employees
                            <?php if ($org['num_employees'] > 500): ?>
                                <span class="text-orange-600 text-sm">(Large organization - higher risk surface)</span>
                            <?php endif; ?>
                        </li>
                        <li>
                            <i class="fas fa-check text-green-500 mr-2"></i>
                            <strong>Business Sector:</strong> <?= e($org['business_sector']) ?>
                            <?php if (in_array(strtolower($org['business_sector']), ['finance', 'healthcare', 'government', 'banking'])): ?>
                                <span class="text-orange-600 text-sm">(Sensitive sector - regulatory requirements)</span>
                            <?php endif; ?>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Organization Members -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-users mr-2 text-blue-600"></i>Organization Members (<?= count($orgUsers) ?>)
                </h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($orgUsers as $member): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900"><?= e($member['full_name']) ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        <?= $member['role_in_org'] === 'owner' ? 'bg-purple-100 text-purple-800' :
                                           ($member['role_in_org'] === 'auditor_assigned' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') ?>">
                                        <?= e(ucfirst(str_replace('_', ' ', $member['role_in_org']))) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-500"><?= e($member['email']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar Stats -->
        <div class="space-y-6">
            <!-- Statistics Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-chart-bar mr-2 text-blue-600"></i>Statistics
                </h2>
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-server text-blue-600 text-xl w-8"></i>
                            <span class="text-gray-700">Assets</span>
                        </div>
                        <span class="text-2xl font-bold text-blue-600"><?= $stats['assets'] ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-clipboard-check text-green-600 text-xl w-8"></i>
                            <span class="text-gray-700">Audit Sessions</span>
                        </div>
                        <span class="text-2xl font-bold text-green-600"><?= $stats['audits'] ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-bug text-orange-600 text-xl w-8"></i>
                            <span class="text-gray-700">Findings</span>
                        </div>
                        <span class="text-2xl font-bold text-orange-600"><?= $stats['findings'] ?></span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-bolt mr-2 text-blue-600"></i>Quick Actions
                </h2>
                <div class="space-y-2">
                    <a href="/?page=assets" class="block w-full text-left px-4 py-2 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Add Asset
                    </a>
                    <a href="/?page=audit" class="block w-full text-left px-4 py-2 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <i class="fas fa-clipboard mr-2"></i>Create Audit Session
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/footer.php';
}
