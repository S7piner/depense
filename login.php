<?php
/**
 * Page de Connexion
 */
require_once __DIR__ . '/includes/auth.php';
require_guest();

$error = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez renseigner votre email et votre mot de passe.';
    } else {
        $db = getPDO();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['is_active']) && (int)$user['is_active'] === 0) {
                $error = 'Votre compte a été suspendu par un administrateur. Contactez le support.';
            } else {
                // Authentification réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                $_SESSION['user_email'] = $user['email'];

                set_flash('success', "Ravi de vous revoir, {$user['prenom']} !");
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'Identifiants incorrects. Veuillez vérifier votre email et mot de passe.';
        }
    }
}
$pageTitle = 'Connexion';
$asideTitle = 'Chaque franc compte.<br><em>Suivez-les tous.</em>';
$asideText = 'Retrouvez votre solde, vos budgets et vos objectifs exactement là où vous les avez laissés.';
require __DIR__ . '/includes/head.php';
?>
<body class="auth-page">
<div class="auth-shell">
    <?php require __DIR__ . '/includes/auth_aside.php'; ?>

    <main class="auth-main">
        <div class="auth-card">
            <a href="index.php" class="d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none mb-4">
                <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
                <span class="brand-name on-light">Mon<em>Budget</em></span>
            </a>

            <div class="eyebrow">Espace personnel</div>
            <h1>Bon retour parmi nous</h1>
            <p class="lead-sm">Connectez-vous pour reprendre le fil de vos finances.</p>

            <?php render_flash(); ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="nom@exemple.com" autocomplete="email" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <input type="password" class="form-control border-end-0" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                        <button class="input-group-text" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye');this.firstElementChild.classList.toggle('bi-eye-slash');" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    Se connecter <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="auth-switch">
                Pas encore de compte ?
                <a href="register.php" class="fw-bold text-decoration-none">Créer un compte gratuit</a>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
