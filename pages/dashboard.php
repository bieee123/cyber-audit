<?php
/**
 * Dashboard Page
 */

// Get statistics
try {
    $db = getDB();
    $userId = getCurrentUserId();

    if (hasRole('admin')) {
        $stmt = $db->query('SELECT COUNT(*) FROM organizations');
        $orgCount = $stmt->fetchColumn();

        $stmt = $db->query('SELECT COUNT(*) FROM assets');
        $assetCount = $stmt->fetchColumn();

        $stmt = $db->query('SELECT COUNT(*) FROM audit_sessions');
        $auditCount = $stmt->fetchColumn();

        $stmt = $db->query('SELECT COUNT(*) FROM findings WHERE status != "resolved"');
        $openFindings = $stmt->fetchColumn();

        $stmt = $db->query('
            SELECT COUNT(*) FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            WHERE av.status = "identified" AND v.risk_level = "critical"
        ');
        $criticalRisks = $stmt->fetchColumn();
    } else {
        $stmt = $db->prepare('
            SELECT COUNT(DISTINCT o.id) FROM organizations o
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
        ');
        $stmt->execute([$userId]);
        $orgCount = $stmt->fetchColumn();

        $stmt = $db->prepare('
            SELECT COUNT(DISTINCT a.id) FROM assets a
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
        ');
        $stmt->execute([$userId]);
        $assetCount = $stmt->fetchColumn();

        $stmt = $db->prepare('
            SELECT COUNT(DISTINCT au.id) FROM audit_sessions au
            JOIN organizations o ON au.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
        ');
        $stmt->execute([$userId]);
        $auditCount = $stmt->fetchColumn();

        $stmt = $db->prepare('
            SELECT COUNT(DISTINCT f.id) FROM findings f
            JOIN audit_sessions a ON f.audit_session_id = a.id
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ? AND f.status != "resolved"
        ');
        $stmt->execute([$userId]);
        $openFindings = $stmt->fetchColumn();

        $stmt = $db->prepare('
            SELECT COUNT(DISTINCT av.id) FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            JOIN assets a ON av.asset_id = a.id
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ? AND av.status = "identified" AND v.risk_level = "critical"
        ');
        $stmt->execute([$userId]);
        $criticalRisks = $stmt->fetchColumn();
    }

    // Recent audits
    $stmt = $db->prepare('
        SELECT a.*, o.name as org_name
        FROM audit_sessions a
        JOIN organizations o ON a.organization_id = o.id
        ' . (hasRole('admin') ? '' : '
        JOIN organization_users ou ON o.id = ou.organization_id
        WHERE ou.user_id = ?
        ') . '
        ORDER BY a.created_at DESC
        LIMIT 5
    ');
    if (!hasRole('admin')) {
        $stmt->execute([$userId]);
    } else {
        $stmt->execute();
    }
    $recentAudits = $stmt->fetchAll();

    // Recent findings
    $stmt = $db->prepare('
        SELECT f.*, a.session_name, o.name as org_name
        FROM findings f
        JOIN audit_sessions a ON f.audit_session_id = a.id
        JOIN organizations o ON a.organization_id = o.id
        ' . (hasRole('admin') ? '' : '
        JOIN organization_users ou ON o.id = ou.organization_id
        WHERE ou.user_id = ?
        ') . '
        ORDER BY f.created_at DESC
        LIMIT 5
    ');
    if (!hasRole('admin')) {
        $stmt->execute([$userId]);
    } else {
        $stmt->execute();
    }
    $recentFindings = $stmt->fetchAll();

} catch (PDOException $e) {
    $orgCount = 0;
    $assetCount = 0;
    $auditCount = 0;
    $openFindings = 0;
    $criticalRisks = 0;
    $recentAudits = [];
    $recentFindings = [];
}
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-tachometer-alt mr-3 text-blue-600"></i>Dashboard
            </h1>
            <p class="text-gray-600 mt-2">Welcome back, <?= e(getCurrentUser()['full_name']) ?>!</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500 bg-white px-3 py-1.5 rounded-lg border border-gray-200">
                <i class="fas fa-calendar mr-2 text-gray-400"></i><?= date('M d, Y') ?>
            </span>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
        <!-- Organizations Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Organizations</p>
            <p class="text-4xl font-bold text-gray-900 leading-none mt-2"><?= $orgCount ?></p>
        </div>

        <!-- Assets Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Assets</p>
            <p class="text-4xl font-bold text-gray-900 leading-none mt-2"><?= $assetCount ?></p>
        </div>

        <!-- Audit Sessions Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Audit Sessions</p>
            <p class="text-4xl font-bold text-gray-900 leading-none mt-2"><?= $auditCount ?></p>
        </div>

        <!-- Open Findings Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Open Findings</p>
            <p class="text-4xl font-bold text-orange-600 leading-none mt-2"><?= $openFindings ?></p>
        </div>

        <!-- Critical Risks Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-gray-500">Critical Risks</p>
            <p class="text-4xl font-bold text-red-600 leading-none mt-2"><?= $criticalRisks ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Audits -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-bold text-gray-900">
                    <i class="fas fa-history mr-2 text-blue-600"></i>Recent Audit Sessions
                </h2>
                <a href="?page=audit" class="text-sm font-medium text-blue-600 hover:text-blue-700 transition flex items-center">
                    View All <i class="fas fa-arrow-right ml-1.5"></i>
                </a>
            </div>

            <?php if ($recentAudits): ?>
            <div class="space-y-2.5">
                <?php foreach ($recentAudits as $audit): ?>
                <div class="group flex justify-between items-center p-4 bg-gray-50 rounded-xl hover:bg-blue-50 hover:border hover:border-blue-200 transition-all duration-200">
                    <div class="flex-1">
                        <p class="font-semibold text-gray-900 group-hover:text-blue-900"><?= e($audit['session_name']) ?></p>
                        <p class="text-sm text-gray-500 group-hover:text-blue-700 mt-0.5"><?= e($audit['org_name']) ?></p>
                    </div>
                    <span class="px-3 py-1.5 text-xs font-semibold rounded-full
                        <?= $audit['status'] === 'completed' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' ?>">
                        <?= e(ucfirst(str_replace('_', ' ', $audit['status']))) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-clipboard-check text-5xl text-gray-300 mb-3"></i>
                <p class="text-gray-500">No audit sessions yet.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Findings -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-bold text-gray-900">
                    <i class="fas fa-bug mr-2 text-red-600"></i>Recent Findings
                </h2>
                <a href="?page=findings" class="text-sm font-medium text-blue-600 hover:text-blue-700 transition flex items-center">
                    View All <i class="fas fa-arrow-right ml-1.5"></i>
                </a>
            </div>

            <?php if ($recentFindings): ?>
            <div class="space-y-2.5">
                <?php foreach ($recentFindings as $finding): ?>
                <div class="group flex justify-between items-center p-4 bg-gray-50 rounded-xl hover:bg-red-50 hover:border hover:border-red-200 transition-all duration-200">
                    <div class="flex-1">
                        <p class="font-semibold text-gray-900 group-hover:text-red-900"><?= e($finding['finding_title']) ?></p>
                        <p class="text-sm text-gray-500 group-hover:text-red-700 mt-0.5"><?= e($finding['session_name']) ?></p>
                    </div>
                    <span class="px-3 py-1.5 text-xs font-semibold rounded-full shadow-sm
                        <?= $finding['severity'] === 'critical' ? 'bg-red-600 text-white' :
                           ($finding['severity'] === 'high' ? 'bg-orange-500 text-white' :
                           ($finding['severity'] === 'medium' ? 'bg-yellow-500 text-gray-900' : 'bg-green-500 text-white')) ?>">
                        <?= e(ucfirst($finding['severity'])) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-bug text-5xl text-gray-300 mb-3"></i>
                <p class="text-gray-500">No findings yet.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mt-8 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-5">
            <i class="fas fa-bolt mr-2 text-yellow-500"></i>Quick Actions
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php if (hasAnyRole(['admin', 'auditor'])): ?>
            <a href="?page=organizations&action=create"
               class="group p-5 bg-gradient-to-br from-blue-50 to-blue-100/50 rounded-xl text-center hover:shadow-md hover:shadow-blue-200/50 hover:-translate-y-0.5 transition-all duration-300 border border-blue-100">
                <i class="fas fa-building text-3xl text-blue-600 mb-2.5 group-hover:scale-110 transition-transform"></i>
                <p class="text-sm font-semibold text-blue-800">Add Organization</p>
            </a>
            <a href="?page=assets&action=create"
               class="group p-5 bg-gradient-to-br from-purple-50 to-purple-100/50 rounded-xl text-center hover:shadow-md hover:shadow-purple-200/50 hover:-translate-y-0.5 transition-all duration-300 border border-purple-100">
                <i class="fas fa-server text-3xl text-purple-600 mb-2.5 group-hover:scale-110 transition-transform"></i>
                <p class="text-sm font-semibold text-purple-800">Add Asset</p>
            </a>
            <a href="?page=audit&action=create"
               class="group p-5 bg-gradient-to-br from-green-50 to-green-100/50 rounded-xl text-center hover:shadow-md hover:shadow-green-200/50 hover:-translate-y-0.5 transition-all duration-300 border border-green-100">
                <i class="fas fa-clipboard-check text-3xl text-green-600 mb-2.5 group-hover:scale-110 transition-transform"></i>
                <p class="text-sm font-semibold text-green-800">New Audit</p>
            </a>
            <a href="?page=risk"
               class="group p-5 bg-gradient-to-br from-orange-50 to-orange-100/50 rounded-xl text-center hover:shadow-md hover:shadow-orange-200/50 hover:-translate-y-0.5 transition-all duration-300 border border-orange-100">
                <i class="fas fa-chart-line text-3xl text-orange-600 mb-2.5 group-hover:scale-110 transition-transform"></i>
                <p class="text-sm font-semibold text-orange-800">Risk Dashboard</p>
            </a>
            <?php endif; ?>

            <?php if (hasRole('admin')): ?>
            <a href="?page=users"
               class="group p-5 bg-gradient-to-br from-gray-50 to-gray-100/50 rounded-xl text-center hover:shadow-md hover:shadow-gray-200/50 hover:-translate-y-0.5 transition-all duration-300 border border-gray-100">
                <i class="fas fa-users text-3xl text-gray-600 mb-2.5 group-hover:scale-110 transition-transform"></i>
                <p class="text-sm font-semibold text-gray-800">Manage Users</p>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
