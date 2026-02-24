<?php
/**
 * Asset Inventory - Module 3: Asset Inventory
 * View, create, edit, delete assets
 *
 * NOTE: POST handling is done in index.php router
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAuth();

// ============================================
// HANDLE GET REQUESTS (Display View)
// ============================================
$showSidebar = true;
$pageTitle = 'Asset Inventory';
$action = get('action');
$id = get('id');
$orgId = get('org', '');

// Get asset for editing
$editAsset = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM assets WHERE id = ?');
        $stmt->execute([$id]);
        $editAsset = $stmt->fetch();

        if (!$editAsset) {
            setFlash('error', 'Asset not found.');
            header('Location: /?page=assets');
            exit;
        }
        $orgId = $editAsset['organization_id'];
    } catch (PDOException $e) {
        setFlash('error', 'Asset not found.');
        header('Location: /?page=assets');
        exit;
    }
}

// Redirect to view page
if ($action === 'view' && $id) {
    header('Location: /modules/assets/view.php?id=' . $id);
    exit;
}

// Get organizations for filter
try {
    $db = getDB();
    $userId = getCurrentUserId();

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

// Get assets with filtering
try {
    $db = getDB();

    $sql = 'SELECT a.*, o.name as org_name FROM assets a
            JOIN organizations o ON a.organization_id = o.id';
    $params = [];

    if ($orgId) {
        $sql .= ' WHERE a.organization_id = ?';
        $params[] = $orgId;
    }

    $sql .= ' ORDER BY a.created_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $assets = $stmt->fetchAll();
} catch (PDOException $e) {
    $assets = [];
}

// Get asset counts by organization
try {
    $db = getDB();
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT organization_id, COUNT(*) as count FROM assets GROUP BY organization_id');
        $orgCounts = array_column($stmt->fetchAll(), 'count', 'organization_id');
    } else {
        $stmt = $db->prepare('
            SELECT organization_id, COUNT(*) as count FROM assets
            WHERE organization_id IN (
                SELECT organization_id FROM organization_users WHERE user_id = ?
            )
            GROUP BY organization_id
        ');
        $stmt->execute([$userId]);
        $orgCounts = array_column($stmt->fetchAll(), 'count', 'organization_id');
    }
} catch (PDOException $e) {
    $orgCounts = [];
}

// Include header (router will skip this if $routerLoaded is set)
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/header.php';
}
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">
                <i class="fas fa-server mr-3"></i>Asset Inventory
            </h1>
            <?php if ($orgId): ?>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-filter mr-1"></i>Filtering by organization
            </p>
            <?php endif; ?>
        </div>
        <?php if ($action !== 'create' && $action !== 'edit'): ?>
        <a href="/?page=assets&action=create<?= $orgId ? '&org=' . $orgId : '' ?>"
           class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-plus mr-2"></i>Add Asset
        </a>
        <?php endif; ?>
    </div>

    <?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Asset Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4"><?= $action === 'create' ? 'Create New Asset' : 'Edit Asset' ?></h2>

        <form method="POST" action="/?page=assets">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update_asset' : 'create_asset' ?>">
            <?php if ($action === 'edit' && $id): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>
            <?php if ($orgId): ?>
            <input type="hidden" name="org" value="<?= $orgId ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Organization *</label>
                    <select name="organization_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select Organization...</option>
                        <?php foreach ($organizations as $org): ?>
                        <option value="<?= $org['id'] ?>"
                            <?= (post('organization_id') ?? $editAsset['organization_id'] ?? $orgId) == $org['id'] ? 'selected' : '' ?>>
                            <?= e($org['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Asset Name *</label>
                    <input type="text" name="asset_name" value="<?= e(post('asset_name') ?? $editAsset['asset_name'] ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Customer Database Server" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Owner *</label>
                    <input type="text" name="owner" value="<?= e(post('owner') ?? $editAsset['owner'] ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., IT Department" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Location</label>
                    <input type="text" name="location" value="<?= e(post('location') ?? $editAsset['location'] ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Data Center A, Cloud AWS">
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Asset Type *</label>
                    <select name="asset_type" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select...</option>
                        <option value="application" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'application' ? 'selected' : '' ?>>Application</option>
                        <option value="server" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'server' ? 'selected' : '' ?>>Server</option>
                        <option value="data" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'data' ? 'selected' : '' ?>>Data</option>
                        <option value="network" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'network' ? 'selected' : '' ?>>Network</option>
                        <option value="hardware" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'hardware' ? 'selected' : '' ?>>Hardware</option>
                        <option value="personnel" <?= (post('asset_type') ?? $editAsset['asset_type']) === 'personnel' ? 'selected' : '' ?>>Personnel</option>
                    </select>
                </div>

                <!-- CIA Triad -->
                <div class="md:col-span-2 border-t pt-4 mt-2">
                    <h3 class="font-semibold text-gray-700 mb-3">
                        <i class="fas fa-shield-alt mr-2"></i>CIA Triad Classification
                    </h3>
                    <p class="text-sm text-gray-500 mb-3">
                        Define the security requirements for Confidentiality, Integrity, and Availability
                    </p>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Confidentiality *</label>
                    <select name="cia_confidentiality" id="cia_c" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 cia-select" required>
                        <option value="low" <?= (post('cia_confidentiality') ?? $editAsset['cia_confidentiality'] ?? 'medium') === 'low' ? 'selected' : '' ?>>Low (1)</option>
                        <option value="medium" <?= (post('cia_confidentiality') ?? $editAsset['cia_confidentiality'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>Medium (2)</option>
                        <option value="high" <?= (post('cia_confidentiality') ?? $editAsset['cia_confidentiality'] ?? 'medium') === 'high' ? 'selected' : '' ?>>High (3)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Level of secrecy required</p>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Integrity *</label>
                    <select name="cia_integrity" id="cia_i" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 cia-select" required>
                        <option value="low" <?= (post('cia_integrity') ?? $editAsset['cia_integrity'] ?? 'medium') === 'low' ? 'selected' : '' ?>>Low (1)</option>
                        <option value="medium" <?= (post('cia_integrity') ?? $editAsset['cia_integrity'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>Medium (2)</option>
                        <option value="high" <?= (post('cia_integrity') ?? $editAsset['cia_integrity'] ?? 'medium') === 'high' ? 'selected' : '' ?>>High (3)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Accuracy and trustworthiness</p>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Availability *</label>
                    <select name="cia_availability" id="cia_a" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 cia-select" required>
                        <option value="low" <?= (post('cia_availability') ?? $editAsset['cia_availability'] ?? 'medium') === 'low' ? 'selected' : '' ?>>Low (1)</option>
                        <option value="medium" <?= (post('cia_availability') ?? $editAsset['cia_availability'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>Medium (2)</option>
                        <option value="high" <?= (post('cia_availability') ?? $editAsset['cia_availability'] ?? 'medium') === 'high' ? 'selected' : '' ?>>High (3)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Uptime and accessibility requirements</p>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Calculated Criticality Score</label>
                    <div id="criticality_score" class="px-4 py-3 border rounded-lg font-bold text-lg text-center">
                        <span class="text-gray-500">Select CIA values</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Range: 3-9 (Low-Critical)</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Describe the asset and its business purpose..."><?= e(post('description') ?? $editAsset['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>Save
                </button>
                <a href="/?page=assets<?= $orgId ? '&org=' . $orgId : '' ?>"
                   class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
    function calculateCriticality() {
        const scores = { 'low': 1, 'medium': 2, 'high': 3 };
        const c = scores[document.getElementById('cia_c').value] || 2;
        const i = scores[document.getElementById('cia_i').value] || 2;
        const a = scores[document.getElementById('cia_a').value] || 2;
        const total = c + i + a;

        const display = document.getElementById('criticality_score');
        
        let className, label;
        if (total >= 8) {
            className = 'bg-red-100 text-red-800 border-red-200';
            label = 'Critical';
        } else if (total >= 5) {
            className = 'bg-yellow-100 text-yellow-800 border-yellow-200';
            label = 'Medium';
        } else {
            className = 'bg-green-100 text-green-800 border-green-200';
            label = 'Low';
        }
        
        display.className = 'px-4 py-3 border rounded-lg font-bold text-lg text-center ' + className;
        display.innerHTML = total + ' <span class="text-sm font-normal">(' + label + ')</span>';
    }

    document.querySelectorAll('.cia-select').forEach(select => {
        select.addEventListener('change', calculateCriticality);
    });

    // Initial calculation on page load
    calculateCriticality();
    </script>

    <?php else: ?>
    <!-- Filter -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="/?page=assets" class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Organization</label>
                <select name="org" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Organizations</option>
                    <?php foreach ($organizations as $org): ?>
                    <option value="<?= $org['id'] ?>" <?= $orgId == $org['id'] ? 'selected' : '' ?>>
                        <?= e($org['name']) ?>
                        <?php if (isset($orgCounts[$org['id']])): ?> (<?= $orgCounts[$org['id']] ?> assets)<?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <?php if ($orgId): ?>
                <a href="/?page=assets" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Assets Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asset</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Organization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Owner</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">CIA</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Criticality</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($assets as $asset): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= e($asset['asset_name']) ?></div>
                        <div class="text-sm text-gray-500"><i class="fas fa-map-marker-alt mr-1"></i><?= e($asset['location'] ?? 'N/A') ?></div>
                    </td>
                    <td class="px-6 py-4 text-gray-500"><?= e($asset['org_name']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                            <?= e(ucfirst($asset['asset_type'])) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-gray-500"><?= e($asset['owner']) ?></td>
                    <td class="px-6 py-4">
                        <div class="flex gap-1">
                            <span class="px-2 py-1 text-xs rounded font-medium
                                <?= $asset['cia_confidentiality'] === 'high' ? 'bg-red-100 text-red-800' :
                                   ($asset['cia_confidentiality'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>"
                                title="Confidentiality: <?= ucfirst($asset['cia_confidentiality']) ?>">C</span>
                            <span class="px-2 py-1 text-xs rounded font-medium
                                <?= $asset['cia_integrity'] === 'high' ? 'bg-red-100 text-red-800' :
                                   ($asset['cia_integrity'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>"
                                title="Integrity: <?= ucfirst($asset['cia_integrity']) ?>">I</span>
                            <span class="px-2 py-1 text-xs rounded font-medium
                                <?= $asset['cia_availability'] === 'high' ? 'bg-red-100 text-red-800' :
                                   ($asset['cia_availability'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>"
                                title="Availability: <?= ucfirst($asset['cia_availability']) ?>">A</span>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 text-sm font-bold rounded-full
                            <?= $asset['criticality_score'] >= 8 ? 'bg-red-100 text-red-800' :
                               ($asset['criticality_score'] >= 5 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>">
                            <?= $asset['criticality_score'] ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="/modules/assets/view.php?id=<?= $asset['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-eye mr-1"></i>View
                        </a>
                        <a href="/?page=assets&action=edit&id=<?= $asset['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <form method="POST" action="/?page=assets" class="inline" onsubmit="return confirm('Are you sure you want to delete this asset?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="delete_asset">
                            <input type="hidden" name="id" value="<?= $asset['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (empty($assets)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-server text-6xl mb-4 text-gray-300"></i>
            <p>No assets found. <?= hasRole('admin') ? 'Add your first asset to get started.' : 'No assets available in your organizations.' ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php
// Only include footer if NOT loaded via router
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/footer.php';
}
