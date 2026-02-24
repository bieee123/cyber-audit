<?php
/**
 * Audit Page - Wrapper
 * Handles both audit list and audit view
 */

$view = get('view');
$id = get('id');

if ($view) {
    // Show audit view
    include __DIR__ . '/../modules/audits/view.php';
} else {
    // Show audit list
    include __DIR__ . '/../modules/audits/index.php';
}
