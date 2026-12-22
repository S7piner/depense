<?php
/**
 * Page d'Inscription
 */
require_once __DIR__ . '/includes/auth.php';
require_guest();

$error = '';
$nom = '';
$prenom = '';
$email = '';
$devise = 'FCFA';
$argentDepart = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $devise = trim($_POST['devise'] ?? 'FCFA');
    $argentDepart = trim($_POST['argent_depart'] ?? '0');

    if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs obligatoires (*).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse email valide.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $db = getPDO();
        // Vérification de l'unicité de l'email
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Cette adresse email est déjà associée à un compte. Veuillez vous connecter.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $soldeDepart = is_numeric($argentDepart) ? (float)$argentDepart : 0.0;

            $insertStmt = $db->prepare("
                INSERT INTO users (nom, prenom, email, password, devise, argent_depart) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([$nom, $prenom, $email, $hashedPassword, $devise, $soldeDepart]);
            $userId = (int)$db->lastInsertId();

            // Connexion automatique
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $prenom . ' ' . $nom;
            $_SESSION['user_email'] = $email;

            set_flash('success', "Bienvenue sur MonBudget, {$prenom} ! Votre compte a été créé avec succès.");
            header('Location: dashboard.php');
            exit;
        }
    }
}
$pageTitle = 'Créer un compte';
$asideTitle = 'Ouvrez votre <em>carnet</em> en une minute.';
$asideText = "Indiquez l'argent dont vous disposez aujourd'hui : MonBudget calcule votre solde à chaque dépense et chaque revenu.";
require __DIR__ . '/includes/head.php';
?>
<body class="auth-page">
<div class="auth-shell">
    <?php require __DIR__ . '/includes/auth_aside.php'; ?>

    <main class="auth-main">
        <div class="auth-card is-wide">
            <a href="index.php" class="d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none mb-4">
                <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
                <span class="brand-name on-light">Mon<em>Budget</em></span>
            </a>

            <div class="eyebrow">Gratuit, sans engagement</div>
            <h1>Créer votre compte</h1>
            <p class="lead-sm">Quelques informations et vous pourrez noter votre première dépense.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="prenom" class="form-label">Prénom</label>
                        <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>" placeholder="Aïcha" autocomplete="given-name" required autofocus>
                    </div>
                    <div class="col-sm-6">
                        <label for="nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" placeholder="Koné" autocomplete="family-name" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="nom@exemple.com" autocomplete="email" required>
                </div>

                <div class="p-3 rounded-3 mb-3" style="background: var(--primary-soft); border: 1px solid var(--primary-line);">
                    <div class="row g-3">
                        <div class="col-sm-7">
                            <label for="argent_depart" class="form-label">Argent disponible aujourd'hui</label>
                            <input type="number" step="any" min="0" class="form-control" id="argent_depart" name="argent_depart" value="<?= htmlspecialchars($argentDepart) ?>" placeholder="100 000" inputmode="decimal">
                            <div class="form-text">Optionnel — votre point de départ.</div>
                        </div>
                        <div class="col-sm-5">
                            <label for="devise" class="form-label">Devise</label>
                            <select class="form-select" id="devise" name="devise">
                                <option value="FCFA" <?= $devise === 'FCFA' ? 'selected' : '' ?>>FCFA</option>
                                <option value="EUR" <?= $devise === 'EUR' ? 'selected' : '' ?>>€ Euro</option>
                                <option value="USD" <?= $devise === 'USD' ? 'selected' : '' ?>>$ Dollar</option>
                                <option value="CAD" <?= $devise === 'CAD' ? 'selected' : '' ?>>$ CAD</option>
                                <option value="MAD" <?= $devise === 'MAD' ? 'selected' : '' ?>>MAD Dirham</option>
                                <option value="DZD" <?= $devise === 'DZD' ? 'selected' : '' ?>>DZD Dinar</option>
                                <option value="GNF" <?= $devise === 'GNF' ? 'selected' : '' ?>>GNF Franc guinéen</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="6 caractères minimum" autocomplete="new-password" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="password_confirm" class="form-label">Confirmation</label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Répétez-le" autocomplete="new-password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    Créer mon compte <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="auth-switch">
                Déjà inscrit ?
                <a href="login.php" class="fw-bold text-decoration-none">Se connecter</a>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
