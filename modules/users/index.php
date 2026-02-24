<?php
/**
 * User Management - Module 1: User & Role Management
 * Admin only: View, create, edit, delete users
 * 
 * NOTE: POST handling is done in pages/users.php wrapper
 * This file only handles GET requests (display)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireRole('admin');

// ============================================
// HANDLE GET REQUESTS (Display View)
// ============================================
$showSidebar = true;
$pageTitle = 'User Management';
$action = get('action');
$id = get('id');

// Get user for editing
$editUser = null;
if ($action === 'edit' && $id) {
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $editUser = $stmt->fetch();
        
        if (!$editUser) {
            setFlash('error', 'User not found.');
            header('Location: /?page=users');
            exit;
        }
    } catch (PDOException $e) {
        setFlash('error', 'User not found.');
        header('Location: /?page=users');
        exit;
    }
}

// Get all users
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM users ORDER BY created_at DESC');
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

// Include header (router will skip this if $routerLoaded is set)
if (!isset($routerLoaded)) {
    include __DIR__ . '/../../includes/header.php';
}
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-users mr-3"></i>User Management
        </h1>
        <?php if ($action !== 'create' && $action !== 'edit'): ?>
        <a href="/?page=users&action=create" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-plus mr-2"></i>Add User
        </a>
        <?php endif; ?>
    </div>

    <?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- User Form -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4"><?= $action === 'create' ? 'Create New User' : 'Edit User' ?></h2>

        <form method="POST" action="/?page=users">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
            <?php if ($action === 'edit' && $id): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Username *</label>
                    <input type="text" name="username" value="<?= e($editUser['username'] ?? post('username') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Email *</label>
                    <input type="email" name="email" value="<?= e($editUser['email'] ?? post('email') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Full Name *</label>
                    <input type="text" name="full_name" value="<?= e($editUser['full_name'] ?? post('full_name') ?? '') ?>"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">Role *</label>
                    <select name="role" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" required>
                        <option value="admin" <?= (post('role') ?? $editUser['role']) === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="auditor" <?= (post('role') ?? $editUser['role']) === 'auditor' ? 'selected' : '' ?>>Auditor</option>
                        <option value="auditee" <?= (post('role') ?? $editUser['role']) === 'auditee' ? 'selected' : '' ?>>Auditee</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">
                        Password <?= $action === 'edit' ? '(leave blank to keep current)' : '*' ?>
                    </label>
                    <input type="password" name="password"
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                           <?= $action === 'create' ? 'required' : '' ?>>
                </div>

                <div class="flex items-center">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1"
                               <?= (post('is_active') ?? $editUser['is_active'] ?? 1) ? 'checked' : '' ?>
                               class="mr-2">
                        <span class="text-gray-700">Active User</span>
                    </label>
                </div>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>Save
                </button>
                <a href="/?page=users" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
    
    <?php else: ?>
    <!-- Users Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Login</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($users as $user): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900"><?= e($user['full_name']) ?></div>
                        <div class="text-sm text-gray-500">@<?= e($user['username']) ?></div>
                    </td>
                    <td class="px-6 py-4 text-gray-500"><?= e($user['email']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                            <?= $user['role'] === 'admin' ? 'bg-purple-100 text-purple-800' :
                               ($user['role'] === 'auditor' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') ?>">
                            <?= e(ucfirst($user['role'])) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <?php if ($user['is_active']): ?>
                        <span class="text-green-600"><i class="fas fa-check-circle"></i> Active</span>
                        <?php else: ?>
                        <span class="text-red-600"><i class="fas fa-times-circle"></i> Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-gray-500">
                        <?= $user['last_login'] ? formatDate($user['last_login'], 'M d, Y H:i') : 'Never' ?>
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <a href="/?page=users&action=edit&id=<?= $user['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <?php if ($user['id'] != getCurrentUserId()): ?>
                        <form method="POST" action="/?page=users" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($users)): ?>
        <div class="text-center py-12 text-gray-500">
            <i class="fas fa-users text-6xl mb-4 text-gray-300"></i>
            <p>No users found. Create your first user to get started.</p>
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
