<?php
/**
 * Liste et gestion des revenus
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Mes Revenus';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

// Suppression d'un revenu
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM revenus WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    set_flash('success', 'Revenu supprimé avec succès.');
    header('Location: revenus.php');
    exit;
}

// Filtres
$periode = $_GET['periode'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$dateDebut = trim($_GET['date_debut'] ?? '');
$dateFin = trim($_GET['date_fin'] ?? '');

$query = "
    SELECT r.*, c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur 
    FROM revenus r 
    LEFT JOIN categories c ON r.categorie_id = c.id 
    WHERE r.user_id = :user_id
";
$params = [':user_id' => $userId];

// Filtre Période
if ($periode === 'today') {
    $query .= " AND r.date_revenu = CURDATE()";
} elseif ($periode === 'month') {
    $query .= " AND MONTH(r.date_revenu) = MONTH(CURDATE()) AND YEAR(r.date_revenu) = YEAR(CURDATE())";
} elseif ($periode === 'prev_month') {
    $query .= " AND r.date_revenu BETWEEN DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND LAST_DAY(CURDATE() - INTERVAL 1 MONTH)";
} elseif ($periode === 'year') {
    $query .= " AND YEAR(r.date_revenu) = YEAR(CURDATE())";
} elseif ($periode === 'custom' && !empty($dateDebut) && !empty($dateFin)) {
    $query .= " AND r.date_revenu BETWEEN :date_debut AND :date_fin";
    $params[':date_debut'] = $dateDebut;
    $params[':date_fin'] = $dateFin;
}

// Filtre Recherche
if (!empty($search)) {
    $query .= " AND (r.source LIKE :search OR r.description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$query .= " ORDER BY r.date_revenu DESC, r.id DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$incomes = $stmt->fetchAll();

// Calcul des statistiques
$totalIncomes = 0;
$countIncomes = count($incomes);
foreach ($incomes as $inc) {
    $totalIncomes += (float)$inc['montant'];
}
$avgIncome = $countIncomes > 0 ? ($totalIncomes / $countIncomes) : 0;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre & Actions -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Mouvements</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-arrow-up-circle-fill text-success me-2"></i>Mes Revenus</h3>
        <p class="text-muted mb-0">Suivez toutes vos rentrées d'argent, salaires et autres gains</p>
    </div>
    <a href="ajouter_revenu.php" class="btn btn-success shadow-sm">
        <i class="bi bi-plus-lg me-1"></i> Nouveau Revenu
    </a>
</div>

<!-- Résumé des Revenus -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-success text-white shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase opacity-75 fw-bold">Total Revenus (Filtre)</div>
                <div class="fs-3 fw-bold"><?= format_money($totalIncomes, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Nombre d'encaissements</div>
                <div class="fs-3 fw-bold text-dark"><?= $countIncomes ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Revenu moyen</div>
                <div class="fs-3 fw-bold text-muted"><?= format_money($avgIncome, $devise) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="revenus.php" method="GET" class="row g-2 align-items-end">
            <!-- Période -->
            <div class="col-sm-6 col-md-4">
                <label for="periode" class="form-label small fw-bold text-muted mb-1">Période</label>
                <select name="periode" id="periode" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                    <option value="all" <?= $periode === 'all' ? 'selected' : '' ?>>Tous les revenus</option>
                    <option value="today" <?= $periode === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
                    <option value="month" <?= $periode === 'month' ? 'selected' : '' ?>>Ce mois-ci</option>
                    <option value="prev_month" <?= $periode === 'prev_month' ? 'selected' : '' ?>>Le mois dernier</option>
                    <option value="year" <?= $periode === 'year' ? 'selected' : '' ?>>Cette année</option>
                    <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Période personnalisée</option>
                </select>
            </div>

            <!-- Recherche -->
            <div class="col-sm-6 col-md-4">
                <label for="search" class="form-label small fw-bold text-muted mb-1">Recherche (Source ou Note)</label>
                <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="Ex: Salaire, Client..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <!-- Boutons -->
            <div class="col-sm-12 col-md-4 d-flex gap-1">
                <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-filter me-1"></i>Filtrer</button>
                <a href="revenus.php" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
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

<!-- Tableau des Revenus -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Source</th>
                        <th>Catégorie</th>
                        <th>Notes</th>
                        <th class="text-end">Montant</th>
                        <th class="text-center" style="width: 110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($incomes)): ?>
                        <?php foreach ($incomes as $inc): ?>
                            <tr>
                                <td class="text-muted fw-medium small"><?= format_date_fr($inc['date_revenu']) ?></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($inc['source']) ?></td>
                                <td>
                                    <?php if (!empty($inc['cat_nom'])): ?>
                                        <span class="category-badge" style="background-color: <?= htmlspecialchars($inc['cat_couleur'] ?? '#2ec4b6') ?>22; color: <?= htmlspecialchars($inc['cat_couleur'] ?? '#2ec4b6') ?>;">
                                            <?= htmlspecialchars($inc['cat_icone'] ?? '💵') ?> <?= htmlspecialchars($inc['cat_nom']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary">Revenu général</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($inc['description'] ?? '-') ?></td>
                                <td class="text-end amount-income fs-6">+<?= format_money($inc['montant'], $devise) ?></td>
                                <td class="text-center">
                                    <a href="ajouter_revenu.php?id=<?= $inc['id'] ?>" class="btn btn-sm btn-light text-primary" title="Modifier">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="revenus.php?action=delete&id=<?= $inc['id'] ?>" class="btn btn-sm btn-light text-danger" title="Supprimer" onclick="return confirmDelete('Voulez-vous vraiment supprimer ce revenu de <?= htmlspecialchars($inc['source']) ?> ?');">
                                        <i class="bi bi-trash3"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                Aucun revenu trouvé. Cliquez sur <strong>+ Nouveau Revenu</strong> pour en ajouter un.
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
