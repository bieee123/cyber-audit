# Navigation System Documentation

## Overview
The application now uses a centralized routing system where all pages are loaded through `index.php` with a `page` query parameter.

## Routing Structure

### URL Format
```
/?page=<page_name>
```

### Available Pages
| Page | URL | Description | Access |
|------|-----|-------------|--------|
| Dashboard | `/?page=dashboard` | Main dashboard (default) | All users |
| Organizations | `/?page=organizations` | Organization management | Admin, Auditor |
| Assets | `/?page=assets` | Asset inventory | Admin, Auditor |
| Risk Assessment | `/?page=risk` | Risk dashboard | Admin, Auditor |
| Audit | `/?page=audit` | Security audit sessions | Admin, Auditor |
| Findings | `/?page=findings` | Audit findings | Admin, Auditor |
| Reports | `/?page=reports` | Report generation | Admin, Auditor |
| Users | `/?page=users` | User management | Admin only |

## File Structure

```
mini-project/
├── index.php              # Main router
├── pages/                 # Page wrappers
│   ├── dashboard.php      # Dashboard page (full content)
│   ├── organizations.php  # Wrapper for organizations module
│   ├── assets.php         # Wrapper for assets module
│   ├── risk.php           # Wrapper for risk module
│   ├── audit.php          # Wrapper for audit module
│   ├── findings.php       # Wrapper for findings module
│   ├── reports.php        # Wrapper for reports module
│   ├── users.php          # Wrapper for users module
│   └── 404.php            # 404 error page
└── modules/               # Actual module implementations
    ├── organizations/
    ├── assets/
    ├── risks/
    ├── audits/
    ├── findings/
    ├── reports/
    └── users/
```

## Security Features

### 1. Input Sanitization
```php
$page = preg_replace('/[^a-z0-9_]/i', '', $page);
```
Only alphanumeric characters and underscores are allowed.

### 2. Whitelist Validation
```php
$allowedPages = ['dashboard', 'organizations', 'assets', ...];
if (!in_array($page, $allowedPages)) {
    $page = '404';
}
```
Only predefined pages can be accessed.

### 3. Directory Traversal Prevention
```php
$realPath = realpath($pageFile);
$pagesDir = realpath(__DIR__ . '/pages');
if ($realPath === false || strpos($realPath, $pagesDir) !== 0) {
    $page = '404';
}
```
Ensures files are within the pages directory.

### 4. Role-Based Access
```php
if ($page === 'users' && !hasRole('admin')) {
    $page = '404';
}
```
Restricts access based on user roles.

## How It Works

### 1. Router (index.php)
- Receives all requests
- Extracts and sanitizes `page` parameter
- Validates against whitelist
- Checks role-based access
- Sets `$routerLoaded = true` flag
- Includes header
- Loads page content
- Includes footer

### 2. Page Wrappers (/pages/*.php)
- Simple wrapper files
- Include corresponding module from `/modules` folder
- Dashboard has full content inline

### 3. Modules (/modules/*/index.php)
- Check `$routerLoaded` flag
- If set: skip header/footer (already loaded by router)
- If not set: include header/footer (direct access)
- Allows modules to work both via router and directly

## Sidebar Navigation

All sidebar links use the new routing:
```html
<a href="/?page=dashboard">Dashboard</a>
<a href="/?page=organizations">Organizations</a>
<a href="/?page=assets">Assets</a>
...
```

Active state is determined by:
```php
<?= (isset($_GET['page']) && $_GET['page'] == 'dashboard') ? 'active' : '' ?>
```

## View Pages (Detail Views)

Individual item views (e.g., viewing a single organization) are accessed directly:
```
/modules/organizations/view.php?id=1
/modules/assets/view.php?id=1
```

These pages include their own header/footer and work independently.

## Benefits

1. **Single Layout**: Header and sidebar remain static, only content changes
2. **Clean URLs**: Consistent routing structure
3. **Security**: Multiple layers of validation
4. **Maintainability**: Centralized routing logic
5. **Flexibility**: Modules can work both via router and directly
6. **No Page Reload Issues**: Smooth navigation between pages

## Testing

To test the navigation:
1. Login to the application
2. Click each sidebar menu item
3. Verify each page loads correctly
4. Verify active state highlights correctly
5. Verify back buttons work
6. Try invalid URL: `/?page=invalid` (should show 404)
7. Try unauthorized access: non-admin accessing `/?page=users` (should show 404)

## Troubleshooting

### Page shows "This page isn't working"
- Check if page file exists in `/pages` folder
- Check if module file exists in `/modules` folder
- Check PHP error logs

### Sidebar not highlighting active page
- Check `$_GET['page']` value matches page name
- Verify active state logic in header.php

### Header/footer appearing twice
- Check if `$routerLoaded` is set before including module
- Verify module has conditional header/footer includes

### 404 for valid page
- Check page name in whitelist
- Check file permissions
- Check for typos in page file name
