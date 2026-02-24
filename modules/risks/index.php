<?php
/**
 * Risk Assessment Dashboard - Module 5: Risk Assessment Engine
 * View risk matrix, scores, and analysis
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$pageTitle = 'Risk Assessment';
$orgId = get('org');

try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    // Get organizations user has access to
    if (hasRole('admin')) {
        if ($orgId) {
            $stmt = $db->prepare('SELECT * FROM organizations WHERE id = ?');
            $stmt->execute([$orgId]);
            $organization = $stmt->fetch();
        } else {
            $organization = null;
        }
        $stmt = $db->query('SELECT id, name FROM organizations ORDER BY name');
    } else {
        $stmt = $db->prepare('
            SELECT o.id, o.name FROM organizations o
            INNER JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY o.name
        ');
        $stmt->execute([$userId]);
        
        if ($orgId) {
            $stmt = $db->prepare('SELECT * FROM organizations WHERE id = ?');
            $stmt->execute([$orgId]);
            $organization = $stmt->fetch();
        } else {
            $organization = null;
        }
    }
    $organizations = $stmt->fetchAll();
    
    // Get risk summary for organization or all
    if ($orgId && $organization) {
        // Specific organization
        $stmt = $db->prepare('
            SELECT
                COUNT(DISTINCT a.id) as total_assets,
                COUNT(DISTINCT av.id) as total_vulnerabilities,
                SUM(CASE WHEN (av.likelihood * av.impact) >= 9 AND av.status = "identified" THEN 1 ELSE 0 END) as critical_risks,
                SUM(CASE WHEN (av.likelihood * av.impact) >= 7 AND (av.likelihood * av.impact) < 9 AND av.status = "identified" THEN 1 ELSE 0 END) as high_risks,
                SUM(CASE WHEN (av.likelihood * av.impact) >= 4 AND (av.likelihood * av.impact) < 7 AND av.status = "identified" THEN 1 ELSE 0 END) as medium_risks,
                SUM(CASE WHEN (av.likelihood * av.impact) < 4 AND av.status = "identified" THEN 1 ELSE 0 END) as low_risks,
                AVG(av.likelihood * av.impact) as avg_risk_score
            FROM assets a
            LEFT JOIN asset_vulnerabilities av ON a.id = av.asset_id
            WHERE a.organization_id = ?
        ');
        $stmt->execute([$orgId]);
        $riskSummary = $stmt->fetch();

        // Get risks by category
        $stmt = $db->prepare('
            SELECT v.category, COUNT(*) as count, AVG(av.likelihood * av.impact) as avg_score
            FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            JOIN assets a ON av.asset_id = a.id
            WHERE a.organization_id = ? AND av.status = "identified"
            GROUP BY v.category
            ORDER BY count DESC
        ');
        $stmt->execute([$orgId]);
        $risksByCategory = $stmt->fetchAll();

        // Get top risks
        $stmt = $db->prepare('
            SELECT a.asset_name, v.vuln_name, (av.likelihood * av.impact) as risk_score,
                CASE
                    WHEN (av.likelihood * av.impact) >= 9 THEN "critical"
                    WHEN (av.likelihood * av.impact) >= 7 THEN "high"
                    WHEN (av.likelihood * av.impact) >= 4 THEN "medium"
                    ELSE "low"
                END as risk_level,
                v.description, av.id as av_id, av.likelihood, av.impact
            FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            JOIN assets a ON av.asset_id = a.id
            WHERE a.organization_id = ? AND av.status = "identified"
            ORDER BY (av.likelihood * av.impact) DESC
            LIMIT 10
        ');
        $stmt->execute([$orgId]);
        $topRisks = $stmt->fetchAll();

        // Get risk matrix data (using actual likelihood/impact from asset_vulnerabilities)
        $stmt = $db->prepare('
            SELECT
                av.likelihood,
                av.impact,
                (av.likelihood * av.impact) as risk_score,
                COUNT(*) as count
            FROM asset_vulnerabilities av
            JOIN assets a ON av.asset_id = a.id
            WHERE a.organization_id = ? AND av.status = "identified"
            GROUP BY av.likelihood, av.impact
        ');
        $stmt->execute([$orgId]);
        $riskMatrixData = $stmt->fetchAll();

    } else {
        // All organizations aggregate
        $orgIds = array_column($organizations, 'id');
        if (empty($orgIds)) {
            $riskSummary = ['total_assets' => 0, 'total_vulnerabilities' => 0, 'critical_risks' => 0, 'high_risks' => 0, 'medium_risks' => 0, 'low_risks' => 0, 'avg_risk_score' => 0];
            $risksByCategory = [];
            $topRisks = [];
            $riskMatrixData = [];
        } else {
            $placeholders = implode(',', array_fill(0, count($orgIds), '?'));
            $stmt = $db->prepare("
                SELECT
                    COUNT(DISTINCT a.id) as total_assets,
                    COUNT(DISTINCT av.id) as total_vulnerabilities,
                    SUM(CASE WHEN (av.likelihood * av.impact) >= 9 AND av.status = 'identified' THEN 1 ELSE 0 END) as critical_risks,
                    SUM(CASE WHEN (av.likelihood * av.impact) >= 7 AND (av.likelihood * av.impact) < 9 AND av.status = 'identified' THEN 1 ELSE 0 END) as high_risks,
                    SUM(CASE WHEN (av.likelihood * av.impact) >= 4 AND (av.likelihood * av.impact) < 7 AND av.status = 'identified' THEN 1 ELSE 0 END) as medium_risks,
                    SUM(CASE WHEN (av.likelihood * av.impact) < 4 AND av.status = 'identified' THEN 1 ELSE 0 END) as low_risks,
                    AVG(av.likelihood * av.impact) as avg_risk_score
                FROM assets a
                LEFT JOIN asset_vulnerabilities av ON a.id = av.asset_id
                WHERE a.organization_id IN ($placeholders)
            ");
            $stmt->execute($orgIds);
            $riskSummary = $stmt->fetch();

            $stmt = $db->prepare("
                SELECT v.category, COUNT(*) as count, AVG(av.likelihood * av.impact) as avg_score
                FROM asset_vulnerabilities av
                JOIN vulnerabilities v ON av.vulnerability_id = v.id
                JOIN assets a ON av.asset_id = a.id
                WHERE a.organization_id IN ($placeholders) AND av.status = 'identified'
                GROUP BY v.category
                ORDER BY count DESC
            ");
            $stmt->execute($orgIds);
            $risksByCategory = $stmt->fetchAll();

            $stmt = $db->prepare("
                SELECT a.asset_name, v.vuln_name, (av.likelihood * av.impact) as risk_score,
                    CASE
                        WHEN (av.likelihood * av.impact) >= 9 THEN 'critical'
                        WHEN (av.likelihood * av.impact) >= 7 THEN 'high'
                        WHEN (av.likelihood * av.impact) >= 4 THEN 'medium'
                        ELSE 'low'
                    END as risk_level,
                    v.description, av.id as av_id, av.likelihood, av.impact
                FROM asset_vulnerabilities av
                JOIN vulnerabilities v ON av.vulnerability_id = v.id
                JOIN assets a ON av.asset_id = a.id
                WHERE a.organization_id IN ($placeholders) AND av.status = 'identified'
                ORDER BY (av.likelihood * av.impact) DESC
                LIMIT 10
            ");
            $stmt->execute($orgIds);
            $topRisks = $stmt->fetchAll();

            $stmt = $db->prepare("
                SELECT av.likelihood, av.impact, (av.likelihood * av.impact) as risk_score, COUNT(*) as count
                FROM asset_vulnerabilities av
                JOIN assets a ON av.asset_id = a.id
                WHERE a.organization_id IN ($placeholders) AND av.status = 'identified'
                GROUP BY av.likelihood, av.impact
            ");
            $stmt->execute($orgIds);
            $riskMatrixData = $stmt->fetchAll();
        }
    }
    
} catch (PDOException $e) {
    setFlash('error', 'An error occurred.');
    $riskSummary = ['total_assets' => 0, 'total_vulnerabilities' => 0, 'critical_risks' => 0, 'high_risks' => 0, 'medium_risks' => 0, 'low_risks' => 0, 'avg_risk_score' => 0];
    $risksByCategory = [];
    $topRisks = [];
    $riskMatrixData = [];
}

// Build risk matrix
$riskMatrix = [];
for ($i = 3; $i >= 1; $i--) {
    for ($j = 1; $j <= 3; $j++) {
        $score = $i * $j;
        // Risk level based on score: 9=Critical, 7-8=High, 4-6=Medium, 1-3=Low
        if ($score >= 9) $level = 'critical';
        elseif ($score >= 7) $level = 'high';
        elseif ($score >= 4) $level = 'medium';
        else $level = 'low';
        
        $count = 0;
        foreach ($riskMatrixData as $rm) {
            if ($rm['likelihood'] == $j && $rm['impact'] == $i) {
                $count = (int)$rm['count'];
                break;
            }
        }
        $riskMatrix[$i][$j] = ['score' => $score, 'level' => $level, 'count' => $count];
    }
}

// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/header.php';
endif;
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-chart-line mr-3"></i>Risk Assessment Dashboard
        </h1>
        
        <!-- Organization Filter -->
        <form method="GET" class="flex gap-2">
            <select name="org" class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">All Organizations</option>
                <?php foreach ($organizations as $org): ?>
                <option value="<?= $org['id'] ?>" <?= $orgId == $org['id'] ? 'selected' : '' ?>>
                    <?= e($org['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                <i class="fas fa-filter"></i>
            </button>
        </form>
    </div>
    
    <?php if ($orgId && $organization): ?>
    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
        <p class="text-blue-800">
            <i class="fas fa-building mr-2"></i>Viewing risks for: <strong><?= e($organization['name']) ?></strong>
        </p>
    </div>
    <?php endif; ?>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500 text-sm">Total Assets</p>
            <p class="text-3xl font-bold text-gray-800"><?= $riskSummary['total_assets'] ?? 0 ?></p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500 text-sm">Total Vulnerabilities</p>
            <p class="text-3xl font-bold text-gray-800"><?= $riskSummary['total_vulnerabilities'] ?? 0 ?></p>
        </div>
        <div class="bg-red-50 rounded-lg shadow p-4 border-l-4 border-red-500">
            <p class="text-red-600 text-sm">Critical Risks</p>
            <p class="text-3xl font-bold text-red-700"><?= $riskSummary['critical_risks'] ?? 0 ?></p>
        </div>
        <div class="bg-orange-50 rounded-lg shadow p-4 border-l-4 border-orange-500">
            <p class="text-orange-600 text-sm">High Risks</p>
            <p class="text-3xl font-bold text-orange-700"><?= $riskSummary['high_risks'] ?? 0 ?></p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500 text-sm">Avg Risk Score</p>
            <p class="text-3xl font-bold text-gray-800"><?= formatNumber($riskSummary['avg_risk_score'] ?? 0, 1) ?></p>
        </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Risk Matrix -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">
                <i class="fas fa-th mr-2"></i>Risk Matrix
            </h2>
            <div class="aspect-square">
                <div class="grid grid-cols-3 gap-2 h-full">
                    <?php for ($i = 3; $i >= 1; $i--): ?>
                        <?php for ($j = 1; $j <= 3; $j++): ?>
                            <?php $cell = $riskMatrix[$i][$j]; ?>
                            <div class="relative border rounded-lg p-2 flex flex-col items-center justify-center
                                <?= $cell['level'] === 'critical' ? 'bg-red-600 text-white' : 
                                   ($cell['level'] === 'high' ? 'bg-orange-500 text-white' : 
                                   ($cell['level'] === 'medium' ? 'bg-yellow-400 text-black' : 'bg-green-500 text-white')) ?>">
                                <span class="text-xs opacity-75">Impact <?= $i ?> × Likelihood <?= $j ?></span>
                                <span class="text-2xl font-bold"><?= $cell['score'] ?></span>
                                <span class="text-xs font-semibold"><?= strtoupper($cell['level']) ?></span>
                                <?php if ($cell['count'] > 0): ?>
                                <span class="absolute top-1 right-1 bg-white bg-opacity-30 rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold">
                                    <?= $cell['count'] ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    <?php endfor; ?>
                </div>
                <div class="flex justify-between mt-2 text-xs text-gray-500">
                    <span>Likelihood →</span>
                </div>
            </div>
            <div class="mt-2 text-sm text-gray-600">
                <p><strong>Impact</strong> (vertical axis) increases from bottom to top</p>
                <p><strong>Likelihood</strong> (horizontal axis) increases from left to right</p>
            </div>
        </div>
        
        <!-- Risks by Category -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">
                <i class="fas fa-folder mr-2"></i>Risks by Category
            </h2>
            <?php if ($risksByCategory): ?>
            <div class="space-y-3">
                <?php foreach ($risksByCategory as $cat): ?>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span><?= e(ucfirst(str_replace('_', ' ', $cat['category']))) ?></span>
                        <span class="font-semibold"><?= $cat['count'] ?> risks (avg: <?= formatNumber($cat['avg_score'], 1) ?>)</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="h-2 rounded-full 
                            <?= $cat['avg_score'] >= 7 ? 'bg-red-500' : 
                               ($cat['avg_score'] >= 4 ? 'bg-orange-500' : 'bg-yellow-500') ?>"
                             style="width: <?= min(100, ($cat['avg_score'] / 9) * 100) ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-center py-8">No risk data available.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Top Risks -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold mb-4">
            <i class="fas fa-exclamation-triangle mr-2"></i>Top Priority Risks
        </h2>
        
        <?php if ($topRisks): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asset</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vulnerability</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">L × I</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Risk Level</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($topRisks as $risk): ?>
                <tr>
                    <td class="px-4 py-3 font-medium"><?= e($risk['asset_name']) ?></td>
                    <td class="px-4 py-3"><?= e($risk['vuln_name']) ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="font-semibold"><?= $risk['likelihood'] ?> × <?= $risk['impact'] ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-3 py-1 text-xs font-bold rounded-full
                            <?= $risk['risk_level'] === 'critical' ? 'bg-red-600 text-white' :
                               ($risk['risk_level'] === 'high' ? 'bg-orange-500 text-white' :
                               ($risk['risk_level'] === 'medium' ? 'bg-yellow-500 text-black' : 'bg-green-500 text-white')) ?>">
                            <?= e(ucfirst($risk['risk_level'])) ?> (<?= $risk['risk_score'] ?>)
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?= e(substr($risk['description'], 0, 80)) ?>...</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-gray-500 text-center py-8">No identified risks. Add vulnerabilities to assets to see them here.</p>
        <?php endif; ?>
    </div>
</div>

<?php 
// Only include header/footer if this file is called directly (not via router)
if (!isset($routerLoaded)): 
    include __DIR__ . '/../../includes/footer.php';
endif;
?>
