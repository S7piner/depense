<?php
/**
 * Historique global des transactions et export CSV
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

$typeFilter = $_GET['type'] ?? 'all'; // all, depense, revenu
$periode = $_GET['periode'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$dateDebut = trim($_GET['date_debut'] ?? '');
$dateFin = trim($_GET['date_fin'] ?? '');
$isExport = isset($_GET['export']) && $_GET['export'] === 'csv';

// Construction des requêtes UNION
$depenseQuery = "
    SELECT 'depense' as type_trans, d.id, d.montant, d.description, d.date_depense as date_trans, d.moyen_paiement, 
           c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur, d.created_at
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = ?
";
$depParams = [$userId];

$revenuQuery = "
    SELECT 'revenu' as type_trans, r.id, r.montant, r.source as description, r.date_revenu as date_trans, 'Revenu' as moyen_paiement, 
           c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur, r.created_at
    FROM revenus r 
    LEFT JOIN categories c ON r.categorie_id = c.id 
    WHERE r.user_id = ?
";
$revParams = [$userId];

// Filtres de date
if ($periode === 'today') {
    $depenseQuery .= " AND d.date_depense = CURDATE()";
    $revenuQuery .= " AND r.date_revenu = CURDATE()";
} elseif ($periode === 'week') {
    $depenseQuery .= " AND d.date_depense BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)";
    $revenuQuery .= " AND r.date_revenu BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)";
} elseif ($periode === 'month') {
    $depenseQuery .= " AND MONTH(d.date_depense) = MONTH(CURDATE()) AND YEAR(d.date_depense) = YEAR(CURDATE())";
    $revenuQuery .= " AND MONTH(r.date_revenu) = MONTH(CURDATE()) AND YEAR(r.date_revenu) = YEAR(CURDATE())";
} elseif ($periode === 'custom' && !empty($dateDebut) && !empty($dateFin)) {
    $depenseQuery .= " AND d.date_depense BETWEEN ? AND ?";
    $revenuQuery .= " AND r.date_revenu BETWEEN ? AND ?";
    $depParams[] = $dateDebut;
    $depParams[] = $dateFin;
    $revParams[] = $dateDebut;
    $revParams[] = $dateFin;
}

// Filtre recherche texte
if (!empty($search)) {
    $depenseQuery .= " AND d.description LIKE ?";
    $revenuQuery .= " AND (r.source LIKE ? OR r.description LIKE ?)";
    $depParams[] = '%' . $search . '%';
    $revParams[] = '%' . $search . '%';
    $revParams[] = '%' . $search . '%';
}

if ($typeFilter === 'depense') {
    $finalQuery = $depenseQuery . " ORDER BY date_trans DESC, created_at DESC";
    $finalParams = $depParams;
} elseif ($typeFilter === 'revenu') {
    $finalQuery = $revenuQuery . " ORDER BY date_trans DESC, created_at DESC";
    $finalParams = $revParams;
} else {
    $finalQuery = "({$depenseQuery}) UNION ALL ({$revenuQuery}) ORDER BY date_trans DESC, created_at DESC";
    $finalParams = array_merge($depParams, $revParams);
}

$stmt = $db->prepare($finalQuery);
$stmt->execute($finalParams);
$transactions = $stmt->fetchAll();

// Export CSV si demandé
if ($isExport) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=historique_transactions_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    // BOM UTF-8 pour Excel
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    fputcsv($output, ['Date', 'Type', 'Catégorie', 'Description', 'Moyen de paiement', 'Montant (' . $devise . ')'], ';');

    foreach ($transactions as $t) {
        $signe = $t['type_trans'] === 'depense' ? '-' : '+';
        fputcsv($output, [
            $t['date_trans'],
            ucfirst($t['type_trans']),
            $t['cat_nom'] ?? ($t['type_trans'] === 'depense' ? 'Autre' : 'Revenu'),
            $t['description'],
            $t['moyen_paiement'],
            $signe . $t['montant']
        ], ';');
    }
    fclose($output);
    exit;
}

// Calcul des statistiques de la vue filtrée
$totalRevFiltre = 0;
$totalDepFiltre = 0;
foreach ($transactions as $t) {
    if ($t['type_trans'] === 'depense') {
        $totalDepFiltre += (float)$t['montant'];
    } else {
        $totalRevFiltre += (float)$t['montant'];
    }
}
$soldeFiltre = $totalRevFiltre - $totalDepFiltre;

$pageTitle = 'Historique des transactions';
require_once __DIR__ . '/includes/header.php';
?>

<!-- En-tête & Bouton Export -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Mouvements</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-clock-history text-secondary me-2"></i>Historique Global</h3>
        <p class="text-muted mb-0">Consultez l'ensemble de vos mouvements d'argent et exportez vos données</p>
    </div>
    <div>
        <?php
        $exportParams = $_GET;
        $exportParams['export'] = 'csv';
        $exportUrl = 'historique.php?' . http_build_query($exportParams);
        ?>
        <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-success shadow-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Exporter en CSV / Excel
        </a>
    </div>
</div>

<!-- Synthèse de la période filtrée -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-success-subtle text-success shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase fw-bold">Revenus de la sélection</div>
                <div class="fs-4 fw-bold">+<?= format_money($totalRevFiltre, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-danger-subtle text-danger shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase fw-bold">Dépenses de la sélection</div>
                <div class="fs-4 fw-bold">-<?= format_money($totalDepFiltre, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 <?= $soldeFiltre >= 0 ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger' ?> shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase fw-bold">Bilan Net (Revenus - Dépenses)</div>
                <div class="fs-4 fw-bold"><?= ($soldeFiltre >= 0 ? '+' : '') . format_money($soldeFiltre, $devise) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="historique.php" method="GET" class="row g-2 align-items-end">
            <!-- Type de transaction -->
            <div class="col-sm-6 col-md-3">
                <label for="type" class="form-label small fw-bold text-muted mb-1">Type de flux</label>
                <select name="type" id="type" class="form-select form-select-sm">
                    <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Tout (Revenus & Dépenses)</option>
                    <option value="depense" <?= $typeFilter === 'depense' ? 'selected' : '' ?>>Dépenses uniquement</option>
                    <option value="revenu" <?= $typeFilter === 'revenu' ? 'selected' : '' ?>>Revenus uniquement</option>
                </select>
            </div>

            <!-- Période -->
            <div class="col-sm-6 col-md-3">
                <label for="periode" class="form-label small fw-bold text-muted mb-1">Période</label>
                <select name="periode" id="periode" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                    <option value="all" <?= $periode === 'all' ? 'selected' : '' ?>>Toutes les dates</option>
                    <option value="today" <?= $periode === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
                    <option value="week" <?= $periode === 'week' ? 'selected' : '' ?>>Cette semaine</option>
                    <option value="month" <?= $periode === 'month' ? 'selected' : '' ?>>Ce mois-ci</option>
                    <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Période personnalisée</option>
                </select>
            </div>

            <!-- Recherche -->
            <div class="col-sm-6 col-md-4">
                <label for="search" class="form-label small fw-bold text-muted mb-1">Recherche</label>
                <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="Mot-clé dans la description..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <!-- Boutons -->
            <div class="col-sm-6 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-filter me-1"></i>Filtrer</button>
                <a href="historique.php" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>

            <!-- Dates personnalisées -->
            <div class="col-12 <?= $periode === 'custom' ? '' : 'd-none' ?>" id="customDatesDiv">
                <div class="row g-2 mt-1 pt-2 border-top">
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Du</label>
                        <input type="date" name="date_debut" class="form-control form-control-sm" value="<?= htmlspecialchars($dateDebut) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Au</label>
                        <input type="date" name="date_fin" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFin) ?>">
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tableau des Transactions -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Catégorie</th>
                        <th>Description</th>
                        <th>Moyen</th>
                        <th class="text-end">Montant</th>
                        <th class="text-center" style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($transactions)): ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="text-muted fw-medium small"><?= format_date_fr($t['date_trans']) ?></td>
                                <td>
                                    <?php if ($t['type_trans'] === 'depense'): ?>
                                        <span class="badge bg-danger-subtle text-danger"><i class="bi bi-arrow-down-left me-1"></i>Dépense</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success"><i class="bi bi-arrow-up-right me-1"></i>Revenu</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="category-badge" style="background-color: <?= htmlspecialchars($t['cat_couleur'] ?? '#6c757d') ?>22; color: <?= htmlspecialchars($t['cat_couleur'] ?? '#6c757d') ?>;">
                                        <?= htmlspecialchars($t['cat_icone'] ?? '🏷️') ?> <?= htmlspecialchars($t['cat_nom'] ?? ($t['type_trans'] === 'depense' ? 'Autre' : 'Revenu')) ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($t['description']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($t['moyen_paiement']) ?></td>
                                <td class="text-end <?= $t['type_trans'] === 'depense' ? 'amount-expense' : 'amount-income' ?> fs-6">
                                    <?= $t['type_trans'] === 'depense' ? '-' : '+' ?><?= format_money($t['montant'], $devise) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($t['type_trans'] === 'depense'): ?>
                                        <a href="ajouter_depense.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-light text-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <a href="depenses.php?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-light text-danger" title="Supprimer" onclick="return confirmDelete();"><i class="bi bi-trash3"></i></a>
                                    <?php else: ?>
                                        <a href="ajouter_revenu.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-light text-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                        <a href="revenus.php?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-light text-danger" title="Supprimer" onclick="return confirmDelete();"><i class="bi bi-trash3"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                Aucune transaction trouvée pour cette sélection.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCustomDates(val) {
    const div = document.getElementById('customDatesDiv');
    if (val === 'custom') {
        div.classList.remove('d-none');
    } else {
        div.classList.add('d-none');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
