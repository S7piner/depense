<?php
/**
 * Gestion du Profil Utilisateur et Paramètres
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();

$pageTitle = 'Mon Profil & Paramètres';
$userId = $currentUser['id'];
$db = getPDO();

$infoError = '';
$passError = '';

// Traitement formulaire d'informations personnelles
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $devise = trim($_POST['devise'] ?? 'FCFA');
    $argentDepart = str_replace([' ', ','], ['', '.'], $_POST['argent_depart'] ?? '0');
    $argentDepart = is_numeric($argentDepart) ? (float)$argentDepart : 0.0;

    if (empty($nom) || empty($prenom) || empty($email)) {
        $infoError = 'Veuillez renseigner tous les champs obligatoires (*).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $infoError = 'Adresse email invalide.';
    } else {
        // Vérifier si l'email n'est pas utilisé par un autre compte
        $stmtCheck = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmtCheck->execute([$email, $userId]);
        if ($stmtCheck->fetch()) {
            $infoError = 'Cette adresse email est déjà utilisée par un autre utilisateur.';
        } else {
            $stmtUpdate = $db->prepare("
                UPDATE users 
                SET nom = ?, prenom = ?, email = ?, devise = ?, argent_depart = ? 
                WHERE id = ?
            ");
            $stmtUpdate->execute([$nom, $prenom, $email, $devise, $argentDepart, $userId]);
            
            $_SESSION['user_name'] = $prenom . ' ' . $nom;
            $_SESSION['user_email'] = $email;
            
            set_flash('success', 'Vos informations de profil ont été mises à jour avec succès.');
            header('Location: profil.php');
            exit;
        }
    }
}

// Traitement formulaire de changement de mot de passe
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    // Récupérer le hash actuel
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userRow = $stmt->fetch();

    if (!password_verify($currentPass, $userRow['password'])) {
        $passError = 'Votre mot de passe actuel est incorrect.';
    } elseif (strlen($newPass) < 6) {
        $passError = 'Le nouveau mot de passe doit comporter au moins 6 caractères.';
    } elseif ($newPass !== $confirmPass) {
        $passError = 'La confirmation ne correspond pas au nouveau mot de passe.';
    } else {
        $newHash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmtUpdatePass = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUpdatePass->execute([$newHash, $userId]);

        set_flash('success', 'Votre mot de passe a été modifié avec succès.');
        header('Location: profil.php');
        exit;
    }
}

// Données statistiques du compte
$stmtStats = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM depenses WHERE user_id = ?) as nb_depenses,
        (SELECT COUNT(*) FROM revenus WHERE user_id = ?) as nb_revenus,
        (SELECT COUNT(*) FROM budgets WHERE user_id = ?) as nb_budgets
");
$stmtStats->execute([$userId, $userId, $userId]);
$accountStats = $stmtStats->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div class="eyebrow">Compte</div>
    <h3 class="fw-bold mb-1"><i class="bi bi-person-gear text-primary me-2"></i>Mon Profil & Préférences</h3>
    <p class="text-muted mb-0">Personnalisez vos informations, votre devise monétaire et sécurisez votre compte</p>
</div>

<div class="row g-4">
    <!-- Colonne de Gauche : Résumé du compte -->
    <div class="col-lg-4">
        <div class="card shadow-sm text-center p-4 mb-4">
            <span class="avatar avatar-lg mx-auto mb-3"><?= htmlspecialchars(user_initials($currentUser)) ?></span>
            <h5 class="fw-bold mb-0"><?= htmlspecialchars(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')) ?></h5>
            <small class="text-muted"><?= htmlspecialchars($currentUser['email'] ?? '') ?></small>
            
            <div class="mt-4 pt-3 border-top text-start">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Membre depuis</span>
                    <span class="fw-medium small"><?= format_date_fr($currentUser['created_at']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Dépenses enregistrées</span>
                    <span class="badge bg-danger-subtle text-danger"><?= $accountStats['nb_depenses'] ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Revenus enregistrés</span>
                    <span class="badge bg-success-subtle text-success"><?= $accountStats['nb_revenus'] ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Budgets actifs</span>
                    <span class="badge bg-primary-subtle text-primary"><?= $accountStats['nb_budgets'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Colonne de Droite : Formulaires -->
    <div class="col-lg-8">
        <!-- Informations personnelles -->
        <div class="card shadow-sm mb-4">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Informations Personnelles</h6>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($infoError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($infoError) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="profil.php" method="POST">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="prenom" class="form-label small fw-bold text-muted">PRÉNOM *</label>
                            <input type="text" name="prenom" id="prenom" class="form-control" value="<?= htmlspecialchars($currentUser['prenom']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="nom" class="form-label small fw-bold text-muted">NOM *</label>
                            <input type="text" name="nom" id="nom" class="form-control" value="<?= htmlspecialchars($currentUser['nom']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-bold text-muted">ADRESSE EMAIL *</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="devise" class="form-label small fw-bold text-muted">DEVISE MONÉTAIRE</label>
                            <?php $currDevise = $currentUser['devise'] ?? 'FCFA'; ?>
                            <select class="form-select" id="devise" name="devise">
                                <option value="FCFA" <?= $currDevise === 'FCFA' ? 'selected' : '' ?>>FCFA (Franc CFA)</option>
                                <option value="EUR" <?= $currDevise === 'EUR' ? 'selected' : '' ?>>€ (Euro)</option>
                                <option value="USD" <?= $currDevise === 'USD' ? 'selected' : '' ?>>$ (Dollar US)</option>
                                <option value="CAD" <?= $currDevise === 'CAD' ? 'selected' : '' ?>>$ CAD (Dollar Canadien)</option>
                                <option value="MAD" <?= $currDevise === 'MAD' ? 'selected' : '' ?>>MAD (Dirham Marocain)</option>
                                <option value="DZD" <?= $currDevise === 'DZD' ? 'selected' : '' ?>>DZD (Dinar Algérien)</option>
                                <option value="GNF" <?= $currDevise === 'GNF' ? 'selected' : '' ?>>GNF (Franc Guinéen)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="argent_depart" class="form-label small fw-bold text-muted">SOLDE DE DÉPART (BASE)</label>
                            <input type="number" step="any" min="0" class="form-control" id="argent_depart" name="argent_depart" value="<?= htmlspecialchars($currentUser['argent_depart'] ?? '0') ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Sauvegarder les modifications
                    </button>
                </form>
            </div>
        </div>

        <!-- Sécurité / Mot de passe -->
        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Sécurité & Mot de Passe</h6>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($passError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($passError) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="profil.php" method="POST">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-bold text-muted">MOT DE PASSE ACTUEL *</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="new_password" class="form-label small fw-bold text-muted">NOUVEAU MOT DE PASSE *</label>
                            <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Au moins 6 caractères" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label small fw-bold text-muted">CONFIRMER LE NOUVEAU MOT DE PASSE *</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirmer" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning px-4 fw-bold">
                        <i class="bi bi-key-fill me-1"></i> Mettre à jour le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
