<?php
/**
 * Tableau de Bord Administrateur - Statistiques Globales Plateforme
 */
require_once __DIR__ . '/includes/header.php';

$db = getPDO();

// 1. Statistiques Globales Utilisateurs
$totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$adminUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

// 2. Volume Financier Total sur la Plateforme
$totalDepensesPlatform = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM depenses")->fetchColumn();
$totalRevenusPlatform = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM revenus")->fetchColumn();
$nbDepensesPlatform = (int)$db->query("SELECT COUNT(*) FROM depenses")->fetchColumn();
$nbRevenusPlatform = (int)$db->query("SELECT COUNT(*) FROM revenus")->fetchColumn();
$volumeTotal = $totalDepensesPlatform + $totalRevenusPlatform;

// 3. Derniers Utilisateurs Inscrits
$stmtRecentUsers = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM depenses WHERE user_id = u.id) as nb_dep,
           (SELECT COUNT(*) FROM revenus WHERE user_id = u.id) as nb_rev
    FROM users u 
    ORDER BY u.created_at DESC 
    LIMIT 6
");
$recentUsers = $stmtRecentUsers->fetchAll();

// 4. Dernières Activités Globales
$stmtGlobalRecent = $db->query("
    (SELECT 'depense' as type_item, d.id, d.montant, d.description, d.date_depense as date_trans, u.prenom, u.nom, u.email, c.nom as cat_nom, c.icone as cat_icone
     FROM depenses d
     JOIN users u ON d.user_id = u.id
     LEFT JOIN categories c ON d.categorie_id = c.id)
    UNION ALL
    (SELECT 'revenu' as type_item, r.id, r.montant, r.source as description, r.date_revenu as date_trans, u.prenom, u.nom, u.email, c.nom as cat_nom, c.icone as cat_icone
     FROM revenus r
     JOIN users u ON r.user_id = u.id
     LEFT JOIN categories c ON r.categorie_id = c.id)
    ORDER BY date_trans DESC, id DESC
    LIMIT 6
");
$globalActivities = $stmtGlobalRecent->fetchAll();
?>

<!-- Titre -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Administration</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-speedometer2 text-danger me-2"></i>Supervision Globale de la Plateforme</h3>
        <p class="text-muted mb-0">Statistiques en temps réel de tous les utilisateurs et flux financiers</p>
    </div>
    <div class="d-flex gap-2">
        <a href="utilisateurs.php" class="btn btn-danger shadow-sm fw-bold">
            <i class="bi bi-people-fill me-1"></i> Gérer les Utilisateurs
        </a>
        <a href="categories.php" class="btn btn-outline-secondary shadow-sm">
            <i class="bi bi-tags-fill me-1"></i> Catégories Globales
        </a>
    </div>
</div>

<!-- KPIs Plateforme -->
<div class="row g-3 mb-4">
    <!-- Utilisateurs Inscrits -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-solde shadow-sm">
            <i class="bi bi-people-fill stat-icon"></i>
            <div class="stat-label">Utilisateurs Inscrits</div>
            <div class="stat-value"><?= $totalUsers ?></div>
            <div class="stat-sub"><?= $activeUsers ?> actif(s) • <?= $adminUsers ?> admin(s)</div>
        </div>
    </div>

    <!-- Volume Total Géré -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-revenus shadow-sm">
            <i class="bi bi-currency-exchange stat-icon"></i>
            <div class="stat-label">Flux Financiers Totaux</div>
            <div class="stat-value"><?= format_money($volumeTotal, 'F') ?></div>
            <div class="stat-sub">Revenus + Dépenses cumulés</div>
        </div>
    </div>

    <!-- Total Dépenses Utilisateurs -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-depenses shadow-sm">
            <i class="bi bi-cart-check stat-icon"></i>
            <div class="stat-label">Total Dépensé</div>
            <div class="stat-value"><?= format_money($totalDepensesPlatform, 'F') ?></div>
            <div class="stat-sub"><?= $nbDepensesPlatform ?> opération(s)</div>
        </div>
    </div>

    <!-- Total Revenus Déclarés -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-epargne shadow-sm">
            <i class="bi bi-cash-stack stat-icon"></i>
            <div class="stat-label">Total Revenus Déclarés</div>
            <div class="stat-value"><?= format_money($totalRevenusPlatform, 'F') ?></div>
            <div class="stat-sub"><?= $nbRevenusPlatform ?> encaissement(s)</div>
        </div>
    </div>
</div>

<!-- Tableaux Récapitulatifs -->
<div class="row g-4 mb-4">
    <!-- Derniers Utilisateurs -->
    <div class="col-lg-6">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-plus-fill text-primary me-2"></i>Derniers Comptes Inscrits</h6>
                <a href="utilisateurs.php" class="btn btn-sm btn-outline-primary">Voir tous</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $u): ?>
                                <tr>
                                    <td class="fw-bold text-dark">
                                        <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-primary-subtle text-primary' ?>">
                                            <?= ucfirst($u['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= (int)$u['is_active'] === 1 ? 'bg-success' : 'bg-danger' ?>">
                                            <?= (int)$u['is_active'] === 1 ? 'Actif' : 'Bloqué' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Dernières Transactions Globales -->
    <div class="col-lg-6">
        <div class="card h-100 shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-activity text-danger me-2"></i>Flux Financiers Récents (Global)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Type & Catégorie</th>
                                <th>Description</th>
                                <th class="text-end">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($globalActivities as $act): ?>
                                <tr>
                                    <td class="fw-medium small"><?= htmlspecialchars($act['prenom']) ?></td>
                                    <td>
                                        <span class="badge <?= $act['type_item'] === 'depense' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                            <?= htmlspecialchars(($act['cat_icone'] ?? '🏷️') . ' ' . ($act['cat_nom'] ?? $act['type_item'])) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($act['description']) ?></td>
                                    <td class="text-end fw-bold <?= $act['type_item'] === 'depense' ? 'text-danger' : 'text-success' ?>">
                                        <?= $act['type_item'] === 'depense' ? '-' : '+' ?><?= format_money($act['montant'], 'F') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
