<?php
/**
 * Topbar Admin
 */
?>
<header class="app-navbar" id="appNavbar">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Ouvrir le menu" aria-controls="appSidebar">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-greeting">
            <div class="hello"><span class="badge bg-danger-subtle text-danger me-2">Admin</span>Supervision MonBudget</div>
            <div class="date">Gestion des comptes et des catégories</div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" class="icon-btn" onclick="toggleDarkMode()" title="Changer de thème" aria-label="Changer de thème">
            <i class="bi bi-moon-stars dark-mode-icon"></i>
        </button>
        <a href="../dashboard.php" class="btn btn-light btn-sm d-none d-sm-inline-flex align-items-center">
            <i class="bi bi-arrow-left me-1"></i>Espace utilisateur
        </a>
        <div class="dropdown">
            <button class="avatar-btn ms-1" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte">
                <span class="avatar" style="background:#E8735A;color:#fff"><?= htmlspecialchars(user_initials($currentUser)) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end mt-2">
                <li class="px-2 pt-1 pb-2 mb-1 border-bottom">
                    <strong class="small d-block"><?= htmlspecialchars(trim(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? ''))) ?></strong>
                    <small class="text-muted"><?= htmlspecialchars($currentUser['email'] ?? '') ?></small>
                </li>
                <li><a class="dropdown-item" href="../dashboard.php"><i class="bi bi-grid-1x2 me-2"></i>Mon tableau de bord</a></li>
                <li><a class="dropdown-item" href="../profil.php"><i class="bi bi-gear me-2"></i>Paramètres</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
            </ul>
        </div>
    </div>
</header>
