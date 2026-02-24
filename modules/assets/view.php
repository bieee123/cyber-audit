<?php
/**
 * Asset View Page - Display asset details
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAuth();

$showSidebar = true;
$pageTitle = 'Asset Details';
$id = get('id');

if (!$id) {
    setFlash('error', 'Asset ID is required.');
    header('Location: /?page=assets');
    exit;
}

// Get asset details
try {
    $db = getDB();
    $stmt = $db->prepare('SELECT a.*, o.name as org_name FROM assets a
                          JOIN organizations o ON a.organization_id = o.id
                          WHERE a.id = ?');
    $stmt->execute([$id]);
    $asset = $stmt->fetch();

    if (!$asset) {
        setFlash('error', 'Asset not found.');
        header('Location: /?page=assets');
        exit;
    }

    // Check access (admin or member of organization)
    $userId = getCurrentUserId();
    if (!hasRole('admin')) {
        $stmt = $db->prepare('SELECT 1 FROM organization_users WHERE organization_id = ? AND user_id = ?');
        $stmt->execute([$asset['organization_id'], $userId]);
        if (!$stmt->fetch()) {
            setFlash('error', 'You do not have access to this asset.');
            header('Location: /?page=assets');
            exit;
        }
    }

    // Get related statistics
    $stats = [];
    
    // Vulnerabilities count
    $stmt = $db->prepare('
        SELECT COUNT(*) FROM asset_vulnerabilities av
        JOIN vulnerabilities v ON av.vulnerability_id = v.id
        WHERE av.asset_id = ?
    ');
    $stmt->execute([$id]);
    $stats['vulnerabilities'] = $stmt->fetchColumn();

    // Active vulnerabilities
    $stmt = $db->prepare('
        SELECT COUNT(*) FROM asset_vulnerabilities av
        WHERE av.asset_id = ? AND av.status = "identified"
    ');
    $stmt->execute([$id]);
    $stats['active_vulns'] = $stmt->fetchColumn();

    // Audit findings related to this asset
    $stmt = $db->prepare('
        SELECT COUNT(*) FROM findings f
        JOIN audit_sessions a ON f.audit_session_id = a.id
        WHERE f.asset_id = ? AND a.organization_id = ?
    ');
    $stmt->execute([$id, $asset['organization_id']]);
    $stats['findings'] = $stmt->fetchColumn();

} catch (PDOException $e) {
    setFlash('error', 'An error occurred while loading asset details.');
    header('Location: /?page=assets');
    exit;
}

// Include header
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/header.php';
}

// CIA badge helper
function getCiaBadge($level) {
    $classes = [
        'high' => 'bg-red-100 text-red-800',
        'medium' => 'bg-yellow-100 text-yellow-800',
        'low' => 'bg-green-100 text-green-800'
    ];
    return '<span class="px-3 py-1 text-sm font-semibold rounded-full ' . ($classes[$level] ?? $classes['medium']) . '">' . ucfirst($level) . '</span>';
}

// Criticality score badge
$criticalityScore = $asset['criticality_score'];
if ($criticalityScore >= 8) {
    $criticalityClass = 'bg-red-100 text-red-800 border-red-200';
    $criticalityLabel = 'Critical';
} elseif ($criticalityScore >= 5) {
    $criticalityClass = 'bg-yellow-100 text-yellow-800 border-yellow-200';
    $criticalityLabel = 'Medium';
} else {
    $criticalityClass = 'bg-green-100 text-green-800 border-green-200';
    $criticalityLabel = 'Low';
}

// Asset type icon
$assetIcons = [
    'application' => 'fa-laptop-code',
    'server' => 'fa-server',
    'data' => 'fa-database',
    'network' => 'fa-network-wired',
    'hardware' => 'fa-hdd',
    'personnel' => 'fa-users',
];
$assetIcon = $assetIcons[$asset['asset_type']] ?? 'fa-server';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="/?page=assets" class="text-blue-600 hover:text-blue-800 text-sm mb-2 inline-block">
                <i class="fas fa-arrow-left mr-1"></i> Back to Assets
            </a>
            <h1 class="text-3xl font-bold text-gray-800"><?= e($asset['asset_name']) ?></h1>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-building mr-1"></i><?= e($asset['org_name']) ?>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="/?page=assets&action=edit&id=<?= $asset['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            <form method="POST" action="/?page=assets" onsubmit="return confirm('Are you sure you want to delete this asset?')">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <input type="hidden" name="action" value="delete_asset">
                <input type="hidden" name="id" value="<?= $asset['id'] ?>">
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Asset Details -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-server mr-2 text-blue-600"></i>Asset Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Asset Name</label>
                        <p class="font-medium text-gray-800"><?= e($asset['asset_name']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Organization</label>
                        <p class="font-medium text-gray-800"><?= e($asset['org_name']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Owner</label>
                        <p class="font-medium text-gray-800"><?= e($asset['owner']) ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Location</label>
                        <p class="font-medium text-gray-800"><?= e($asset['location'] ?? 'N/A') ?></p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Asset Type</label>
                        <p class="font-medium text-gray-800">
                            <i class="fas <?= $assetIcon ?> mr-1"></i><?= e(ucfirst($asset['asset_type'])) ?>
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Created At</label>
                        <p class="font-medium text-gray-800"><?= formatDate($asset['created_at'], 'M d, Y H:i') ?></p>
                    </div>
                </div>

                <?php if (!empty($asset['description'])): ?>
                <div class="mt-4 pt-4 border-t">
                    <label class="block text-sm text-gray-600 mb-2">Description</label>
                    <p class="text-gray-700"><?= nl2br(e($asset['description'])) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- CIA Triad Classification -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-shield-alt mr-2 text-blue-600"></i>CIA Triad Classification
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center p-4 rounded-lg <?= $asset['cia_confidentiality'] === 'high' ? 'bg-red-50 border-2 border-red-200' :
                        ($asset['cia_confidentiality'] === 'medium' ? 'bg-yellow-50 border-2 border-yellow-200' : 'bg-green-50 border-2 border-green-200') ?>">
                        <div class="text-2xl font-bold mb-1">C</div>
                        <div class="text-sm text-gray-600 mb-2">Confidentiality</div>
                        <?= getCiaBadge($asset['cia_confidentiality']) ?>
                        <p class="text-xs text-gray-500 mt-2">Level of secrecy required</p>
                    </div>
                    <div class="text-center p-4 rounded-lg <?= $asset['cia_integrity'] === 'high' ? 'bg-red-50 border-2 border-red-200' :
                        ($asset['cia_integrity'] === 'medium' ? 'bg-yellow-50 border-2 border-yellow-200' : 'bg-green-50 border-2 border-green-200') ?>">
                        <div class="text-2xl font-bold mb-1">I</div>
                        <div class="text-sm text-gray-600 mb-2">Integrity</div>
                        <?= getCiaBadge($asset['cia_integrity']) ?>
                        <p class="text-xs text-gray-500 mt-2">Accuracy and trustworthiness</p>
                    </div>
                    <div class="text-center p-4 rounded-lg <?= $asset['cia_availability'] === 'high' ? 'bg-red-50 border-2 border-red-200' :
                        ($asset['cia_availability'] === 'medium' ? 'bg-yellow-50 border-2 border-yellow-200' : 'bg-green-50 border-2 border-green-200') ?>">
                        <div class="text-2xl font-bold mb-1">A</div>
                        <div class="text-sm text-gray-600 mb-2">Availability</div>
                        <?= getCiaBadge($asset['cia_availability']) ?>
                        <p class="text-xs text-gray-500 mt-2">Uptime requirements</p>
                    </div>
                </div>

                <!-- Criticality Score -->
                <div class="mt-6 p-4 rounded-lg border-2 <?= $criticalityClass ?>">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-sm font-medium text-gray-600 mb-1">Calculated Criticality Score</div>
                            <div class="text-3xl font-bold"><?= $criticalityScore ?> / 9</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-medium text-gray-600 mb-1">Risk Level</div>
                            <div class="text-xl font-bold"><?= $criticalityLabel ?></div>
                        </div>
                    </div>
                    <div class="mt-3 text-sm text-gray-600">
                        <i class="fas fa-calculator mr-1"></i>
                        Score = C(<?= strtoupper($asset['cia_confidentiality']) ?>) + I(<?= strtoupper($asset['cia_integrity']) ?>) + A(<?= strtoupper($asset['cia_availability']) ?>)
                        = <?= $asset['cia_confidentiality'] === 'high' ? 3 : ($asset['cia_confidentiality'] === 'medium' ? 2 : 1) ?>
                        + <?= $asset['cia_integrity'] === 'high' ? 3 : ($asset['cia_integrity'] === 'medium' ? 2 : 1) ?>
                        + <?= $asset['cia_availability'] === 'high' ? 3 : ($asset['cia_availability'] === 'medium' ? 2 : 1) ?>
                    </div>
                </div>
            </div>

            <!-- Vulnerabilities -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold flex items-center">
                        <i class="fas fa-bug mr-2 text-orange-600"></i>Associated Vulnerabilities
                    </h2>
                    <a href="/?page=vulnerabilities&action=add&asset=<?= $asset['id'] ?>" class="text-red-600 hover:text-red-800 text-sm font-medium">
                        <i class="fas fa-plus mr-1"></i>Add Vulnerability
                    </a>
                </div>
                <?php if ($stats['vulnerabilities'] > 0): ?>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                        <span class="text-gray-700">Total Vulnerabilities</span>
                        <span class="text-xl font-bold text-orange-600"><?= $stats['vulnerabilities'] ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                        <span class="text-gray-700">Active (Identified)</span>
                        <span class="text-xl font-bold text-red-600"><?= $stats['active_vulns'] ?></span>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="/?page=vulnerabilities&asset=<?= $asset['id'] ?>" class="block w-full text-center bg-orange-50 text-orange-700 py-2 rounded-lg hover:bg-orange-100 transition">
                        <i class="fas fa-list mr-1"></i>View All Vulnerabilities
                    </a>
                </div>
                <p class="text-sm text-gray-500 mt-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Vulnerabilities are identified based on asset type and security assessment
                </p>
                <?php else: ?>
                <p class="text-gray-500 text-center py-4">
                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                    No vulnerabilities identified for this asset
                </p>
                <?php endif; ?>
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
                    <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-bug text-orange-600 text-xl w-8"></i>
                            <span class="text-gray-700">Vulnerabilities</span>
                        </div>
                        <span class="text-2xl font-bold text-orange-600"><?= $stats['vulnerabilities'] ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-600 text-xl w-8"></i>
                            <span class="text-gray-700">Active Issues</span>
                        </div>
                        <span class="text-2xl font-bold text-red-600"><?= $stats['active_vulns'] ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-clipboard-list text-blue-600 text-xl w-8"></i>
                            <span class="text-gray-700">Audit Findings</span>
                        </div>
                        <span class="text-2xl font-bold text-blue-600"><?= $stats['findings'] ?></span>
                    </div>
                </div>
            </div>

            <!-- Quick Info -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>Quick Info
                </h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Criticality Range</span>
                        <span class="font-medium">3-9</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Critical Threshold</span>
                        <span class="font-medium text-red-600">≥ 8</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Medium Threshold</span>
                        <span class="font-medium text-yellow-600">5-7</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Low Threshold</span>
                        <span class="font-medium text-green-600">≤ 4</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 flex items-center">
                    <i class="fas fa-bolt mr-2 text-blue-600"></i>Quick Actions
                </h2>
                <div class="space-y-2">
                    <a href="/?page=risk" class="block w-full text-left px-4 py-2 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Assess Vulnerabilities
                    </a>
                    <a href="/?page=audit" class="block w-full text-left px-4 py-2 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <i class="fas fa-clipboard-check mr-2"></i>Include in Audit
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
