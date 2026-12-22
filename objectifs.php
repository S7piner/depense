<?php
/**
 * Module Objectifs d'Épargne & Cagnottes
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Objectifs d\'Épargne';
$userId = $currentUser['id'];
$devise = $currentUser['devise'] ?? 'FCFA';
$db = getPDO();

$error = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$goalToEdit = null;

// Suppression d'un objectif
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM objectifs_epargne WHERE id = ? AND user_id = ?");
    $stmt->execute([$deleteId, $userId]);
    
    set_flash('success', 'Objectif d\'épargne supprimé.');
    header('Location: objectifs.php');
    exit;
}

// Mode édition
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM objectifs_epargne WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $goalToEdit = $stmt->fetch();
}

// Traitement POST (Création, Mise à jour, Dépôt, Retrait)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? 'save';

    // Dépôt ou Retrait rapide
    if ($action === 'deposit' || $action === 'withdraw') {
        $goalId = (int)($_POST['goal_id'] ?? 0);
        $montantOp = str_replace([' ', ','], ['', '.'], $_POST['montant_op'] ?? '0');
        $montantOp = is_numeric($montantOp) ? (float)$montantOp : 0.0;

        if ($goalId > 0 && $montantOp > 0) {
            $stmtGet = $db->prepare("SELECT * FROM objectifs_epargne WHERE id = ? AND user_id = ?");
            $stmtGet->execute([$goalId, $userId]);
            $goal = $stmtGet->fetch();

            if ($goal) {
                $nouveauMontant = (float)$goal['montant_actuel'];
                if ($action === 'deposit') {
                    $nouveauMontant += $montantOp;
                    set_flash('success', 'Dépôt de ' . format_money($montantOp, $devise) . ' ajouté à votre objectif « ' . htmlspecialchars($goal['titre']) . ' » !');
                } else {
                    $nouveauMontant = max(0, $nouveauMontant - $montantOp);
                    set_flash('info', 'Retrait de ' . format_money($montantOp, $devise) . ' effectué sur l\'objectif « ' . htmlspecialchars($goal['titre']) . ' ».');
                }

                $stmtUpdate = $db->prepare("UPDATE objectifs_epargne SET montant_actuel = ? WHERE id = ?");
                $stmtUpdate->execute([$nouveauMontant, $goalId]);
            }
        }
        header('Location: objectifs.php');
        exit;
    }

    // Création / Édition complète
    if ($action === 'save') {
        $titre = trim($_POST['titre'] ?? '');
        $montantCible = str_replace([' ', ','], ['', '.'], $_POST['montant_cible'] ?? '0');
        $montantCible = is_numeric($montantCible) ? (float)$montantCible : 0.0;
        $montantActuel = str_replace([' ', ','], ['', '.'], $_POST['montant_actuel'] ?? '0');
        $montantActuel = is_numeric($montantActuel) ? (float)$montantActuel : 0.0;
        $dateCible = !empty($_POST['date_cible']) ? $_POST['date_cible'] : null;
        $icone = trim($_POST['icone'] ?? '🎯');
        $couleur = trim($_POST['couleur'] ?? '#2563eb');
        $formId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if (empty($titre) || $montantCible <= 0) {
            $error = 'Veuillez saisir un titre et un montant cible supérieur à 0.';
        } else {
            if ($formId > 0) {
                $stmt = $db->prepare("
                    UPDATE objectifs_epargne 
                    SET titre = ?, montant_cible = ?, montant_actuel = ?, date_cible = ?, icone = ?, couleur = ? 
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$titre, $montantCible, $montantActuel, $dateCible, $icone, $couleur, $formId, $userId]);
                set_flash('success', 'Objectif mis à jour avec succès.');
            } else {
                $stmt = $db->prepare("
                    INSERT INTO objectifs_epargne (user_id, titre, montant_cible, montant_actuel, date_cible, icone, couleur) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$userId, $titre, $montantCible, $montantActuel, $dateCible, $icone, $couleur]);
                set_flash('success', 'Nouvel objectif d\'épargne créé !');
            }
            header('Location: objectifs.php');
            exit;
        }
    }
}

// Récupérer tous les objectifs de l'utilisateur
$stmtGoals = $db->prepare("SELECT * FROM objectifs_epargne WHERE user_id = ? ORDER BY created_at DESC");
$stmtGoals->execute([$userId]);
$goals = $stmtGoals->fetchAll();

// Calcul des statistiques globales
$totalEpargne = 0;
$totalCible = 0;
$nbGoals = count($goals);
$nbAtteints = 0;

foreach ($goals as $g) {
    $totalEpargne += (float)$g['montant_actuel'];
    $totalCible += (float)$g['montant_cible'];
    if ((float)$g['montant_actuel'] >= (float)$g['montant_cible']) {
        $nbAtteints++;
    }
}

$pctGlobal = $totalCible > 0 ? round(($totalEpargne / $totalCible) * 100) : 0;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Titre & Actions -->
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <div class="eyebrow">Planifier</div>
        <h3 class="fw-bold mb-1"><i class="bi bi-piggy-bank text-primary me-2"></i>Objectifs d'Épargne & Cagnottes</h3>
        <p class="text-muted mb-0">Donnez du sens à votre argent : préparez vos projets et bâtissez votre sécurité financière</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Synthèse des Objectifs -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-epargne shadow-sm">
            <i class="bi bi-wallet2 stat-icon"></i>
            <div class="stat-label">Total Épargné</div>
            <div class="stat-value"><?= format_money($totalEpargne, $devise) ?></div>
            <div class="stat-sub">Sur tous vos projets</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-solde shadow-sm">
            <i class="bi bi-bullseye stat-icon"></i>
            <div class="stat-label">Objectif Global Cible</div>
            <div class="stat-value"><?= format_money($totalCible, $devise) ?></div>
            <div class="stat-sub"><?= $nbGoals ?> projet(s) au total</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-revenus shadow-sm">
            <i class="bi bi-trophy stat-icon"></i>
            <div class="stat-label">Progression Globale</div>
            <div class="stat-value"><?= $pctGlobal ?>%</div>
            <div class="stat-sub"><?= $nbAtteints ?> projet(s) complété(s) !</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 bg-light shadow-sm h-100">
            <div class="card-body py-3 d-flex flex-column justify-content-center">
                <div class="small text-uppercase text-muted fw-bold mb-1">Reste à capitaliser</div>
                <div class="fs-4 fw-bold text-dark"><?= format_money(max(0, $totalCible - $totalEpargne), $devise) ?></div>
                <div class="small text-muted">pour réaliser tous vos rêves</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / modification -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 90px;">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0">
                    <i class="bi <?= $goalToEdit ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-primary' ?> me-2"></i>
                    <?= $goalToEdit ? 'Modifier l\'objectif' : 'Nouveau Projet d\'Épargne' ?>
                </h6>
                <?php if ($goalToEdit): ?>
                    <a href="objectifs.php" class="btn btn-sm btn-outline-secondary">Annuler</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-3">
                <form action="objectifs.php" method="POST">
                    <input type="hidden" name="action" value="save">
                    <?php if ($goalToEdit): ?>
                        <input type="hidden" name="id" value="<?= $goalToEdit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="titre" class="form-label small fw-bold text-muted">TITRE DU PROJET *</label>
                        <input type="text" name="titre" id="titre" class="form-control" 
                               value="<?= htmlspecialchars($goalToEdit['titre'] ?? '') ?>" 
                               placeholder="Ex: Voyage, Ordinateur, Fonds de secours..." required>
                    </div>

                    <div class="mb-3">
                        <label for="montant_cible" class="form-label small fw-bold text-muted">MONTANT CIBLE (<?= htmlspecialchars($devise) ?>) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-primary"><i class="bi bi-cash-stack"></i></span>
                            <input type="number" step="any" min="1" name="montant_cible" id="montant_cible" class="form-control fw-bold text-primary" 
                                   value="<?= htmlspecialchars($goalToEdit['montant_cible'] ?? '') ?>" placeholder="500000" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="montant_actuel" class="form-label small fw-bold text-muted">MONTANT DÉJÀ ÉPARGNÉ (<?= htmlspecialchars($devise) ?>)</label>
                        <input type="number" step="any" min="0" name="montant_actuel" id="montant_actuel" class="form-control" 
                               value="<?= htmlspecialchars($goalToEdit['montant_actuel'] ?? '0') ?>" placeholder="0">
                    </div>

                    <div class="mb-3">
                        <label for="date_cible" class="form-label small fw-bold text-muted">DATE CIBLE SOUHAITÉE (OPTIONNEL)</label>
                        <input type="date" name="date_cible" id="date_cible" class="form-control" 
                               value="<?= htmlspecialchars($goalToEdit['date_cible'] ?? '') ?>">
                        <div class="form-text small">Permet de calculer votre effort d'épargne mensuel.</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="icone" class="form-label small fw-bold text-muted">ÉMOJI / ICÔNE</label>
                            <input type="text" name="icone" id="icone" class="form-control fs-5 text-center" 
                                   value="<?= htmlspecialchars($goalToEdit['icone'] ?? '🎯') ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="couleur" class="form-label small fw-bold text-muted">COULEUR</label>
                            <input type="color" name="couleur" id="couleur" class="form-control form-control-color w-100" 
                                   value="<?= htmlspecialchars($goalToEdit['couleur'] ?? '#2563eb') ?>">
                        </div>
                    </div>

                    <!-- Suggestions rapides -->
                    <div class="mb-4">
                        <label class="form-label small text-muted d-block mb-1">Idées d'émojis :</label>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (['✈️', '💻', '🚗', '🏠', '💍', '🎓', '🛡️', '📱', '🏖️', '👶', '🚴', '🚀'] as $em): ?>
                                <button type="button" class="btn btn-sm btn-light p-1 border" onclick="document.getElementById('icone').value='<?= $em ?>'"><?= $em ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn <?= $goalToEdit ? 'btn-warning' : 'btn-primary' ?> w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> <?= $goalToEdit ? 'Mettre à jour l\'objectif' : 'Créer mon objectif' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des Cagnottes & Projets -->
    <div class="col-lg-8">
        <?php if (!empty($goals)): ?>
            <div class="row g-3">
                <?php foreach ($goals as $g): 
                    $cible = (float)$g['montant_cible'];
                    $actuel = (float)$g['montant_actuel'];
                    $pct = $cible > 0 ? round(($actuel / $cible) * 100) : 0;
                    $reste = max(0, $cible - $actuel);
                    $estComplete = $actuel >= $cible;

                    // Calcul de mensualité si date cible
                    $mensualiteInfo = null;
                    if (!empty($g['date_cible']) && !$estComplete) {
                        $targetTime = strtotime($g['date_cible']);
                        $now = time();
                        if ($targetTime > $now) {
                            $moisRestants = max(1, round(($targetTime - $now) / (30 * 86400)));
                            $mensualite = round($reste / $moisRestants);
                            $mensualiteInfo = "~" . format_money($mensualite, $devise) . " / mois pendant {$moisRestants} mois";
                        }
                    }
                ?>
                    <div class="col-md-6">
                        <div class="card h-100 shadow-sm border position-relative overflow-hidden">
                            <!-- Bandeau couleur haut -->
                            <div style="height: 6px; background-color: <?= htmlspecialchars($g['couleur']) ?>;"></div>
                            
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fs-2"><?= htmlspecialchars($g['icone']) ?></span>
                                            <div>
                                                <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($g['titre']) ?></h5>
                                                <?php if (!empty($g['date_cible'])): ?>
                                                    <small class="text-muted"><i class="bi bi-calendar-event me-1"></i>Cible : <?= format_date_fr($g['date_cible']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light rounded-circle p-1" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li><a class="dropdown-item" href="objectifs.php?edit=<?= $g['id'] ?>"><i class="bi bi-pencil me-2"></i>Modifier</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="objectifs.php?action=delete&id=<?= $g['id'] ?>" onclick="return confirmDelete();"><i class="bi bi-trash3 me-2"></i>Supprimer</a></li>
                                            </ul>
                                        </div>
                                    </div>

                                    <!-- Montants & Statut -->
                                    <div class="d-flex justify-content-between align-items-baseline my-3">
                                        <div>
                                            <span class="fs-3 fw-bold text-dark"><?= format_money($actuel, $devise) ?></span>
                                            <small class="text-muted d-block">sur <?= format_money($cible, $devise) ?></small>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($estComplete): ?>
                                                <span class="badge bg-success fs-6"><i class="bi bi-check2-all me-1"></i>Atteint !</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary fs-6 fw-bold"><?= $pct ?>%</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Barre de progression -->
                                    <div class="progress mb-2" style="height: 12px; border-radius: 10px;">
                                        <div class="progress-bar <?= $estComplete ? 'bg-success' : '' ?>" role="progressbar" 
                                             style="width: <?= min($pct, 100) ?>%; background-color: <?= $estComplete ? '' : htmlspecialchars($g['couleur']) ?>;" 
                                             aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>

                                    <?php if ($mensualiteInfo): ?>
                                        <div class="small text-muted mb-3"><i class="bi bi-info-circle me-1"></i><?= $mensualiteInfo ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Boutons Dépôt / Retrait -->
                                <div class="d-flex gap-2 pt-3 border-top mt-2">
                                    <button type="button" class="btn btn-outline-success btn-sm flex-grow-1 fw-bold" 
                                            data-bs-toggle="modal" data-bs-target="#opModal" 
                                            onclick="openOpModal(<?= $g['id'] ?>, 'deposit', '<?= htmlspecialchars(addslashes($g['titre'])) ?>')">
                                        <i class="bi bi-plus-circle me-1"></i> Déposer
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm flex-grow-1 fw-bold" 
                                            data-bs-toggle="modal" data-bs-target="#opModal" 
                                            onclick="openOpModal(<?= $g['id'] ?>, 'withdraw', '<?= htmlspecialchars(addslashes($g['titre'])) ?>')">
                                        <i class="bi bi-dash-circle me-1"></i> Retirer
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card shadow-sm text-center py-5 text-muted">
                <i class="bi bi-piggy-bank fs-1 d-block mb-3 opacity-50 text-primary"></i>
                <h5 class="fw-bold text-dark">Aucun objectif d'épargne pour le moment</h5>
                <p class="small text-muted col-md-8 mx-auto mb-0">
                    Fixez-vous un projet (Vacances, Achat important, Matelas de sécurité) en utilisant le formulaire à gauche pour suivre vos progrès !
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Dépôt / Retrait Rapide -->
<div class="modal fade" id="opModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="opModalTitle">Opération</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="objectifs.php" method="POST">
                <input type="hidden" name="action" id="opAction" value="deposit">
                <input type="hidden" name="goal_id" id="opGoalId" value="">
                <div class="modal-body">
                    <p class="text-muted small mb-2" id="opGoalName"></p>
                    <label class="form-label small fw-bold text-muted">MONTANT (<?= htmlspecialchars($devise) ?>) *</label>
                    <input type="number" step="any" min="1" name="montant_op" class="form-control form-control-lg fw-bold text-primary" placeholder="50000" required autofocus>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="submit" class="btn btn-primary w-100 fw-bold" id="opSubmitBtn">Valider</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openOpModal(goalId, actionType, goalTitle) {
    document.getElementById('opGoalId').value = goalId;
    document.getElementById('opAction').value = actionType;
    document.getElementById('opGoalName').innerText = 'Projet : ' + goalTitle;
    
    const title = document.getElementById('opModalTitle');
    const submitBtn = document.getElementById('opSubmitBtn');

    if (actionType === 'deposit') {
        title.innerText = '💰 Déposer de l\'argent';
        submitBtn.innerText = 'Ajouter à la cagnotte';
        submitBtn.className = 'btn btn-success w-100 fw-bold';
    } else {
        title.innerText = '💸 Retirer de l\'argent';
        submitBtn.innerText = 'Retirer de la cagnotte';
        submitBtn.className = 'btn btn-danger w-100 fw-bold';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
