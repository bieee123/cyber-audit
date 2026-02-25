<?php
/**
 * Vulnerability Management - OWASP-based vulnerabilities
 * View, add, update, remove vulnerabilities from assets
 *
 * NOTE: POST handling is done in index.php router
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAuth();

$showSidebar = true;
$pageTitle = 'Vulnerability Management';
$action = get('action');
$id = get('id');
$assetId = get('asset', '');

// Get asset info if filtering by asset
$assetInfo = null;
if ($assetId) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT a.*, o.name as org_name FROM assets a
                              JOIN organizations o ON a.organization_id = o.id
                              WHERE a.id = ?');
        $stmt->execute([$assetId]);
        $assetInfo = $stmt->fetch();
    } catch (PDOException $e) {
        $assetInfo = null;
    }
}

// Get vulnerability for editing
$editVuln = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM asset_vulnerabilities WHERE id = ?');
        $stmt->execute([$id]);
        $editVuln = $stmt->fetch();
        if ($editVuln) {
            $assetId = $editVuln['asset_id'];
        }
    } catch (PDOException $e) {
        setFlash('error', 'Vulnerability not found.');
        header('Location: /?page=vulnerabilities');
        exit;
    }
}

// Get all vulnerabilities from catalog
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM vulnerabilities WHERE is_active = 1 ORDER BY category, vuln_name');
    $vulnerabilities = $stmt->fetchAll();
} catch (PDOException $e) {
    $vulnerabilities = [];
}

// Get vulnerabilities grouped by category
$vulnByCategory = [];
foreach ($vulnerabilities as $v) {
    $vulnByCategory[$v['category']][] = $v;
}

// Get assets for filter (user has access to)
try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT id, asset_name, organization_id FROM assets ORDER BY asset_name');
    } else {
        $stmt = $db->prepare('
            SELECT a.id, a.asset_name, a.organization_id FROM assets a
            INNER JOIN organization_users ou ON a.organization_id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY a.asset_name
        ');
        $stmt->execute([$userId]);
    }
    $assets = $stmt->fetchAll();
} catch (PDOException $e) {
    $assets = [];
}

// Get asset vulnerabilities with filtering
try {
    $db = getDB();

    $sql = 'SELECT av.*, v.vuln_name, v.vuln_code, v.category, v.risk_score as base_risk_score,
                   a.asset_name, o.name as org_name
            FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            JOIN assets a ON av.asset_id = a.id
            JOIN organizations o ON a.organization_id = o.id';
    $params = [];
    
    if ($assetId) {
        $sql .= ' WHERE av.asset_id = ?';
        $params[] = $assetId;
    }
    
    $sql .= ' ORDER BY av.discovered_date DESC';
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $assetVulns = $stmt->fetchAll();
} catch (PDOException $e) {
    $assetVulns = [];
}

// Get vulnerability counts by status
try {
    $db = getDB();
    $statusCounts = [
        'identified' => 0,
        'mitigated' => 0,
        'accepted' => 0,
        'false_positive' => 0
    ];
    
    $sql = 'SELECT status, COUNT(*) as count FROM asset_vulnerabilities GROUP BY status';
    if ($assetId) {
        $sql = 'SELECT status, COUNT(*) as count FROM asset_vulnerabilities WHERE asset_id = ? GROUP BY status';
        $stmt = $db->prepare($sql);
        $stmt->execute([$assetId]);
    } else {
        $stmt = $db->query($sql);
    }
    
    foreach ($stmt->fetchAll() as $row) {
        $statusCounts[$row['status']] = $row['count'];
    }
} catch (PDOException $e) {
    $statusCounts = ['identified' => 0, 'mitigated' => 0, 'accepted' => 0, 'false_positive' => 0];
}

// Include header
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/header.php';
}

// Status badge helper
function getStatusBadge($status) {
    $badges = [
        'identified' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Identified</span>',
        'mitigated' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Mitigated</span>',
        'accepted' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Accepted</span>',
        'false_positive' => '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">False Positive</span>'
    ];
    return $badges[$status] ?? $badges['identified'];
}

// Category icons
$categoryIcons = [
    'injection' => 'fa-code',
    'broken_authentication' => 'fa-user-lock',
    'sensitive_data_exposure' => 'fa-eye-slash',
    'access_control_failures' => 'fa-unlock-alt',
    'security_misconfiguration' => 'fa-cogs',
    'cross_site_attacks' => 'fa-bug',
    'logging_monitoring_failure' => 'fa-clipboard-list',
    'dependency_issues' => 'fa-boxes'
];
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">
                <i class="fas fa-bug mr-3"></i>Vulnerability Management
            </h1>
            <?php if ($assetInfo): ?>
            <p class="text-gray-600 mt-1">
                <i class="fas fa-filter mr-1"></i>Viewing vulnerabilities for: <?= e($assetInfo['asset_name']) ?>
            </p>
            <?php endif; ?>
        </div>
        <?php if ($action !== 'add' && $action !== 'edit'): ?>
        <div class="flex gap-2">
            <!-- Quick link to add vulnerability -->
            <a href="/?page=vulnerabilities&action=add<?= $assetId ? '&asset=' . $assetId : '' ?>"
               class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition shadow-lg">
                <i class="fas fa-plus mr-2"></i>Add Vulnerability
            </a>
            <!-- Quick link to assets if no asset selected -->
            <?php if (!$assetId): ?>
            <a href="/?page=assets" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-server mr-2"></i>Go to Assets
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick Help Box -->
    <?php if ($action !== 'add' && $action !== 'edit' && empty($assetVulns)): ?>
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <h3 class="font-semibold text-blue-800 mb-2">
            <i class="fas fa-info-circle mr-2"></i>Getting Started
        </h3>
        <ol class="text-blue-700 text-sm space-y-1">
            <li>1. Make sure you have created an <strong>Organization</strong></li>
            <li>2. Add at least one <strong>Asset</strong> to the organization</li>
            <li>3. Click <strong>"Add Vulnerability"</strong> button above</li>
            <li>4. Select an asset and choose vulnerabilities from the OWASP list</li>
            <li>5. Set likelihood and impact to calculate risk score</li>
        </ol>
    </div>
    <?php endif; ?>

    <!-- Stats Summary -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Identified</p>
                    <p class="text-2xl font-bold text-red-600"><?= $statusCounts['identified'] ?></p>
                </div>
                <i class="fas fa-exclamation-circle text-3xl text-red-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Mitigated</p>
                    <p class="text-2xl font-bold text-green-600"><?= $statusCounts['mitigated'] ?></p>
                </div>
                <i class="fas fa-check-circle text-3xl text-green-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Accepted</p>
                    <p class="text-2xl font-bold text-blue-600"><?= $statusCounts['accepted'] ?></p>
                </div>
                <i class="fas fa-handshake text-3xl text-blue-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">False Positive</p>
                    <p class="text-2xl font-bold text-gray-600"><?= $statusCounts['false_positive'] ?></p>
                </div>
                <i class="fas fa-times-circle text-3xl text-gray-300"></i>
            </div>
        </div>
    </div>

    <?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Vulnerability Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4"><?= $action === 'add' ? 'Add Vulnerability to Asset' : 'Edit Vulnerability' ?></h2>

        <form method="POST" action="/?page=vulnerabilities">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update_vuln' : 'add_vuln' ?>">
            <?php if ($action === 'edit' && $id): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>
            <?php if ($assetId): ?>
            <input type="hidden" name="asset" value="<?= $assetId ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if ($action === 'add'): ?>
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Select Asset *</label>
                    <select name="asset_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500" required>
                        <option value="">Select an asset...</option>
                        <?php foreach ($assets as $asset): ?>
                        <option value="<?= $asset['id'] ?>" <?= post('asset_id') == $asset['id'] ? 'selected' : '' ?>>
                            <?= e($asset['asset_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Select Vulnerability (OWASP Top 10) *</label>
                    <select name="vulnerability_id" id="vulnerability_select" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500" required>
                        <option value="">Select a vulnerability...</option>
                        <?php foreach ($vulnByCategory as $category => $vulns): ?>
                        <optgroup label="<?= e(ucfirst(str_replace('_', ' ', $category))) ?>">
                            <?php foreach ($vulns as $vuln): ?>
                            <option value="<?= $vuln['id'] ?>"
                                data-likelihood="<?= $vuln['likelihood'] ?>"
                                data-impact="<?= $vuln['impact'] ?>"
                                data-risk="<?= $vuln['risk_score'] ?>"
                                data-controls="<?= e($vuln['related_control_codes'] ?? '') ?>"
                                data-suggested="<?= e($vuln['suggested_control'] ?? '') ?>"
                                <?= post('vulnerability_id') == $vuln['id'] ? 'selected' : '' ?>>
                                <?= e($vuln['vuln_name']) ?> (<?= e($vuln['vuln_code']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="fas fa-info-circle mr-1"></i>Each vulnerability automatically maps to relevant ISO 27001 controls for audit checklist generation.
                    </p>
                </div>

                <!-- Related Controls Display (Module 4.5) -->
                <div class="md:col-span-2 hidden" id="related_controls_box">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-clipboard-check mr-2"></i>Related ISO 27001 Controls (Auto-generated Checklist Items)
                    </label>
                    <div id="related_controls_list" class="space-y-2"></div>
                    <div class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-lightbulb mr-1"></i>
                            <strong>Module 4.5:</strong> When you add this vulnerability, the related audit controls will be automatically suggested for your audit checklist.
                        </p>
                    </div>
                </div>
                <?php else: ?>
                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Vulnerability</label>
                    <p class="text-lg font-semibold text-gray-800"><?= e($editVuln['vuln_name'] ?? 'N/A') ?></p>
                    <input type="hidden" name="vulnerability_id" value="<?= $editVuln['vulnerability_id'] ?? '' ?>">
                    <input type="hidden" name="asset_id" value="<?= $editVuln['asset_id'] ?? '' ?>">
                </div>
                <?php endif; ?>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Likelihood (1-3) *</label>
                    <select name="likelihood" id="likelihood" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500" required>
                        <option value="1" <?= (post('likelihood') ?? $editVuln['likelihood'] ?? '1') == '1' ? 'selected' : '' ?>>1 - Low</option>
                        <option value="2" <?= (post('likelihood') ?? $editVuln['likelihood'] ?? '1') == '2' ? 'selected' : '' ?>>2 - Medium</option>
                        <option value="3" <?= (post('likelihood') ?? $editVuln['likelihood'] ?? '1') == '3' ? 'selected' : '' ?>>3 - High</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Impact (1-3) *</label>
                    <select name="impact" id="impact" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500" required>
                        <option value="1" <?= (post('impact') ?? $editVuln['impact'] ?? '1') == '1' ? 'selected' : '' ?>>1 - Low</option>
                        <option value="2" <?= (post('impact') ?? $editVuln['impact'] ?? '1') == '2' ? 'selected' : '' ?>>2 - Medium</option>
                        <option value="3" <?= (post('impact') ?? $editVuln['impact'] ?? '1') == '3' ? 'selected' : '' ?>>3 - High</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Calculated Risk Score</label>
                    <div id="risk_score_display" class="px-4 py-3 border rounded-lg font-bold text-lg text-center">
                        <span class="text-gray-500">Select likelihood and impact</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Risk Score = Likelihood × Impact</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Status *</label>
                    <select name="status" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500" required>
                        <option value="identified" <?= (post('status') ?? $editVuln['status'] ?? 'identified') === 'identified' ? 'selected' : '' ?>>Identified</option>
                        <option value="mitigated" <?= (post('status') ?? $editVuln['status'] ?? 'identified') === 'mitigated' ? 'selected' : '' ?>>Mitigated</option>
                        <option value="accepted" <?= (post('status') ?? $editVuln['status'] ?? 'identified') === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="false_positive" <?= (post('status') ?? $editVuln['status'] ?? 'identified') === 'false_positive' ? 'selected' : '' ?>>False Positive</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Discovered Date</label>
                    <input type="date" name="discovered_date" value="<?= post('discovered_date') ?? ($editVuln['discovered_date'] ? date('Y-m-d', strtotime($editVuln['discovered_date'])) : date('Y-m-d')) ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500"
                              placeholder="Additional notes about this vulnerability..."><?= e(post('notes') ?? $editVuln['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-save mr-2"></i>Save
                </button>
                <a href="/?page=vulnerabilities<?= $assetId ? '&asset=' . $assetId : '' ?>"
                   class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
    function calculateRiskScore() {
        const likelihood = parseInt(document.getElementById('likelihood').value) || 1;
        const impact = parseInt(document.getElementById('impact').value) || 1;
        const riskScore = likelihood * impact;
        
        const display = document.getElementById('risk_score_display');
        let riskLevel, className;
        
        if (riskScore >= 10) {
            riskLevel = 'Critical';
            className = 'bg-red-600 text-white';
        } else if (riskScore >= 7) {
            riskLevel = 'High';
            className = 'bg-orange-500 text-white';
        } else if (riskScore >= 4) {
            riskLevel = 'Medium';
            className = 'bg-yellow-500 text-black';
        } else {
            riskLevel = 'Low';
            className = 'bg-green-500 text-white';
        }
        
        display.className = 'px-4 py-3 border rounded-lg font-bold text-lg text-center ' + className;
        display.innerHTML = riskScore + ' (' + riskLevel + ')';
    }
    
    // Auto-populate likelihood and impact when vulnerability is selected
    document.getElementById('vulnerability_select')?.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const likelihood = option.getAttribute('data-likelihood');
        const impact = option.getAttribute('data-impact');
        const controls = option.getAttribute('data-controls');
        const suggested = option.getAttribute('data-suggested');

        if (likelihood) document.getElementById('likelihood').value = likelihood;
        if (impact) document.getElementById('impact').value = impact;

        // Show related controls (Module 4.5)
        const controlsBox = document.getElementById('related_controls_box');
        const controlsList = document.getElementById('related_controls_list');
        
        if (controls && controls.trim()) {
            const controlCodes = controls.split(',').map(c => c.trim());
            let html = '<div class="grid grid-cols-1 md:grid-cols-2 gap-2">';
            controlCodes.forEach(code => {
                html += '<div class="p-2 bg-purple-50 border border-purple-200 rounded text-sm">';
                html += '<i class="fas fa-check-square text-purple-600 mr-2"></i><strong>' + code + '</strong>';
                html += '</div>';
            });
            html += '</div>';
            if (suggested) {
                html += '<p class="text-xs text-gray-600 mt-2"><i class="fas fa-lightbulb text-yellow-500 mr-1"></i><strong>Suggested Control:</strong> ' + suggested + '</p>';
            }
            controlsList.innerHTML = html;
            controlsBox.classList.remove('hidden');
        } else {
            controlsBox.classList.add('hidden');
        }

        calculateRiskScore();
    });
    
    document.getElementById('likelihood')?.addEventListener('change', calculateRiskScore);
    document.getElementById('impact')?.addEventListener('change', calculateRiskScore);
    
    // Initial calculation
    calculateRiskScore();
    </script>

    <?php else: ?>
    <!-- Filter -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="/?page=vulnerabilities" class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Asset</label>
                <select name="asset" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">All Assets</option>
                    <?php foreach ($assets as $asset): ?>
                    <option value="<?= $asset['id'] ?>" <?= $assetId == $asset['id'] ? 'selected' : '' ?>>
                        <?= e($asset['asset_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <?php if ($assetId): ?>
                <a href="/?page=vulnerabilities" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Vulnerabilities Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vulnerability</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asset</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Likelihood × Impact</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Risk Score</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Discovered</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($assetVulns as $av): ?>
                <?php
                $riskInfo = getRiskLevelFromScore($av['base_risk_score']);
                ?>
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900"><?= e($av['vuln_name']) ?></div>
                        <div class="text-xs text-gray-500"><?= e($av['vuln_code']) ?> • <?= e(ucfirst(str_replace('_', ' ', $av['category']))) ?></div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900"><?= e($av['asset_name']) ?></div>
                        <div class="text-xs text-gray-500"><?= e($av['org_name']) ?></div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-sm text-gray-600"><?= $av['likelihood'] ?> × <?= $av['impact'] ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-3 py-1 text-sm font-bold rounded-full <?= $riskInfo['class'] ?>">
                            <?= $av['base_risk_score'] ?> (<?= $riskInfo['label'] ?>)
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <?= getStatusBadge($av['status']) ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-500">
                        <?= date('M d, Y', strtotime($av['discovered_date'])) ?>
                    </td>
                    <td class="px-4 py-3 text-sm">
                        <a href="/?page=vulnerabilities&action=edit&id=<?= $av['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-2">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" action="/?page=vulnerabilities" class="inline" onsubmit="return confirm('Are you sure you want to remove this vulnerability from the asset?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="remove_vuln">
                            <input type="hidden" name="id" value="<?= $av['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (empty($assetVulns)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-bug text-6xl mb-4 text-gray-300"></i>
            <p>No vulnerabilities found. <?= hasRole('admin') ? 'Add vulnerabilities to your assets to get started.' : '' ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php
// Include footer
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/footer.php';
}
