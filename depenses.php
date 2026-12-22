<?php
/**
 * Liste et gestion des dépenses avec filtres avancés
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Mes Dépenses';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

// Suppression d'une dépense
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM depenses WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    set_flash('success', 'Dépense supprimée avec succès.');
    header('Location: depenses.php');
    exit;
}

// Filtres
$periode = $_GET['periode'] ?? 'all';
$catFilter = !empty($_GET['categorie_id']) ? (int)$_GET['categorie_id'] : 0;
$moyenFilter = trim($_GET['moyen_paiement'] ?? '');
$search = trim($_GET['search'] ?? '');
$dateDebut = trim($_GET['date_debut'] ?? '');
$dateFin = trim($_GET['date_fin'] ?? '');

$query = "
    SELECT d.*, c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur 
    FROM depenses d 
    LEFT JOIN categories c ON d.categorie_id = c.id 
    WHERE d.user_id = :user_id
";
$params = [':user_id' => $userId];

// Filtre Période
if ($periode === 'today') {
    $query .= " AND d.date_depense = CURDATE()";
} elseif ($periode === 'week') {
    $query .= " AND d.date_depense BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)";
} elseif ($periode === 'month') {
    $query .= " AND MONTH(d.date_depense) = MONTH(CURDATE()) AND YEAR(d.date_depense) = YEAR(CURDATE())";
} elseif ($periode === 'prev_month') {
    $query .= " AND d.date_depense BETWEEN DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND LAST_DAY(CURDATE() - INTERVAL 1 MONTH)";
} elseif ($periode === 'custom' && !empty($dateDebut) && !empty($dateFin)) {
    $query .= " AND d.date_depense BETWEEN :date_debut AND :date_fin";
    $params[':date_debut'] = $dateDebut;
    $params[':date_fin'] = $dateFin;
}

// Filtre Catégorie
if ($catFilter > 0) {
    $query .= " AND d.categorie_id = :categorie_id";
    $params[':categorie_id'] = $catFilter;
}

// Filtre Moyen de paiement
if (!empty($moyenFilter)) {
    $query .= " AND d.moyen_paiement = :moyen_paiement";
    $params[':moyen_paiement'] = $moyenFilter;
}

// Filtre Recherche
if (!empty($search)) {
    $query .= " AND d.description LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

$query .= " ORDER BY d.date_depense DESC, d.id DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Calcul des statistiques de la sélection
$totalFiltered = 0;
$countFiltered = count($expenses);
foreach ($expenses as $e) {
    $totalFiltered += (float)$e['montant'];
}
$avgFiltered = $countFiltered > 0 ? ($totalFiltered / $countFiltered) : 0;

$categories = get_categories($userId, 'depense');

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre & Boutons d'action -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Mouvements</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-arrow-down-circle-fill text-danger me-2"></i>Mes Dépenses</h3>
        <p class="text-muted mb-0">Consultez, filtrez et gérez toutes vos dépenses enregistrées</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-warning fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#quickExpenseModal">
            <i class="bi bi-lightning-charge-fill me-1"></i> Dépense Rapide
        </button>
        <a href="ajouter_depense.php" class="btn btn-danger shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Nouvelle Dépense
        </a>
    </div>
</div>

<!-- Résumé des dépenses filtrées -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 bg-danger text-white shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase opacity-75 fw-bold">Total Dépensé (Filtre)</div>
                <div class="fs-3 fw-bold"><?= format_money($totalFiltered, $devise) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Nombre d'opérations</div>
                <div class="fs-3 fw-bold text-dark"><?= $countFiltered ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 bg-light shadow-sm">
            <div class="card-body py-3">
                <div class="small text-uppercase text-muted fw-bold">Dépense moyenne</div>
                <div class="fs-3 fw-bold text-muted"><?= format_money($avgFiltered, $devise) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Formulaire de Filtres -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="depenses.php" method="GET" class="row g-2 align-items-end">
            <!-- Période -->
            <div class="col-sm-6 col-md-3">
                <label for="periode" class="form-label small fw-bold text-muted mb-1">Période</label>
                <select name="periode" id="periode" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                    <option value="all" <?= $periode === 'all' ? 'selected' : '' ?>>Toutes les dates</option>
                    <option value="today" <?= $periode === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
                    <option value="week" <?= $periode === 'week' ? 'selected' : '' ?>>Cette semaine</option>
                    <option value="month" <?= $periode === 'month' ? 'selected' : '' ?>>Ce mois-ci</option>
                    <option value="prev_month" <?= $periode === 'prev_month' ? 'selected' : '' ?>>Le mois dernier</option>
                    <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Période personnalisée</option>
                </select>
            </div>

            <!-- Catégorie -->
            <div class="col-sm-6 col-md-3">
                <label for="categorie_id" class="form-label small fw-bold text-muted mb-1">Catégorie</label>
                <select name="categorie_id" id="categorie_id" class="form-select form-select-sm">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Moyen de paiement -->
            <div class="col-sm-6 col-md-2">
                <label for="moyen_paiement" class="form-label small fw-bold text-muted mb-1">Paiement</label>
                <select name="moyen_paiement" id="moyen_paiement" class="form-select form-select-sm">
                    <option value="">Tous les moyens</option>
                    <option value="Espèces" <?= $moyenFilter === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
                    <option value="Mobile Money" <?= $moyenFilter === 'Mobile Money' ? 'selected' : '' ?>>Mobile Money</option>
                    <option value="Carte Bancaire" <?= $moyenFilter === 'Carte Bancaire' ? 'selected' : '' ?>>Carte Bancaire</option>
                    <option value="Virement" <?= $moyenFilter === 'Virement' ? 'selected' : '' ?>>Virement</option>
                </select>
            </div>

            <!-- Recherche texte -->
            <div class="col-sm-6 col-md-2">
                <label for="search" class="form-label small fw-bold text-muted mb-1">Recherche</label>
                <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="Description..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <!-- Boutons -->
            <div class="col-sm-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-filter me-1"></i>Filtrer</button>
                <a href="depenses.php" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>

            <!-- Dates personnalisées (si sélectionné) -->
            <div class="col-12 custom-date-inputs <?= $periode === 'custom' ? '' : 'd-none' ?>" id="customDatesDiv">
                <div class="row g-2 mt-1 pt-2 border-top">
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Du</label>
                        <input type="date" name="date_debut" class="form-control form-control-sm" value="<?= htmlspecialchars($dateDebut) ?>">
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Au</label>
                        <input type="date" name="date_fin" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFin) ?>">
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tableau des Dépenses -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Catégorie</th>
                        <th>Description</th>
                        <th>Moyen</th>
                        <th class="text-end">Montant</th>
                        <th class="text-center" style="width: 110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($expenses)): ?>
                        <?php foreach ($expenses as $exp): ?>
                            <tr>
                                <td class="text-muted fw-medium small"><?= format_date_fr($exp['date_depense']) ?></td>
                                <td>
                                    <span class="category-badge" style="background-color: <?= htmlspecialchars($exp['cat_couleur'] ?? '#6c757d') ?>22; color: <?= htmlspecialchars($exp['cat_couleur'] ?? '#6c757d') ?>;">
                                        <?= htmlspecialchars($exp['cat_icone'] ?? '🏷️') ?> <?= htmlspecialchars($exp['cat_nom'] ?? 'Non classé') ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($exp['description']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($exp['moyen_paiement']) ?></td>
                                <td class="text-end amount-expense fs-6">-<?= format_money($exp['montant'], $devise) ?></td>
                                <td class="text-center">
                                    <a href="ajouter_depense.php?id=<?= $exp['id'] ?>" class="btn btn-sm btn-light text-primary" title="Modifier">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="depenses.php?action=delete&id=<?= $exp['id'] ?>" class="btn btn-sm btn-light text-danger" title="Supprimer" onclick="return confirmDelete('Voulez-vous vraiment supprimer cette dépense de <?= htmlspecialchars($exp['description']) ?> ?');">
                                        <i class="bi bi-trash3"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                Aucune dépense trouvée avec ces critères.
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
