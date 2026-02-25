<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'CyberSecurity Audit Platform') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-transition {
            transition: all 0.3s ease-in-out;
        }
        .icon-transition {
            transition: transform 0.3s ease-in-out;
        }
        /* Collapsed sidebar - Web IDS style */
        .sidebar-collapsed {
            width: 5rem !important;
        }
        .sidebar-collapsed .sidebar-text {
            display: none !important;
        }
        .sidebar-collapsed .sidebar-logo-text {
            display: none !important;
        }
        .sidebar-collapsed .user-info {
            display: none !important;
        }
        .sidebar-collapsed .logout-text {
            display: none !important;
        }
        .sidebar-collapsed .nav-item-text {
            display: none !important;
        }
        .sidebar-collapsed #logout-container {
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
        }
        /* Center header content when collapsed */
        .sidebar-collapsed .sidebar-header-content {
            justify-content: center !important;
        }
        /* Hide toggle button when sidebar is collapsed */
        .sidebar-collapsed #sidebarToggle {
            display: none !important;
        }
        /* Shield icon sizing and alignment - match dashboard icon */
        .sidebar-collapsed .fa-shield-alt {
            margin-right: 0 !important;
            font-size: 1.25rem !important; /* Same as nav icons */
        }
        .sidebar-collapsed .sidebar-header-icon {
            width: 2.5rem !important;
            height: 2.5rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 !important;
        }
        .sidebar-collapsed .sidebar-header-content > div {
            margin: 0 !important;
        }
        .main-collapsed {
            margin-left: 5rem !important;
        }
        /* Custom scrollbar */
        .sidebar-nav-container::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-nav-container::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
        }
        .sidebar-nav-container::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        .sidebar-nav-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.3);
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php if (isset($showSidebar) && $showSidebar && isLoggedIn()): ?>
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-gray-900 text-white fixed h-screen overflow-hidden sidebar-transition z-0 flex flex-col">
            <!-- Sidebar Container -->
            <div class="flex flex-col h-full overflow-hidden">
                <!-- Header with Toggle -->
                <div class="p-4 border-b border-white/10 flex-shrink-0">
                    <div class="flex items-center justify-between sidebar-header-content">
                        <div class="flex items-center overflow-hidden flex-1">
                            <div class="w-17 h-17 rounded-lg flex items-center justify-center flex-shrink-0 sidebar-header-icon">
                                <i class="fas fa-shield-alt text-base text-blue-400"></i>
                            </div>
                            <h1 class="text-base font-semibold ml-2.5 sidebar-logo-text whitespace-nowrap sidebar-transition">CyberAudit</h1>
                        </div>
                        <button id="sidebarToggle" onclick="toggleSidebar()" class="w-7 h-7 rounded-md border border-white/20 bg-white/5 hover:bg-white/10 text-gray-300 hover:text-white flex items-center justify-center sidebar-transition flex-shrink-0">
                            <i class="fas fa-chevron-left text-xs icon-transition"></i>
                        </button>
                    </div>
                </div>

                <!-- User Info Card -->
                <?php $user = getCurrentUser(); ?>
                <div class="p-4 user-info sidebar-transition flex-shrink-0">
                    <div class="bg-white/5 rounded-lg p-3 border border-white/10">
                        <p class="font-medium text-sm"><?= e($user['full_name']) ?></p>
                        <p class="text-xs text-gray-400 capitalize mt-0.5"><?= e($user['role']) ?></p>
                    </div>
                </div>

                <!-- Navigation - Scrollable -->
                <div class="sidebar-nav-container flex-1 overflow-y-auto px-3 py-2">
                    <nav class="space-y-1">
                        <a href="/?page=dashboard" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= ((!isset($_GET['page']) || $_GET['page'] == 'dashboard') && strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') === false) ? 'active' : '' ?>" title="Dashboard">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= ((!isset($_GET['page']) || $_GET['page'] == 'dashboard') && strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') === false) ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-home text-base <?= ((!isset($_GET['page']) || $_GET['page'] == 'dashboard') && strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') === false) ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= ((!isset($_GET['page']) || $_GET['page'] == 'dashboard') && strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') === false) ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Dashboard</span>
                            <?php if ((!isset($_GET['page']) || $_GET['page'] == 'dashboard') && strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') === false && strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') === false): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>

                        <?php if (hasAnyRole(['admin', 'auditor'])): ?>
                        <a href="/?page=organizations" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'organizations') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') !== false) ? 'active' : '' ?>" title="Organizations">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'organizations') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') !== false) ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-building text-base <?= (isset($_GET['page']) && $_GET['page'] == 'organizations') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') !== false) ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'organizations') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') !== false) ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Organizations</span>
                            <?php if ((isset($_GET['page']) && $_GET['page'] == 'organizations') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/organizations/view.php') !== false)): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=assets" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'assets') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') !== false) ? 'active' : '' ?>" title="Assets">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'assets') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') !== false) ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-server text-base <?= (isset($_GET['page']) && $_GET['page'] == 'assets') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') !== false) ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'assets') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') !== false) ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Assets</span>
                            <?php if ((isset($_GET['page']) && $_GET['page'] == 'assets') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/assets/view.php') !== false)): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=vulnerabilities" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'vulnerabilities') ? 'active' : '' ?>" title="Vulnerabilities">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'vulnerabilities') ? 'bg-gradient-to-br from-red-600 to-red-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-bug text-base <?= (isset($_GET['page']) && $_GET['page'] == 'vulnerabilities') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'vulnerabilities') ? 'text-red-400' : 'text-gray-300 group-hover:text-white' ?>">Vulnerabilities</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'vulnerabilities'): ?>
                            <div class="ml-auto w-1 h-5 bg-red-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=risk" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'risk') ? 'active' : '' ?>" title="Risk Assessment">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'risk') ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-exclamation-triangle text-base <?= (isset($_GET['page']) && $_GET['page'] == 'risk') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'risk') ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Risk</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'risk'): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=audit" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'audit') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') !== false) ? 'active' : '' ?>" title="Security Audit">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'audit') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') !== false) ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-clipboard-check text-base <?= (isset($_GET['page']) && $_GET['page'] == 'audit') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') !== false) ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'audit') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') !== false) ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Audit</span>
                            <?php if ((isset($_GET['page']) && $_GET['page'] == 'audit') || (strpos($_SERVER['SCRIPT_NAME'], '/modules/audits/view.php') !== false)): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=findings" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'findings') ? 'active' : '' ?>" title="Findings">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'findings') ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-bug text-base <?= (isset($_GET['page']) && $_GET['page'] == 'findings') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'findings') ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Findings</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'findings'): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <a href="/?page=reports" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'active' : '' ?>" title="Reports">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-file-pdf text-base <?= (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Reports</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'reports'): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <?php endif; ?>

                        <?php if (hasRole('admin')): ?>
                        <a href="/?page=users" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'active' : '' ?>" title="Users">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'bg-gradient-to-br from-blue-600 to-blue-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-users text-base <?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'text-blue-400' : 'text-gray-300 group-hover:text-white' ?>">Users</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'users'): ?>
                            <div class="ml-auto w-1 h-5 bg-blue-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <?php endif; ?>

                        <?php if (hasAnyRole(['admin', 'auditor'])): ?>
                        <a href="/?page=ai" class="sidebar-link group flex items-center px-3 py-2.5 rounded-lg <?= (isset($_GET['page']) && $_GET['page'] == 'ai') ? 'active' : '' ?>" title="AI Assistant">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 <?= (isset($_GET['page']) && $_GET['page'] == 'ai') ? 'bg-gradient-to-br from-purple-600 to-purple-500' : 'group-hover:bg-white/10' ?> sidebar-transition">
                                <i class="fas fa-robot text-base <?= (isset($_GET['page']) && $_GET['page'] == 'ai') ? 'text-white' : 'text-gray-400 group-hover:text-white' ?>"></i>
                            </div>
                            <span class="ml-3 font-medium sidebar-text sidebar-logo-text sidebar-transition <?= (isset($_GET['page']) && $_GET['page'] == 'ai') ? 'text-purple-400' : 'text-gray-300 group-hover:text-white' ?>">AI Assistant</span>
                            <?php if (isset($_GET['page']) && $_GET['page'] == 'ai'): ?>
                            <div class="ml-auto w-1 h-5 bg-purple-400 rounded-full sidebar-text sidebar-transition"></div>
                            <?php endif; ?>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>

                <!-- Logout - Fixed at Bottom -->
                <div class="p-3 border-t border-white/10 flex-shrink-0" id="logout-container">
                    <a href="/modules/auth/logout.php" class="flex items-center justify-center text-red-400 hover:text-red-300 hover:bg-white/10 rounded-lg py-2.5 sidebar-transition" title="Logout">
                        <i class="fas fa-sign-out-alt w-5 text-center flex-shrink-0"></i> <span class="ml-3 logout-text font-medium sidebar-transition">Logout</span>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main id="mainContent" class="flex-1 ml-64 p-8 sidebar-transition bg-gray-100 min-h-screen relative z-20">
    <?php else: ?>
    <div>
    <?php endif; ?>

    <?php if ($flashError = getFlash('error')): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle mr-2"></i><?= e($flashError) ?>
    </div>
    <?php endif; ?>

    <?php if ($flashSuccess = getFlash('success')): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 shadow-sm" role="alert">
        <i class="fas fa-check-circle mr-2"></i><?= e($flashSuccess) ?>
    </div>
    <?php endif; ?>

    <?php if ($flashWarning = getFlash('warning')): ?>
    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg mb-4 shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i><?= e($flashWarning) ?>
    </div>
    <?php endif; ?>
