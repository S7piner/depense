<?php
/**
 * Sidebar — le « portefeuille » : marque, solde, navigation, utilisateur
 */
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$isAdminUser = isset($currentUser) && ($currentUser['role'] ?? 'user') === 'admin';

$navLink = function (string $href, string $icon, string $label, array $pages = []) use ($currentPage) {
    $pages = $pages ?: [$href];
    $active = in_array($currentPage, $pages, true) ? ' active' : '';
    $aria = $active ? ' aria-current="page"' : '';
    echo '<a href="' . $href . '" class="sidebar-link' . $active . '"' . $aria . '>'
        . '<i class="bi ' . $icon . '"></i><span>' . $label . '</span></a>';
};
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigation principale">
    <a href="dashboard.php" class="sidebar-brand">
        <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
        <span class="brand-name">Mon<em>Budget</em></span>
    </a>

    <?php if (!empty($summary)): ?>
    <div class="sidebar-balance">
        <div class="label">Solde disponible</div>
        <div class="value <?= $summary['solde_disponible'] < 0 ? 'is-negative' : '' ?>">
            <?= format_money($summary['solde_disponible'], $summary['devise']) ?>
        </div>
        <div class="meta">
            <?php if ((float)$summary['solde_month'] == 0): ?>
                Aucun mouvement ce mois
            <?php elseif ($summary['solde_month'] > 0): ?>
                <i class="bi bi-arrow-up-right"></i> +<?= format_money($summary['solde_month'], $summary['devise']) ?> ce mois
            <?php else: ?>
                <i class="bi bi-arrow-down-right"></i> <?= format_money($summary['solde_month'], $summary['devise']) ?> ce mois
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <nav class="sidebar-menu">
        <?php $navLink('dashboard.php', 'bi-grid-1x2', 'Tableau de bord'); ?>

        <div class="nav-section-title">Mouvements</div>
        <?php $navLink('depenses.php', 'bi-arrow-down-left', 'Dépenses', ['depenses.php', 'ajouter_depense.php']); ?>
        <?php $navLink('revenus.php', 'bi-arrow-up-right', 'Revenus', ['revenus.php', 'ajouter_revenu.php']); ?>
        <?php $navLink('historique.php', 'bi-journal-text', 'Historique'); ?>
        <?php $navLink('recurrentes.php', 'bi-arrow-repeat', 'Récurrentes'); ?>

        <div class="nav-section-title">Planifier</div>
        <?php $navLink('budgets.php', 'bi-bullseye', 'Budgets & alertes'); ?>
        <?php $navLink('objectifs.php', 'bi-piggy-bank', 'Objectifs d\'épargne'); ?>
        <?php $navLink('rapports.php', 'bi-bar-chart-line', 'Rapports'); ?>
        <?php $navLink('categories.php', 'bi-tags', 'Catégories'); ?>

        <div class="nav-section-title">Compte</div>
        <?php $navLink('profil.php', 'bi-person', 'Mon profil'); ?>
        <?php if ($isAdminUser): ?>
            <a href="admin/index.php" class="sidebar-link is-danger"><i class="bi bi-shield-lock"></i><span>Administration</span></a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="avatar"><?= htmlspecialchars(user_initials($currentUser)) ?></span>
            <div class="who">
                <strong><?= htmlspecialchars(trim(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? ''))) ?></strong>
                <small><?= $isAdminUser ? 'Administrateur' : 'Compte personnel' ?></small>
            </div>
            <a href="logout.php" class="logout" title="Déconnexion" aria-label="Déconnexion"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</aside>
