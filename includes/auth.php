<?php
/**
 * Gestion des sessions, authentification et fonctions utilitaires
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Vérifie si un utilisateur est connecté
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Force l'authentification : redirige vers login.php si non connecté et retourne l'utilisateur
 */
function require_auth(): array {
    if (!is_logged_in()) {
        set_flash('danger', 'Veuillez vous connecter pour accéder à cette page.');
        header('Location: login.php');
        exit;
    }
    $user = current_user();
    if (!$user) {
        set_flash('danger', 'Session expirée. Veuillez vous reconnecter.');
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Redirige vers le dashboard si l'utilisateur est déjà connecté
 */
function require_guest(): void {
    if (is_logged_in()) {
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Vérifie si l'utilisateur connecté est administrateur
 */
function is_admin(): bool {
    $user = current_user();
    return $user && ($user['role'] ?? 'user') === 'admin';
}

/**
 * Force l'accès administrateur uniquement
 */
function require_admin(): array {
    $user = require_auth();
    if (($user['role'] ?? 'user') !== 'admin') {
        set_flash('danger', 'Accès refusé. Vous devez être administrateur pour accéder à cette zone.');
        header('Location: ../dashboard.php');
        exit;
    }
    return $user;
}

/**
 * Récupère les données à jour de l'utilisateur connecté
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }

    $db = getPDO();
    $stmt = $db->prepare("SELECT id, nom, prenom, email, devise, argent_depart, role, is_active, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (isset($user['is_active']) && (int)$user['is_active'] === 0)) {
        // L'utilisateur n'existe plus en BDD ou est bloqué
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
        return null;
    }

    return $user;
}

// Initialisation globale de l'utilisateur connecté s'il existe
$currentUser = current_user();


/**
 * Définit un message flash
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Affiche et supprime le message flash
 */
function render_flash(): void {
    if (isset($_SESSION['flash'])) {
        $type = htmlspecialchars($_SESSION['flash']['type']);
        $message = htmlspecialchars($_SESSION['flash']['message']);
        $icons = [
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-x-octagon-fill',
            'warning' => 'bi-exclamation-triangle-fill',
            'info'    => 'bi-info-circle-fill',
        ];
        $icon = $icons[$type] ?? 'bi-info-circle-fill';
        echo "<div class='alert alert-{$type} alert-dismissible fade show d-flex align-items-center' role='alert'>
                <i class='bi {$icon} me-2 fs-5'></i><span>{$message}</span>
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
        unset($_SESSION['flash']);
    }
}

/**
 * Formatage d'un montant monétaire
 */
function format_money(float|int|string|null $amount, string $currency = 'FCFA'): string {
    $val = (float)($amount ?? 0);
    return number_format($val, 0, ',', ' ') . ' ' . $currency;
}

/**
 * Formatage d'une date en français
 */
function format_date_fr(string $dateStr): string {
    if (empty($dateStr)) return '';
    
    $timestamp = strtotime($dateStr);
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $itemDate = date('Y-m-d', $timestamp);

    if ($itemDate === $today) {
        return "Aujourd'hui";
    } elseif ($itemDate === $yesterday) {
        return "Hier";
    }

    $mois = [
        1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.',
        5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août',
        9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'
    ];

    $m = (int)date('n', $timestamp);
    return date('j', $timestamp) . ' ' . ($mois[$m] ?? date('M', $timestamp)) . ' ' . date('Y', $timestamp);
}

/**
 * Récupère les catégories disponibles pour l'utilisateur (globales + ses propres créations)
 */
function get_categories(int $userId, string $type = 'depense'): array {
    $db = getPDO();
    $stmt = $db->prepare("
        SELECT id, nom, icone, couleur, type, user_id 
        FROM categories 
        WHERE (user_id IS NULL OR user_id = ?) 
          AND type = ? 
        ORDER BY (user_id IS NOT NULL) DESC, nom ASC
    ");
    $stmt->execute([$userId, $type]);
    return $stmt->fetchAll();
}

/**
 * Calcule tous les indicateurs clés et statistiques financières pour un utilisateur
 */
function get_user_financial_summary(int $userId): array {
    $db = getPDO();
    
    // 1. Utilisateur & solde de départ
    $stmt = $db->prepare("SELECT devise, argent_depart FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $devise = $user['devise'] ?? 'FCFA';
    $argentDepart = (float)($user['argent_depart'] ?? 0);

    // 2. Total de tous les revenus
    $stmtRev = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM revenus WHERE user_id = ?");
    $stmtRev->execute([$userId]);
    $totalRevenus = (float)$stmtRev->fetch()['total'];

    // 3. Total de toutes les dépenses
    $stmtDep = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE user_id = ?");
    $stmtDep->execute([$userId]);
    $totalDepenses = (float)$stmtDep->fetch()['total'];

    // 4. Solde disponible en temps réel
    $soldeDisponible = ($argentDepart + $totalRevenus) - $totalDepenses;

    // 5. Dépenses d'aujourd'hui
    $today = date('Y-m-d');
    $stmtToday = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total, COUNT(*) as nb FROM depenses WHERE user_id = ? AND date_depense = ?");
    $stmtToday->execute([$userId, $today]);
    $todayData = $stmtToday->fetch();
    $depensesToday = (float)$todayData['total'];
    $nbDepensesToday = (int)$todayData['nb'];

    // 6. Dépenses de la semaine en cours (du lundi au dimanche)
    $monday = date('Y-m-d', strtotime('monday this week'));
    $sunday = date('Y-m-d', strtotime('sunday this week'));
    $stmtWeek = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total, COUNT(*) as nb FROM depenses WHERE user_id = ? AND date_depense BETWEEN ? AND ?");
    $stmtWeek->execute([$userId, $monday, $sunday]);
    $weekData = $stmtWeek->fetch();
    $depensesWeek = (float)$weekData['total'];
    $nbDepensesWeek = (int)$weekData['nb'];

    // 7. Dépenses & Revenus du mois en cours
    $firstDayMonth = date('Y-m-01');
    $lastDayMonth = date('Y-m-t');
    
    $stmtMonthDep = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total, COUNT(*) as nb FROM depenses WHERE user_id = ? AND date_depense BETWEEN ? AND ?");
    $stmtMonthDep->execute([$userId, $firstDayMonth, $lastDayMonth]);
    $monthDepData = $stmtMonthDep->fetch();
    $depensesMonth = (float)$monthDepData['total'];
    $nbDepensesMonth = (int)$monthDepData['nb'];

    $stmtMonthRev = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM revenus WHERE user_id = ? AND date_revenu BETWEEN ? AND ?");
    $stmtMonthRev->execute([$userId, $firstDayMonth, $lastDayMonth]);
    $revenusMonth = (float)$stmtMonthRev->fetch()['total'];

    // Épargne / Reste du mois en cours
    $soldeMonth = $revenusMonth - $depensesMonth;

    return [
        'devise' => $devise,
        'argent_depart' => $argentDepart,
        'total_revenus' => $totalRevenus,
        'total_depenses' => $totalDepenses,
        'solde_disponible' => $soldeDisponible,
        'depenses_today' => $depensesToday,
        'nb_depenses_today' => $nbDepensesToday,
        'depenses_week' => $depensesWeek,
        'nb_depenses_week' => $nbDepensesWeek,
        'depenses_month' => $depensesMonth,
        'revenus_month' => $revenusMonth,
        'solde_month' => $soldeMonth,
        'nb_depenses_month' => $nbDepensesMonth,
    ];
}

/**
 * Récupère les alertes de budget pour le mois en cours
 */
function get_user_budget_alerts(int $userId): array {
    $db = getPDO();
    $currentMonth = (int)date('n');
    $currentYear = (int)date('Y');
    $firstDayMonth = date('Y-m-01');
    $lastDayMonth = date('Y-m-t');

    // Récupère les budgets fixés pour le mois en cours
    $stmt = $db->prepare("
        SELECT b.id, b.montant as budget_montant, b.categorie_id,
               c.nom as categorie_nom, c.icone as categorie_icone, c.couleur as categorie_couleur,
               COALESCE((
                   SELECT SUM(d.montant) 
                   FROM depenses d 
                   WHERE d.user_id = b.user_id 
                     AND d.categorie_id = b.categorie_id 
                     AND d.date_depense BETWEEN ? AND ?
               ), 0) as total_depense
        FROM budgets b
        JOIN categories c ON b.categorie_id = c.id
        WHERE b.user_id = ? AND b.mois = ? AND b.annee = ?
        ORDER BY b.montant DESC
    ");
    $stmt->execute([$firstDayMonth, $lastDayMonth, $userId, $currentMonth, $currentYear]);
    $budgets = $stmt->fetchAll();

    $alerts = [];
    foreach ($budgets as $b) {
        $budget = (float)$b['budget_montant'];
        $depense = (float)$b['total_depense'];
        $pourcentage = $budget > 0 ? round(($depense / $budget) * 100, 1) : 0;
        $reste = $budget - $depense;

        $status = 'normal'; // normal, warning, danger
        if ($depense > $budget) {
            $status = 'danger'; // Dépassement
        } elseif ($pourcentage >= 85) {
            $status = 'warning'; // 85% à 100%
        }

        $alerts[] = [
            'categorie_id' => $b['categorie_id'],
            'categorie_nom' => $b['categorie_nom'],
            'categorie_icone' => $b['categorie_icone'],
            'categorie_couleur' => $b['categorie_couleur'],
            'budget' => $budget,
            'depense' => $depense,
            'reste' => $reste,
            'pourcentage' => $pourcentage,
            'status' => $status
        ];
    }

    return $alerts;
}

/**
 * Analyse et génère des conseils financiers intelligents pour le tableau de bord
 */
function get_smart_insights(int $userId): array {
    $db = getPDO();
    $insights = [];

    // Utilisateur
    $stmtUser = $db->prepare("SELECT devise FROM users WHERE id = ?");
    $stmtUser->execute([$userId]);
    $devise = $stmtUser->fetch()['devise'] ?? 'FCFA';

    // 1. Dépenses mois en cours vs mois précédent
    $firstDayThisMonth = date('Y-m-01');
    $lastDayThisMonth = date('Y-m-t');
    $firstDayPrevMonth = date('Y-m-01', strtotime('-1 month'));
    $lastDayPrevMonth = date('Y-m-t', strtotime('-1 month'));

    $stmtThis = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE user_id = ? AND date_depense BETWEEN ? AND ?");
    $stmtThis->execute([$userId, $firstDayThisMonth, $lastDayThisMonth]);
    $thisMonthSpent = (float)$stmtThis->fetch()['total'];

    $stmtPrev = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM depenses WHERE user_id = ? AND date_depense BETWEEN ? AND ?");
    $stmtPrev->execute([$userId, $firstDayPrevMonth, $lastDayPrevMonth]);
    $prevMonthSpent = (float)$stmtPrev->fetch()['total'];

    if ($prevMonthSpent > 0 && $thisMonthSpent > 0) {
        $diffPct = round((($thisMonthSpent - $prevMonthSpent) / $prevMonthSpent) * 100);
        if ($diffPct < 0) {
            $insights[] = [
                'type' => 'success',
                'icone' => 'bi-graph-down-arrow',
                'titre' => 'Excellente maîtrise des dépenses',
                'texte' => 'Vous avez dépensé ' . abs($diffPct) . '% de moins ce mois-ci par rapport au mois dernier. Continuez ainsi !'
            ];
        } elseif ($diffPct > 20) {
            $insights[] = [
                'type' => 'warning',
                'icone' => 'bi-exclamation-circle',
                'titre' => 'Augmentation des dépenses',
                'texte' => 'Vos dépenses ont augmenté de ' . $diffPct . '% par rapport au mois précédent (' . format_money($thisMonthSpent, $devise) . ' vs ' . format_money($prevMonthSpent, $devise) . ').'
            ];
        }
    }

    // 2. Taux d'épargne du mois
    $stmtRev = $db->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM revenus WHERE user_id = ? AND date_revenu BETWEEN ? AND ?");
    $stmtRev->execute([$userId, $firstDayThisMonth, $lastDayThisMonth]);
    $thisMonthIncome = (float)$stmtRev->fetch()['total'];

    if ($thisMonthIncome > 0) {
        $solde = $thisMonthIncome - $thisMonthSpent;
        $taux = round(($solde / $thisMonthIncome) * 100);
        if ($taux >= 20) {
            $insights[] = [
                'type' => 'success',
                'icone' => 'bi-piggy-bank',
                'titre' => 'Bel effort d\'épargne',
                'texte' => 'Bravo ! Vous conservez ' . $taux . '% de vos revenus ce mois-ci (' . format_money($solde, $devise) . ' d\'épargne).'
            ];
        } elseif ($solde < 0) {
            $insights[] = [
                'type' => 'danger',
                'icone' => 'bi-exclamation-triangle-fill',
                'titre' => 'Mois déficitaire',
                'texte' => 'Vos dépenses dépassent vos revenus de ' . format_money(abs($solde), $devise) . ' ce mois-ci. Pensez à freiner les sorties non indispensables.'
            ];
        }
    }

    // 3. Catégorie numéro 1
    $stmtTopCat = $db->prepare("
        SELECT c.nom, c.icone, SUM(d.montant) as total 
        FROM depenses d 
        JOIN categories c ON d.categorie_id = c.id 
        WHERE d.user_id = ? AND d.date_depense BETWEEN ? AND ? 
        GROUP BY c.id, c.nom, c.icone 
        ORDER BY total DESC 
        LIMIT 1
    ");
    $stmtTopCat->execute([$userId, $firstDayThisMonth, $lastDayThisMonth]);
    $topCat = $stmtTopCat->fetch();

    if ($topCat && $thisMonthSpent > 0) {
        $catPct = round(($topCat['total'] / $thisMonthSpent) * 100);
        if ($catPct >= 35) {
            $insights[] = [
                'type' => 'info',
                'icone' => 'bi-pie-chart-fill',
                'titre' => 'Poste de dépense principal',
                'texte' => 'La catégorie ' . $topCat['icone'] . ' ' . $topCat['nom'] . ' représente ' . $catPct . '% de toutes vos dépenses ce mois-ci (' . format_money($topCat['total'], $devise) . ').'
            ];
        }
    }

    // Conseil par défaut si peu de données
    if (empty($insights)) {
        $insights[] = [
            'type' => 'info',
            'icone' => 'bi-lightbulb-fill',
            'titre' => 'Conseil Gestion',
            'texte' => 'Pensez à fixer des budgets mensuels par catégorie pour être averti avant de trop dépenser.'
        ];
    }

    return $insights;
}

