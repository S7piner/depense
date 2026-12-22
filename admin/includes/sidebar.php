<?php
/**
 * Sidebar Admin
 */
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$adminLink = function (string $href, string $icon, string $label) use ($currentPage) {
    $active = $currentPage === $href ? ' active' : '';
    echo '<a href="' . $href . '" class="sidebar-link' . $active . '"' . ($active ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . $icon . '"></i><span>' . $label . '</span></a>';
};
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigation administration">
    <a href="index.php" class="sidebar-brand">
        <span class="brand-mark is-admin"><i class="bi bi-shield-lock"></i></span>
        <span class="brand-name">Mon<em>Budget</em></span>
    </a>

    <div class="sidebar-balance">
        <div class="label">Espace</div>
        <div class="value" style="font-size:1.15rem">Administration</div>
        <div class="meta">Supervision de la plateforme</div>
    </div>

    <nav class="sidebar-menu">
        <div class="nav-section-title">Supervision</div>
        <?php $adminLink('index.php', 'bi-speedometer2', 'Vue d\'ensemble'); ?>
        <?php $adminLink('utilisateurs.php', 'bi-people', 'Utilisateurs'); ?>
        <?php $adminLink('categories.php', 'bi-tags', 'Catégories globales'); ?>

        <div class="nav-section-title">Raccourcis</div>
        <a href="../dashboard.php" class="sidebar-link"><i class="bi bi-arrow-left"></i><span>Espace utilisateur</span></a>
        <a href="../profil.php" class="sidebar-link"><i class="bi bi-person"></i><span>Mon profil</span></a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="avatar" style="background:#E8735A;color:#fff"><?= htmlspecialchars(user_initials($currentUser)) ?></span>
            <div class="who">
                <strong><?= htmlspecialchars(trim(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? ''))) ?></strong>
                <small>Administrateur</small>
            </div>
            <a href="../logout.php" class="logout" title="Déconnexion" aria-label="Déconnexion"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</aside>
