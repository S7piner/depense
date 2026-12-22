<?php
/**
 * Header Admin
 */
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}
require_once __DIR__ . '/../../includes/auth.php';
$currentUser = require_admin();

$pageTitle = $pageTitle ?? 'Administration';
$assetBase = '../';

if (!function_exists('user_initials')) {
    function user_initials(?array $u): string {
        $i = mb_strtoupper(mb_substr(trim($u['prenom'] ?? ''), 0, 1) . mb_substr(trim($u['nom'] ?? ''), 0, 1));
        return $i !== '' ? $i : 'AD';
    }
}

require __DIR__ . '/../../includes/head.php';
?>
<body class="app-body is-admin">
<div class="app-wrapper">
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="app-main">
        <?php require_once __DIR__ . '/navbar.php'; ?>
        <main class="page-content">
            <?php render_flash(); ?>
