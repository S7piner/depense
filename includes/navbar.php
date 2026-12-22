<?php
/**
 * Topbar — salutation, thème, alertes, dépense rapide, profil
 * ($summary et $dangerAlerts sont calculés dans header.php)
 */
$joursFr = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$moisFr = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$dateLongue = $joursFr[(int)date('w')] . ' ' . date('j') . ' ' . $moisFr[(int)date('n')] . ' ' . date('Y');
$heure = (int)date('G');
$salut = $heure < 18 ? 'Bonjour' : 'Bonsoir';
$isAdminUser = ($currentUser['role'] ?? 'user') === 'admin';
?>
<header class="app-navbar" id="appNavbar">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Ouvrir le menu" aria-controls="appSidebar">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-greeting">
            <div class="hello"><?= $salut ?>, <?= htmlspecialchars($currentUser['prenom'] ?? 'Utilisateur') ?></div>
            <div class="date"><?= $dateLongue ?></div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" class="icon-btn" onclick="toggleDarkMode()" title="Changer de thème" aria-label="Changer de thème">
            <i class="bi bi-moon-stars dark-mode-icon"></i>
        </button>

        <a href="budgets.php" class="icon-btn" title="Alertes budgets" aria-label="Alertes budgets">
            <i class="bi bi-bell"></i>
            <?php if (!empty($dangerAlerts)): ?><span class="badge-dot"></span><?php endif; ?>
        </a>

        <button type="button" class="btn-quick-expense d-none d-sm-inline-flex" data-bs-toggle="modal" data-bs-target="#quickExpenseModal">
            <i class="bi bi-lightning-charge-fill"></i>
            <span>Dépense rapide</span>
            <kbd class="d-none d-xl-inline">D</kbd>
        </button>

        <div class="dropdown">
            <button class="avatar-btn ms-1" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte">
                <span class="avatar"><?= htmlspecialchars(user_initials($currentUser)) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end mt-2">
                <li class="px-2 pt-1 pb-2 mb-1 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <strong class="small"><?= htmlspecialchars(trim(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? ''))) ?></strong>
                        <?php if ($isAdminUser): ?><span class="badge bg-danger-subtle text-danger">Admin</span><?php endif; ?>
                    </div>
                    <small class="text-muted"><?= htmlspecialchars($currentUser['email'] ?? '') ?></small>
                </li>
                <?php if ($isAdminUser): ?>
                    <li><a class="dropdown-item" href="admin/index.php"><i class="bi bi-shield-lock me-2"></i>Administration</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                <li><a class="dropdown-item" href="objectifs.php"><i class="bi bi-piggy-bank me-2"></i>Objectifs d'épargne</a></li>
                <li><a class="dropdown-item" href="budgets.php"><i class="bi bi-bullseye me-2"></i>Mes budgets</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
            </ul>
        </div>
    </div>
</header>
