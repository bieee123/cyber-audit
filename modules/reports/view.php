<?php
/**
 * Report View/Preview - Module 11: Report Generator
 * Display report preview with print/download options
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$id = get('id');

if (!$id) {
    redirect('/modules/reports/index.php');
}

// Get report data from session or regenerate
if (!isset($_SESSION['report_data']) || $_SESSION['report_data']['audit']['id'] != $id) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare('
            SELECT a.*, o.name as org_name, o.business_sector, o.num_employees, o.system_type, o.exposure_level,
                   u.full_name as auditor_name
            FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            JOIN users u ON a.auditor_id = u.id
            WHERE a.id = ?
        ');
        $stmt->execute([$id]);
        $audit = $stmt->fetch();
        
        if (!$audit) {
            setFlash('error', 'Audit session not found.');
            redirect('/modules/reports/index.php');
        }
        
        $stmt = $db->prepare('
            SELECT 
                SUM(CASE WHEN compliance_status = "compliant" THEN 1 ELSE 0 END) as compliant,
                SUM(CASE WHEN compliance_status = "partially_compliant" THEN 1 ELSE 0 END) as partial,
                SUM(CASE WHEN compliance_status = "non_compliant" THEN 1 ELSE 0 END) as non_compliant,
                SUM(CASE WHEN compliance_status = "not_applicable" THEN 1 ELSE 0 END) as na,
                COUNT(*) as total
            FROM audit_results WHERE audit_session_id = ?
        ');
        $stmt->execute([$id]);
        $compliance = $stmt->fetch();
        
        $applicable = $compliance['total'] - $compliance['na'];
        $compliancePct = $applicable > 0 ? ($compliance['compliant'] / $applicable) * 100 : 0;
        
        $stmt = $db->prepare('
            SELECT f.*, a.asset_name, c.control_name
            FROM findings f
            LEFT JOIN assets a ON f.asset_id = a.id
            LEFT JOIN audit_controls c ON f.control_id = c.id
            WHERE f.audit_session_id = ?
            ORDER BY 
                CASE f.severity WHEN "critical" THEN 1 WHEN "high" THEN 2 WHEN "medium" THEN 3 WHEN "low" THEN 4 END
        ');
        $stmt->execute([$id]);
        $findings = $stmt->fetchAll();
        
        $stmt = $db->prepare('
            SELECT 
                SUM(CASE WHEN v.risk_level = "critical" THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN v.risk_level = "high" THEN 1 ELSE 0 END) as high
            FROM asset_vulnerabilities av
            JOIN vulnerabilities v ON av.vulnerability_id = v.id
            JOIN assets a ON av.asset_id = a.id
            WHERE a.organization_id = ? AND av.status = "identified"
        ');
        $stmt->execute([$audit['organization_id']]);
        $risks = $stmt->fetch();
        
        $stmt = $db->prepare('SELECT * FROM assets WHERE organization_id = ? ORDER BY criticality_score DESC LIMIT 10');
        $stmt->execute([$audit['organization_id']]);
        $assets = $stmt->fetchAll();
        
        $highRisks = ($risks['critical'] ?? 0) + ($risks['high'] ?? 0);
        if ($compliancePct >= 85 && $highRisks === 0) {
            $opinion = 'secure';
            $opinionText = 'SECURE';
            $opinionDesc = 'The organization demonstrates a strong security posture with adequate controls in place.';
        } elseif ($compliancePct >= 60) {
            $opinion = 'acceptable_risk';
            $opinionText = 'ACCEPTABLE RISK';
            $opinionDesc = 'The organization has an acceptable security posture but should address identified gaps.';
        } else {
            $opinion = 'needs_immediate_action';
            $opinionText = 'NEEDS IMMEDIATE ACTION';
            $opinionDesc = 'The organization faces significant security risks requiring immediate attention.';
        }
        
        $_SESSION['report_data'] = [
            'audit' => $audit,
            'compliance' => $compliance,
            'compliance_percentage' => $compliancePct,
            'findings' => $findings,
            'risks' => $risks,
            'assets' => $assets,
            'opinion' => $opinion,
            'opinion_text' => $opinionText,
            'opinion_desc' => $opinionDesc,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
        
    } catch (PDOException $e) {
        setFlash('error', 'An error occurred.');
        redirect('/modules/reports/index.php');
    }
}

$report = $_SESSION['report_data'];
$audit = $report['audit'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Report - <?= e($audit['session_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .page-break { page-break-before: always; }
        }
        .report-section { margin-bottom: 2rem; }
        .report-section h2 { border-bottom: 2px solid #3b82f6; padding-bottom: 0.5rem; margin-bottom: 1rem; }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Action Bar -->
    <div class="no-print bg-white shadow p-4 sticky top-0 z-50">
        <div class="max-w-5xl mx-auto flex justify-between items-center">
            <a href="index.php" class="text-blue-600 hover:underline">
                <i class="fas fa-arrow-left mr-2"></i>Back to Reports
            </a>
            <div class="flex gap-2">
                <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
                <button onclick="exportPDF()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                    <i class="fas fa-download mr-2"></i>Download PDF
                </button>
            </div>
        </div>
    </div>
    
    <!-- Report Content -->
    <div class="max-w-5xl mx-auto p-8">
        <div class="bg-white shadow-lg p-8">
            <!-- Header -->
            <div class="text-center border-b pb-6 mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">CYBERSECURITY AUDIT REPORT</h1>
                <p class="text-lg text-gray-600"><?= e($audit['session_name']) ?></p>
                <p class="text-sm text-gray-500 mt-2">Generated: <?= date('F d, Y') ?></p>
            </div>
            
            <!-- Executive Summary -->
            <div class="report-section">
                <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-file-alt mr-2"></i>Executive Summary</h2>
                <p class="text-gray-700 whitespace-pre-line">
                    <?= e($report['executive_summary'] ?? 'This report presents the findings of the cybersecurity audit conducted for ' . $audit['org_name'] . '.') ?>
                </p>
                <div class="mt-4 grid grid-cols-3 gap-4">
                    <div class="bg-blue-50 p-4 rounded text-center">
                        <p class="text-2xl font-bold text-blue-600"><?= formatNumber($report['compliance_percentage'], 1) ?>%</p>
                        <p class="text-sm text-gray-600">Compliance Score</p>
                    </div>
                    <div class="bg-red-50 p-4 rounded text-center">
                        <p class="text-2xl font-bold text-red-600"><?= $report['risks']['critical'] ?? 0 ?></p>
                        <p class="text-sm text-gray-600">Critical Risks</p>
                    </div>
                    <div class="bg-orange-50 p-4 rounded text-center">
                        <p class="text-2xl font-bold text-orange-600"><?= $report['risks']['high'] ?? 0 ?></p>
                        <p class="text-sm text-gray-600">High Risks</p>
                    </div>
                </div>
            </div>
            
            <!-- Audit Scope -->
            <div class="report-section">
                <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-bullseye mr-2"></i>Audit Scope & Methodology</h2>
                <table class="w-full text-sm">
                    <tr><td class="py-2 font-medium">Organization:</td><td><?= e($audit['org_name']) ?></td></tr>
                    <tr><td class="py-2 font-medium">Business Sector:</td><td><?= e($audit['business_sector']) ?></td></tr>
                    <tr><td class="py-2 font-medium">System Type:</td><td><?= e(ucfirst($audit['system_type'])) ?></td></tr>
                    <tr><td class="py-2 font-medium">Exposure Level:</td><td><?= e(ucfirst($audit['exposure_level'])) ?></td></tr>
                    <tr><td class="py-2 font-medium">Auditor:</td><td><?= e($audit['auditor_name']) ?></td></tr>
                    <tr><td class="py-2 font-medium">Framework:</td><td>ISO/IEC 27001 (Annex A Controls)</td></tr>
                    <tr><td class="py-2 font-medium">Audit Period:</td><td>
                        <?= $audit['start_date'] ? formatDate($audit['start_date']) : 'N/A' ?>
                        <?= $audit['end_date'] ? ' - ' . formatDate($audit['end_date']) : '' ?>
                    </td></tr>
                </table>
            </div>
            
            <!-- Compliance Summary -->
            <div class="report-section page-break">
                <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-chart-pie mr-2"></i>Compliance Summary</h2>
                <div class="mb-4">
                    <div class="flex justify-between text-sm mb-1">
                        <span>Overall Compliance</span>
                        <span class="font-semibold"><?= formatNumber($report['compliance_percentage'], 1) ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="h-4 rounded-full <?= $report['compliance_percentage'] >= 85 ? 'bg-green-500' : ($report['compliance_percentage'] >= 60 ? 'bg-yellow-500' : 'bg-red-500') ?>" 
                             style="width: <?= $report['compliance_percentage'] ?>%"></div>
                    </div>
                </div>
                
                <table class="w-full text-sm border">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="border px-4 py-2 text-left">Status</th>
                            <th class="border px-4 py-2 text-center">Count</th>
                            <th class="border px-4 py-2 text-center">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="border px-4 py-2"><span class="text-green-600">Compliant</span></td>
                            <td class="border px-4 py-2 text-center"><?= $report['compliance']['compliant'] ?></td>
                            <td class="border px-4 py-2 text-center"><?= formatNumber(($report['compliance']['compliant'] / $report['compliance']['total']) * 100, 1) ?>%</td>
                        </tr>
                        <tr>
                            <td class="border px-4 py-2"><span class="text-yellow-600">Partially Compliant</span></td>
                            <td class="border px-4 py-2 text-center"><?= $report['compliance']['partial'] ?></td>
                            <td class="border px-4 py-2 text-center"><?= formatNumber(($report['compliance']['partial'] / $report['compliance']['total']) * 100, 1) ?>%</td>
                        </tr>
                        <tr>
                            <td class="border px-4 py-2"><span class="text-red-600">Non-Compliant</span></td>
                            <td class="border px-4 py-2 text-center"><?= $report['compliance']['non_compliant'] ?></td>
                            <td class="border px-4 py-2 text-center"><?= formatNumber(($report['compliance']['non_compliant'] / $report['compliance']['total']) * 100, 1) ?>%</td>
                        </tr>
                        <tr>
                            <td class="border px-4 py-2"><span class="text-gray-600">Not Applicable</span></td>
                            <td class="border px-4 py-2 text-center"><?= $report['compliance']['na'] ?></td>
                            <td class="border px-4 py-2 text-center"><?= formatNumber(($report['compliance']['na'] / $report['compliance']['total']) * 100, 1) ?>%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Findings -->
            <div class="report-section page-break">
                <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-bug mr-2"></i>Audit Findings</h2>
                <?php if ($report['findings']): ?>
                <div class="space-y-4">
                    <?php foreach ($report['findings'] as $finding): ?>
                    <div class="border rounded-lg p-4 <?= $finding['severity'] === 'critical' ? 'border-red-300 bg-red-50' : ($finding['severity'] === 'high' ? 'border-orange-300 bg-orange-50' : 'border-gray-200') ?>">
                        <div class="flex justify-between items-start">
                            <h4 class="font-semibold text-gray-800"><?= e($finding['finding_title']) ?></h4>
                            <span class="px-2 py-1 text-xs font-bold rounded 
                                <?= $finding['severity'] === 'critical' ? 'bg-red-600 text-white' : 
                                   ($finding['severity'] === 'high' ? 'bg-orange-500 text-white' : 
                                   ($finding['severity'] === 'medium' ? 'bg-yellow-500 text-black' : 'bg-green-500 text-white')) ?>">
                                <?= e(ucfirst($finding['severity'])) ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-700 mt-2"><strong>Issue:</strong> <?= nl2br(e($finding['issue_description'])) ?></p>
                        <?php if ($finding['risk_description']): ?>
                        <p class="text-sm text-gray-600 mt-1"><strong>Risk:</strong> <?= nl2br(e($finding['risk_description'])) ?></p>
                        <?php endif; ?>
                        <?php if ($finding['recommendation']): ?>
                        <p class="text-sm text-gray-600 mt-1"><strong>Recommendation:</strong> <?= nl2br(e($finding['recommendation'])) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500">No findings recorded.</p>
                <?php endif; ?>
            </div>
            
            <!-- Final Opinion -->
            <div class="report-section page-break">
                <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-gavel mr-2"></i>Final Audit Opinion</h2>
                <div class="bg-gray-50 border-l-4 <?= $report['opinion'] === 'secure' ? 'border-green-500' : ($report['opinion'] === 'needs_immediate_action' ? 'border-red-500' : 'border-yellow-500') ?> p-6">
                    <p class="text-2xl font-bold <?= $report['opinion'] === 'secure' ? 'text-green-600' : ($report['opinion'] === 'needs_immediate_action' ? 'text-red-600' : 'text-yellow-600') ?>">
                        <?= $report['opinion_text'] ?>
                    </p>
                    <p class="text-gray-700 mt-2"><?= $report['opinion_desc'] ?></p>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="border-t pt-6 mt-8 text-center text-sm text-gray-500">
                <p>This report was generated by the CyberSecurity Audit Platform.</p>
                <p>Confidential - For internal use only.</p>
            </div>
        </div>
    </div>
    
    <script>
    function exportPDF() {
        window.print();
        // Note: For actual PDF export, integrate with a server-side PDF library like dompdf
        // This triggers print dialog which can save as PDF
    }
    </script>
</body>
</html>
