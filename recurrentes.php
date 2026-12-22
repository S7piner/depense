<?php
/**
 * Module Dépenses & Revenus Récurrents (Abonnements & Charges Fixes)
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Transactions Récurrentes';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

$error = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$itemToEdit = null;

// Suppression
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM transactions_recurrentes WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    set_flash('success', 'Abonnement / Charge récurrente supprimé(e).');
    header('Location: recurrentes.php');
    exit;
}

// Activer / Désactiver
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $toggleId = (int)$_GET['id'];
    $stmt = $db->prepare("UPDATE transactions_recurrentes SET actif = 1 - actif WHERE id = ? AND user_id = ?");
    $stmt->execute([$toggleId, $userId]);
    
    set_flash('info', 'Statut mis à jour.');
    header('Location: recurrentes.php');
    exit;
}

// Génération manuelle en 1 clic pour le mois en cours
if (isset($_GET['action']) && $_GET['action'] === 'generate_now') {
    $stmtAll = $db->prepare("SELECT * FROM transactions_recurrentes WHERE user_id = ? AND actif = 1");
    $stmtAll->execute([$userId]);
    $items = $stmtAll->fetchAll();

    $generatedCount = 0;
    $currentDate = date('Y-m-d');

    foreach ($items as $it) {
        if ($it['type'] === 'depense') {
            $stmtIns = $db->prepare("
                INSERT INTO depenses (user_id, categorie_id, montant, description, date_depense, moyen_paiement) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtIns->execute([$userId, $it['categorie_id'], $it['montant'], '[Récurrent] ' . $it['description'], $currentDate, $it['moyen_paiement']]);
            $generatedCount++;
        } else {
            $stmtIns = $db->prepare("
                INSERT INTO revenus (user_id, categorie_id, source, montant, description, date_revenu) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtIns->execute([$userId, $it['categorie_id'], $it['description'], $it['montant'], 'Généré automatiquement (Récurrent)', $currentDate]);
            $generatedCount++;
        }
    }

    set_flash('success', "{$generatedCount} transaction(s) récurrente(s) enregistrée(s) dans vos mouvements réels d'aujourd'hui !");
    header('Location: recurrentes.php');
    exit;
}

// Mode édition
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM transactions_recurrentes WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $itemToEdit = $stmt->fetch();
}

// Traitement formulaire POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $type = in_array($_POST['type'] ?? '', ['depense', 'revenu']) ? $_POST['type'] : 'depense';
    $description = trim($_POST['description'] ?? '');
    $montant = str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0');
    $montant = is_numeric($montant) ? (float)$montant : 0.0;
    $categorieId = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
    $frequence = in_array($_POST['frequence'] ?? '', ['mensuel', 'hebdomadaire', 'annuel']) ? $_POST['frequence'] : 'mensuel';
    $jourDuMois = max(1, min(31, (int)($_POST['jour_du_mois'] ?? 1)));
    $moyenPaiement = trim($_POST['moyen_paiement'] ?? 'Virement');
    $formId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($description) || $montant <= 0) {
        $error = 'Veuillez renseigner une description et un montant supérieur à 0.';
    } else {
        if ($formId > 0) {
            $stmt = $db->prepare("
                UPDATE transactions_recurrentes 
                SET type = ?, description = ?, montant = ?, categorie_id = ?, frequence = ?, jour_du_mois = ?, moyen_paiement = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$type, $description, $montant, $categorieId, $frequence, $jourDuMois, $moyenPaiement, $formId, $userId]);
            set_flash('success', 'Charge récurrente modifiée avec succès.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO transactions_recurrentes (user_id, categorie_id, type, montant, description, frequence, jour_du_mois, moyen_paiement, actif) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$userId, $categorieId, $type, $montant, $description, $frequence, $jourDuMois, $moyenPaiement]);
            set_flash('success', 'Nouvelle charge récurrente enregistrée.');
        }
        header('Location: recurrentes.php');
        exit;
    }
}

// Récupération de toutes les récurrentes
$stmtList = $db->prepare("
    SELECT tr.*, c.nom as cat_nom, c.icone as cat_icone, c.couleur as cat_couleur 
    FROM transactions_recurrentes tr 
    LEFT JOIN categories c ON tr.categorie_id = c.id 
    WHERE tr.user_id = ? 
    ORDER BY tr.type ASC, tr.jour_du_mois ASC
");
$stmtList->execute([$userId]);
$recurringItems = $stmtList->fetchAll();

// Calcul des charges fixes mensuelles
$totalChargesFixes = 0;
$totalRevenusFixes = 0;
foreach ($recurringItems as $r) {
    if ($r['actif']) {
        if ($r['type'] === 'depense') {
            $totalChargesFixes += (float)$r['montant'];
        } else {
            $totalRevenusFixes += (float)$r['montant'];
        }
    }
}

$categories = get_categories($userId, 'depense');

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre & Actions -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Mouvements</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-arrow-repeat text-success me-2"></i>Charges & Dépenses Récurrentes</h3>
        <p class="text-muted mb-0">Automatisez le suivi de vos abonnements, loyers, factures et salaires fixes</p>
    </div>
    <?php if (!empty($recurringItems)): ?>
        <a href="recurrentes.php?action=generate_now" class="btn btn-primary fw-bold shadow-sm" onclick="return confirm('Voulez-vous enregistrer toutes les dépenses récurrentes actives dans vos dépenses réelles d\'aujourd\'hui ?');">
            <i class="bi bi-lightning-charge-fill me-1"></i> Générer dans mes dépenses
        </a>
    <?php endif; ?>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Synthèse des Charges Fixes -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card bg-depenses shadow-sm">
            <i class="bi bi-calendar-check stat-icon"></i>
            <div class="stat-label">Charges Fixes Mensuelles</div>
            <div class="stat-value"><?= format_money($totalChargesFixes, $devise) ?></div>
            <div class="stat-sub">Loyer, Abonnements, Factures...</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-revenus shadow-sm">
            <i class="bi bi-cash-coin stat-icon"></i>
            <div class="stat-label">Revenus Fixes Mensuels</div>
            <div class="stat-value"><?= format_money($totalRevenusFixes, $devise) ?></div>
            <div class="stat-sub">Salaires et rentes régulières</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-solde shadow-sm">
            <i class="bi bi-shield-check stat-icon"></i>
            <div class="stat-label">Reste disponible après charges fixes</div>
            <div class="stat-value"><?= format_money($totalRevenusFixes - $totalChargesFixes, $devise) ?></div>
            <div class="stat-sub">Budget pour le reste du mois</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / modification -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 90px;">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0">
                    <i class="bi <?= $itemToEdit ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-primary' ?> me-2"></i>
                    <?= $itemToEdit ? 'Modifier la récurrence' : 'Nouvel Abonnement / Charge' ?>
                </h6>
                <?php if ($itemToEdit): ?>
                    <a href="recurrentes.php" class="btn btn-sm btn-outline-secondary">Annuler</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-3">
                <form action="recurrentes.php" method="POST">
                    <?php if ($itemToEdit): ?>
                        <input type="hidden" name="id" value="<?= $itemToEdit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="type" class="form-label small fw-bold text-muted">TYPE DE FLUX *</label>
                        <?php $currType = $itemToEdit['type'] ?? 'depense'; ?>
                        <select name="type" id="type" class="form-select" required>
                            <option value="depense" <?= $currType === 'depense' ? 'selected' : '' ?>>🔻 Dépense / Abonnement fixe</option>
                            <option value="revenu" <?= $currType === 'revenu' ? 'selected' : '' ?>>🔺 Revenu récurrent (ex: Salaire)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label small fw-bold text-muted">INTITULÉ *</label>
                        <input type="text" name="description" id="description" class="form-control" 
                               value="<?= htmlspecialchars($itemToEdit['description'] ?? '') ?>" 
                               placeholder="Ex: Loyer, Netflix, Box Fibre, Salle de sport..." required>
                    </div>

                    <div class="mb-3">
                        <label for="montant" class="form-label small fw-bold text-muted">MONTANT (<?= htmlspecialchars($devise) ?>) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-danger"><i class="bi bi-cash-stack"></i></span>
                            <input type="number" step="any" min="1" name="montant" id="montant" class="form-control fw-bold" 
                                   value="<?= htmlspecialchars($itemToEdit['montant'] ?? '') ?>" placeholder="15000" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="categorie_id" class="form-label small fw-bold text-muted">CATÉGORIE</label>
                        <select name="categorie_id" id="categorie_id" class="form-select">
                            <option value="">-- Choisir une catégorie --</option>
                            <?php 
                            $selCat = $itemToEdit['categorie_id'] ?? '';
                            foreach ($categories as $cat): 
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= $selCat == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['icone'] . ' ' . $cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="frequence" class="form-label small fw-bold text-muted">FRÉQUENCE</label>
                            <?php $currFreq = $itemToEdit['frequence'] ?? 'mensuel'; ?>
                            <select name="frequence" id="frequence" class="form-select">
                                <option value="mensuel" <?= $currFreq === 'mensuel' ? 'selected' : '' ?>>Mensuelle</option>
                                <option value="hebdomadaire" <?= $currFreq === 'hebdomadaire' ? 'selected' : '' ?>>Hebdomadaire</option>
                                <option value="annuel" <?= $currFreq === 'annuel' ? 'selected' : '' ?>>Annuelle</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="jour_du_mois" class="form-label small fw-bold text-muted">JOUR DU PRÉLÈVEMENT</label>
                            <input type="number" min="1" max="31" name="jour_du_mois" id="jour_du_mois" class="form-control" 
                                   value="<?= htmlspecialchars($itemToEdit['jour_du_mois'] ?? '1') ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="moyen_paiement" class="form-label small fw-bold text-muted">MOYEN DE PAIEMENT</label>
                        <?php $currMoyen = $itemToEdit['moyen_paiement'] ?? 'Virement'; ?>
                        <select name="moyen_paiement" id="moyen_paiement" class="form-select">
                            <option value="Virement" <?= $currMoyen === 'Virement' ? 'selected' : '' ?>>🏦 Virement automatique</option>
                            <option value="Carte Bancaire" <?= $currMoyen === 'Carte Bancaire' ? 'selected' : '' ?>>💳 Carte Bancaire</option>
                            <option value="Mobile Money" <?= $currMoyen === 'Mobile Money' ? 'selected' : '' ?>>📱 Mobile Money</option>
                            <option value="Espèces" <?= $currMoyen === 'Espèces' ? 'selected' : '' ?>>💵 Espèces</option>
                        </select>
                    </div>

                    <button type="submit" class="btn <?= $itemToEdit ? 'btn-warning' : 'btn-primary' ?> w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> <?= $itemToEdit ? 'Mettre à jour' : 'Enregistrer la charge' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des récurrentes -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Vos Abonnements & Charges Programmées</h6>
                <span class="badge bg-light text-dark"><?= count($recurringItems) ?> récurrence(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Jour</th>
                                <th>Type</th>
                                <th>Intitulé & Catégorie</th>
                                <th>Moyen</th>
                                <th class="text-end">Montant</th>
                                <th class="text-center">Statut</th>
                                <th class="text-center" style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recurringItems)): ?>
                                <?php foreach ($recurringItems as $item): ?>
                                    <tr class="<?= $item['actif'] ? '' : 'opacity-50' ?>">
                                        <td class="fw-bold text-muted small">Le <?= $item['jour_du_mois'] ?>/mois</td>
                                        <td>
                                            <?php if ($item['type'] === 'depense'): ?>
                                                <span class="badge bg-danger-subtle text-danger">Charge Fixe</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success">Revenu Fixe</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($item['description']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars(($item['cat_icone'] ?? '🏷️') . ' ' . ($item['cat_nom'] ?? 'Autre')) ?></small>
                                        </td>
                                        <td class="text-muted small"><?= htmlspecialchars($item['moyen_paiement']) ?></td>
                                        <td class="text-end fw-bold fs-6 <?= $item['type'] === 'depense' ? 'text-danger' : 'text-success' ?>">
                                            <?= $item['type'] === 'depense' ? '-' : '+' ?><?= format_money($item['montant'], $devise) ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="recurrentes.php?action=toggle&id=<?= $item['id'] ?>" class="badge <?= $item['actif'] ? 'bg-success' : 'bg-secondary' ?> text-decoration-none" title="Cliquer pour activer/désactiver">
                                                <?= $item['actif'] ? 'Actif' : 'En pause' ?>
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <a href="recurrentes.php?edit=<?= $item['id'] ?>" class="btn btn-sm btn-light text-primary p-1" title="Modifier"><i class="bi bi-pencil"></i></a>
                                            <a href="recurrentes.php?action=delete&id=<?= $item['id'] ?>" class="btn btn-sm btn-light text-danger p-1" title="Supprimer" onclick="return confirmDelete('Supprimer la charge récurrente <?= htmlspecialchars($item['description']) ?> ?');"><i class="bi bi-trash3"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-arrow-repeat fs-1 d-block mb-2 opacity-50"></i>
                                        Aucune dépense récurrente enregistrée. Ajoutez votre loyer, abonnement internet ou salle de sport !
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
