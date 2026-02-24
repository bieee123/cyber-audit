<?php
/**
 * Access Denied Page - 403 Forbidden
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAuth();

$showSidebar = true;
$pageTitle = 'Access Denied';

// Get required role from URL if provided
$requiredRole = get('role');
$currentPage = get('page');

// Map of roles and their permissions
$rolePermissions = [
    'admin' => 'Administrator',
    'auditor' => 'Auditor',
    'auditee' => 'Auditee'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - <?= e($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="max-w-2xl w-full">
            <!-- Access Denied Card -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="text-center">
                    <div class="mx-auto w-24 h-24 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-lock text-4xl text-red-600"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">
                        <i class="fas fa-ban mr-2"></i>Access Denied
                    </h1>
                    <p class="text-gray-600 mb-6">
                        You don't have permission to access this page.
                    </p>
                    
                    <?php if ($requiredRole): ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-yellow-800">
                            <i class="fas fa-shield-alt mr-2"></i>
                            <strong>Required Role:</strong> <?= e(ucfirst($requiredRole)) ?>
                            <?php if (isset($rolePermissions[$requiredRole])): ?>
                            (<?= e($rolePermissions[$requiredRole]) ?>)
                            <?php endif; ?>
                        </p>
                        <p class="text-yellow-700 mt-2">
                            <i class="fas fa-user mr-2"></i>
                            <strong>Your Role:</strong> <?= e(ucfirst(getCurrentUser()['role'] ?? 'Unknown')) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Role Information Table -->
                    <div class="text-left bg-gray-50 rounded-lg p-4 mb-6">
                        <h3 class="font-semibold text-gray-800 mb-3">
                            <i class="fas fa-info-circle mr-2"></i>Role Permissions:
                        </h3>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="py-2 text-left">Page/Feature</th>
                                    <th class="py-2 text-center">Admin</th>
                                    <th class="py-2 text-center">Auditor</th>
                                    <th class="py-2 text-center">Auditee</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-700">
                                <tr class="border-b">
                                    <td class="py-2">Dashboard</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Organizations</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Assets</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Vulnerabilities</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Risk Assessment</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Security Audit</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Findings</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">Reports</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr class="border-b">
                                    <td class="py-2">User Management</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                                <tr>
                                    <td class="py-2">AI Assistant</td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-check text-green-600"></i></td>
                                    <td class="py-2 text-center"><i class="fas fa-times text-red-600"></i></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="flex gap-4 justify-center">
                        <a href="/?page=dashboard" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-home mr-2"></i>Go to Dashboard
                        </a>
                        <a href="javascript:history.back()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                            <i class="fas fa-arrow-left mr-2"></i>Go Back
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- User Info -->
            <div class="mt-6 text-center text-sm text-gray-600">
                <p>
                    Logged in as: <strong><?= e(getCurrentUser()['full_name'] ?? 'Unknown') ?></strong>
                    (<?= e(ucfirst(getCurrentUser()['role'] ?? 'Unknown')) ?>)
                </p>
                <p class="mt-1">
                    Need different access? Contact your system administrator.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
