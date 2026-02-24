<?php
/**
 * Organization Management - Module 2: Organization Profile
 * Admin only: View, create, edit, delete organizations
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
$pageTitle = 'Organization Management';
$action = get('action');
$id = get('id');
$filter = get('filter', 'all');
$search = get('search', '');

// Get organization for editing
$editOrg = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM organizations WHERE id = ?');
        $stmt->execute([$id]);
        $editOrg = $stmt->fetch();

        if (!$editOrg) {
            setFlash('error', 'Organization not found.');
            header('Location: /?page=organizations');
            exit;
        }
    } catch (PDOException $e) {
        setFlash('error', 'Organization not found.');
        header('Location: /?page=organizations');
        exit;
    }
}

// Get organizations with filtering
try {
    $db = getDB();
    $userId = getCurrentUserId();

    if (hasRole('admin')) {
        $baseQuery = 'SELECT * FROM organizations';
        $params = [];
        
        // Apply search filter
        if (!empty($search)) {
            $baseQuery .= ' WHERE name LIKE ? OR business_sector LIKE ?';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }
        
        // Apply exposure level filter
        if ($filter !== 'all') {
            if (!empty($search)) {
                $baseQuery .= ' AND exposure_level = ?';
            } else {
                $baseQuery .= ' WHERE exposure_level = ?';
            }
            $params[] = $filter;
        }
        
        $baseQuery .= ' ORDER BY created_at DESC';
        
        $stmt = $db->prepare($baseQuery);
        $stmt->execute($params);
    } else {
        $stmt = $db->prepare('
            SELECT o.* FROM organizations o
            INNER JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY o.created_at DESC
        ');
        $stmt->execute([$userId]);
    }
    $organizations = $stmt->fetchAll();
} catch (PDOException $e) {
    $organizations = [];
}

// Get counts for filter badges
try {
    $db = getDB();
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN exposure_level = "high" THEN 1 ELSE 0 END) as high,
            SUM(CASE WHEN exposure_level = "medium" THEN 1 ELSE 0 END) as medium,
            SUM(CASE WHEN exposure_level = "low" THEN 1 ELSE 0 END) as low
            FROM organizations');
        $counts = $stmt->fetch();
    } else {
        $stmt = $db->prepare('
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN o.exposure_level = "high" THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN o.exposure_level = "medium" THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN o.exposure_level = "low" THEN 1 ELSE 0 END) as low
            FROM organizations o
            INNER JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
        ');
        $stmt->execute([$userId]);
        $counts = $stmt->fetch();
    }
} catch (PDOException $e) {
    $counts = ['total' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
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
                <i class="fas fa-building mr-3"></i>Organization Management
            </h1>
            <p class="text-gray-600 mt-1">Manage organization profiles and exposure levels</p>
        </div>
        <?php if ($action !== 'create' && $action !== 'edit'): ?>
        <a href="/?page=organizations&action=create" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-plus mr-2"></i>Add Organization
        </a>
        <?php endif; ?>
    </div>

    <?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Organization Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4"><?= $action === 'create' ? 'Create New Organization' : 'Edit Organization' ?></h2>

        <form method="POST" action="/?page=organizations">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update_org' : 'create_org' ?>">
            <?php if ($action === 'edit' && $id): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Organization Name *</label>
                    <input type="text" name="name" value="<?= e($editOrg['name'] ?? post('name') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Acme Corporation" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Business Sector *</label>
                    <input type="text" name="business_sector" id="business_sector" value="<?= e($editOrg['business_sector'] ?? post('business_sector') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Finance, Healthcare, Technology" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Number of Employees *</label>
                    <input type="number" name="num_employees" id="num_employees" value="<?= e($editOrg['num_employees'] ?? post('num_employees') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           min="1" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">System Type *</label>
                    <select name="system_type" id="system_type"
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select...</option>
                        <option value="web" <?= (post('system_type') ?? $editOrg['system_type']) === 'web' ? 'selected' : '' ?>>Web Application</option>
                        <option value="mobile" <?= (post('system_type') ?? $editOrg['system_type']) === 'mobile' ? 'selected' : '' ?>>Mobile Application</option>
                        <option value="internal" <?= (post('system_type') ?? $editOrg['system_type']) === 'internal' ? 'selected' : '' ?>>Internal System</option>
                        <option value="cloud" <?= (post('system_type') ?? $editOrg['system_type']) === 'cloud' ? 'selected' : '' ?>>Cloud Infrastructure</option>
                        <option value="hybrid" <?= (post('system_type') ?? $editOrg['system_type']) === 'hybrid' ? 'selected' : '' ?>>Hybrid Environment</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Calculated Exposure Level</label>
                    <div id="exposure_preview" class="px-4 py-2 border rounded-lg bg-gray-50">
                        <span class="text-gray-500">Select system type and enter details</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="fas fa-info-circle"></i> Based on system type, company size, and business sector
                    </p>
                </div>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>Save
                </button>
                <a href="/?page=organizations" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
    function calculateExposureLevel() {
        const systemType = document.getElementById('system_type').value;
        const numEmployees = parseInt(document.getElementById('num_employees').value) || 0;
        const businessSector = document.getElementById('business_sector').value.toLowerCase();
        
        if (!systemType || !numEmployees || !businessSector) {
            document.getElementById('exposure_preview').innerHTML = '<span class="text-gray-500">Enter all details for calculation</span>';
            return;
        }

        let score = 0;

        // System type scoring
        const systemScores = {
            'cloud': 3,
            'web': 2,
            'mobile': 2,
            'internal': 1,
            'hybrid': 3,
        };
        score += systemScores[systemType] || 2;

        // Employee count scoring
        if (numEmployees > 500) score += 3;
        else if (numEmployees > 100) score += 2;
        else if (numEmployees > 20) score += 1;

        // Business sector scoring (sensitive sectors)
        const sensitiveSectors = ['finance', 'healthcare', 'government', 'education', 'banking', 'insurance'];
        if (sensitiveSectors.some(s => businessSector.includes(s))) {
            score += 2;
        }

        // Determine exposure level
        let exposureLevel, exposureClass, icon;
        if (score >= 6) {
            exposureLevel = 'High';
            exposureClass = 'bg-red-100 text-red-800 border-red-200';
            icon = 'fa-triangle-exclamation';
        } else if (score >= 4) {
            exposureLevel = 'Medium';
            exposureClass = 'bg-yellow-100 text-yellow-800 border-yellow-200';
            icon = 'fa-circle';
        } else {
            exposureLevel = 'Low';
            exposureClass = 'bg-green-100 text-green-800 border-green-200';
            icon = 'fa-check-circle';
        }

        document.getElementById('exposure_preview').innerHTML = 
            '<span class="px-2 py-1 text-sm font-semibold rounded-full ' + exposureClass + '">' +
            '<i class="fas ' + icon + ' mr-1"></i>' + exposureLevel + ' Exposure (Score: ' + score + ')' +
            '</span>';
    }

    document.getElementById('system_type').addEventListener('change', calculateExposureLevel);
    document.getElementById('num_employees').addEventListener('input', calculateExposureLevel);
    document.getElementById('business_sector').addEventListener('input', calculateExposureLevel);
    
    // Calculate on page load if editing
    if ('<?= $action ?>' === 'edit') {
        calculateExposureLevel();
    }
    </script>

    <?php else: ?>
    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="/?page=organizations" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input type="text" name="search" value="<?= e($search) ?>" 
                       placeholder="Organization name or sector..."
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Exposure Level</label>
                <select name="filter" class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Levels</option>
                    <option value="high" <?= $filter === 'high' ? 'selected' : '' ?>>High (<?= $counts['high'] ?>)</option>
                    <option value="medium" <?= $filter === 'medium' ? 'selected' : '' ?>>Medium (<?= $counts['medium'] ?>)</option>
                    <option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>Low (<?= $counts['low'] ?>)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="/?page=organizations" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Organizations Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($organizations as $org): ?>
        <div class="bg-white rounded-lg shadow hover:shadow-lg transition">
            <div class="p-6">
                <div class="flex justify-between items-start mb-4">
                    <h3 class="text-xl font-semibold text-gray-800"><?= e($org['name']) ?></h3>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                        <?= $org['exposure_level'] === 'high' ? 'bg-red-100 text-red-800' :
                           ($org['exposure_level'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>">
                        <i class="fas fa-<?= $org['exposure_level'] === 'high' ? 'triangle-exclamation' : ($org['exposure_level'] === 'medium' ? 'circle' : 'check') ?>"></i>
                        <?= e(ucfirst($org['exposure_level'])) ?>
                    </span>
                </div>

                <div class="space-y-2 text-sm text-gray-600 mb-4">
                    <p><i class="fas fa-industry w-5"></i><?= e($org['business_sector']) ?></p>
                    <p><i class="fas fa-users w-5"></i><?= number_format($org['num_employees']) ?> employees</p>
                    <p><i class="fas fa-desktop w-5"></i><?= e(ucfirst($org['system_type'])) ?></p>
                </div>

                <div class="flex gap-2 pt-4 border-t">
                    <a href="/modules/organizations/view.php?id=<?= $org['id'] ?>" class="flex-1 text-center bg-blue-50 text-blue-600 py-2 rounded hover:bg-blue-100 transition">
                        <i class="fas fa-eye mr-1"></i> View
                    </a>
                    <a href="/?page=organizations&action=edit&id=<?= $org['id'] ?>" class="flex-1 text-center bg-gray-50 text-gray-600 py-2 rounded hover:bg-gray-100 transition">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form method="POST" action="/?page=organizations" class="flex-1" onsubmit="return confirm('Are you sure you want to delete this organization?\\n\\nWARNING: This will also delete all associated assets, vulnerabilities, audit sessions, and findings!')">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="action" value="delete_org">
                        <input type="hidden" name="id" value="<?= $org['id'] ?>">
                        <button type="submit" class="w-full text-center bg-red-50 text-red-600 py-2 rounded hover:bg-red-100 transition">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($organizations)): ?>
        <div class="col-span-full text-center py-12 text-gray-500">
            <i class="fas fa-building text-6xl mb-4 text-gray-300"></i>
            <p>No organizations found. <?= hasRole('admin') ? 'Create your first organization to get started.' : 'You have not been assigned to any organization yet.' ?></p>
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
