<?php
/**
 * Header HTML commun (espace utilisateur)
 */
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}
require_once __DIR__ . '/auth.php';

$currentUser = current_user();
$pageTitle = $pageTitle ?? 'Gestionnaire Personnel de Dépenses';
$assetBase = '';

if (!function_exists('user_initials')) {
    function user_initials(?array $u): string {
        $p = trim($u['prenom'] ?? '');
        $n = trim($u['nom'] ?? '');
        $i = mb_strtoupper(mb_substr($p, 0, 1) . mb_substr($n, 0, 1));
        return $i !== '' ? $i : 'MB';
    }
}

// Données partagées par la sidebar et la topbar
$summary = $currentUser ? get_user_financial_summary($currentUser['id']) : null;
$budgetAlerts = $currentUser ? get_user_budget_alerts($currentUser['id']) : [];
$dangerAlerts = array_filter($budgetAlerts, fn($a) => $a['status'] === 'danger' || $a['status'] === 'warning');

require __DIR__ . '/head.php';
?>
<body class="app-body">
<?php if (is_logged_in()): ?>
<div class="app-wrapper">
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="app-main">
        <?php require_once __DIR__ . '/navbar.php'; ?>
        <main class="page-content">
            <?php render_flash(); ?>
<?php endif; ?>
