<?php
/**
 * Page d'accueil officielle - MonBudget
 * Design Épuré "Fintech Pro" avec Palette Harmonisée
 */
require_once __DIR__ . '/includes/auth.php';

$isLogged = is_logged_in();
$user = $isLogged ? current_user() : null;
$pageTitle = 'Maîtrisez votre argent au quotidien';
require __DIR__ . '/includes/head.php';
?>
<body class="landing">

<!-- Navigation -->
<nav class="navbar navbar-expand-lg l-nav py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 me-4" href="index.php">
            <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
            <span class="brand-name on-light">Mon<em>Budget</em></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Menu">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div class="collapse navbar-collapse" id="landingNav">
            <ul class="navbar-nav me-auto gap-lg-1 mt-3 mt-lg-0">
                <li class="nav-item"><a class="nav-link" href="#pourquoi">Pourquoi</a></li>
                <li class="nav-item"><a class="nav-link" href="#comment">Comment ça marche</a></li>
                <li class="nav-item"><a class="nav-link" href="#fonctionnalites">Fonctionnalités</a></li>
                <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <button type="button" class="icon-btn" onclick="toggleDarkMode()" aria-label="Changer de thème"><i class="bi bi-moon-stars dark-mode-icon"></i></button>
                <?php if ($isLogged): ?>
                    <a href="dashboard.php" class="btn btn-primary"><i class="bi bi-grid-1x2 me-1"></i>Mon tableau de bord</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-light">Connexion</a>
                    <a href="register.php" class="btn btn-primary">Commencer gratuitement</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Hero -->
<header class="hero">
    <div class="container">
        <?php render_flash(); ?>
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-pill"><b>NOUVEAU</b> Budgets, objectifs d'épargne & bilan PDF</div>
                <h1 class="mb-4">Sachez <em>exactement</em> où va <span class="underline">chaque franc</span>.</h1>
                <p class="lead mb-4">
                    Le café, le taxi, le crédit téléphone… Ces petites dépenses vident le porte-monnaie sans prévenir.
                    MonBudget vous permet de les noter en <strong>3 secondes</strong> et d'afficher votre solde réel, à tout moment.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= $isLogged ? 'dashboard.php' : 'register.php' ?>" class="btn btn-primary btn-lg">
                        <?= $isLogged ? 'Ouvrir mon tableau de bord' : 'Créer mon compte gratuit' ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <?php if (!$isLogged): ?>
                        <a href="login.php" class="btn btn-outline-secondary btn-lg">J'ai déjà un compte</a>
                    <?php endif; ?>
                </div>
                <div class="hero-proof">
                    <span><i class="bi bi-check-circle-fill"></i>100 % gratuit</span>
                    <span><i class="bi bi-phone"></i>Pensé pour le mobile</span>
                    <span><i class="bi bi-currency-exchange"></i>FCFA, €, $ et plus</span>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="mock" aria-hidden="true">
                    <div class="wallet-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="label">Solde disponible</div>
                            <span class="chip"><i class="bi bi-wallet2"></i>À jour</span>
                        </div>
                        <div class="balance">91 500<span class="cur">FCFA</span></div>
                        <div class="sub">Vous avez mis de côté <strong class="text-white">23 000 FCFA</strong> ce mois-ci.</div>
                        <div class="wallet-meter">
                            <div class="track"><div class="fill" style="width: 62%"></div></div>
                            <div class="legend"><span>62 % des revenus dépensés</span><span>18 opérations</span></div>
                        </div>
                    </div>
                    <div class="mock-ledger">
                        <div class="ledger-row">
                            <span class="ledger-ico" style="background:#E3A21A22">🍛<span class="dir out"><i class="bi bi-arrow-down"></i></span></span>
                            <div class="ledger-main"><div class="t">Déjeuner au maquis</div><div class="m"><span>Alimentation</span><span>Aujourd'hui</span></div></div>
                            <div class="ledger-amt"><span class="a out">−2 000 FCFA</span></div>
                        </div>
                        <div class="ledger-row">
                            <span class="ledger-ico" style="background:#2F5D8A22">🚕<span class="dir out"><i class="bi bi-arrow-down"></i></span></span>
                            <div class="ledger-main"><div class="t">Taxi-moto</div><div class="m"><span>Transport</span><span>Aujourd'hui</span></div></div>
                            <div class="ledger-amt"><span class="a out">−500 FCFA</span></div>
                        </div>
                        <div class="ledger-row">
                            <span class="ledger-ico" style="background:#1D865522">💼<span class="dir in"><i class="bi bi-arrow-up"></i></span></span>
                            <div class="ledger-main"><div class="t">Salaire du mois</div><div class="m"><span>Salaire</span><span>Hier</span></div></div>
                            <div class="ledger-amt"><span class="a in">+100 000 FCFA</span></div>
                        </div>
                    </div>
                    <div class="mock-float">
                        <div class="ttl"><i class="bi bi-lightning-charge-fill"></i>Dépense rapide</div>
                        <div class="amt">−1 000 FCFA</div>
                        <small class="text-muted">📱 Crédit téléphone · enregistré</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Pourquoi -->
<section class="l-section alt" id="pourquoi">
    <div class="container">
        <div class="l-head">
            <div class="eyebrow">Le constat</div>
            <h2>Le problème n'est pas de gagner trop peu, c'est de <em>ne pas voir</em> où ça part.</h2>
            <p>La plupart d'entre nous ne manquent pas de volonté. Il nous manque un outil assez simple pour suivre nos sorties d'argent, tous les jours.</p>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="leak-card">
                    <div class="n">500</div>
                    <h5>Les fuites invisibles</h5>
                    <p>Un café, un taxi, un repas imprévu. Pris un par un, ce n'est rien. Additionnés sur un mois, c'est une vraie somme.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="leak-card">
                    <div class="n">le 15</div>
                    <h5>L'angoisse du milieu de mois</h5>
                    <p>La moitié du mois est passée et l'argent a déjà fondu, sans qu'on sache comment. Difficile d'épargner sans une vision claire.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="leak-card">
                    <div class="n">3 jours</div>
                    <h5>Des outils trop lourds</h5>
                    <p>Le carnet reste à la maison, le tableau Excel demande trop d'efforts. On abandonne au bout de quelques jours.</p>
                </div>
            </div>
        </div>
        <div class="solution-band">
            <span class="ico"><i class="bi bi-lightbulb-fill"></i></span>
            <div class="flex-grow-1">
                <h5 class="mb-1">Notre réponse : aussi simple qu'envoyer un message.</h5>
                <p class="mb-0 text-muted">Un montant, une catégorie, c'est enregistré. Le solde se met à jour, les budgets surveillent, les graphiques racontent le reste.</p>
            </div>
        </div>
    </div>
</section>

<!-- Comment -->
<section class="l-section" id="comment">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <div class="l-head mb-4">
                    <div class="eyebrow">Comment ça marche</div>
                    <h2>Trois gestes pour reprendre la <em>main</em>.</h2>
                </div>
                <div class="step">
                    <span class="num">1</span>
                    <h5>Posez votre point de départ</h5>
                    <p>Indiquez l'argent dont vous disposez, puis ajoutez vos rentrées : salaire, activité, tontine, primes…</p>
                </div>
                <div class="step">
                    <span class="num">2</span>
                    <h5>Notez chaque dépense en 3 secondes</h5>
                    <p>Le bouton <strong>Dépense rapide</strong> est toujours à portée de main (au clavier aussi : touche <kbd>D</kbd>).</p>
                </div>
                <div class="step">
                    <span class="num">3</span>
                    <h5>Laissez les chiffres vous guider</h5>
                    <p>Le solde baisse en direct, les budgets vous alertent avant l'excès et le bilan du mois vous montre vos habitudes.</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="quick-demo" aria-hidden="true">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="eyebrow mb-0" style="color: var(--warn)">En 3 secondes</div>
                            <h4 class="font-display mb-0">Dépense rapide</h4>
                        </div>
                        <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
                    </div>
                    <div class="field"><small>Montant</small><div class="val big">2 000 <span class="fs-6 text-muted">FCFA</span></div></div>
                    <div class="field">
                        <small class="mb-2">Catégorie</small>
                        <div class="cats"><span class="on">🍛 Alimentation</span><span>🚕 Transport</span><span>📱 Communication</span><span>🏠 Logement</span><span>🛍️ Shopping</span></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><div class="field mb-0"><small>Paiement</small><div class="val">📱 Mobile Money</div></div></div>
                        <div class="col-6"><div class="field mb-0"><small>Date</small><div class="val">Aujourd'hui</div></div></div>
                    </div>
                    <div class="btn btn-warning w-100 mt-3 pe-none"><i class="bi bi-check2 me-1"></i>Enregistrer</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Fonctionnalités -->
<section class="l-section alt" id="fonctionnalites">
    <div class="container">
        <div class="l-head center">
            <div class="eyebrow">Tout est inclus</div>
            <h2>Une boîte à outils <em>complète</em>, sans la complexité.</h2>
            <p>Chaque fonctionnalité répond à une question simple : combien me reste-t-il, où part mon argent, et comment faire mieux ?</p>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--primary-soft); color: var(--primary)"><i class="bi bi-wallet2"></i></span>
                    <h5>Solde en temps réel</h5><p>Votre argent disponible, recalculé à chaque mouvement. Plus de calcul de tête.</p></div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--gold-soft); color: var(--warn)"><i class="bi bi-lightning-charge-fill"></i></span>
                    <h5>Dépense rapide</h5><p>Une fenêtre accessible depuis toutes les pages pour noter un achat sur le vif.</p></div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--expense-soft); color: var(--expense)"><i class="bi bi-bullseye"></i></span>
                    <h5>Budgets & alertes</h5><p>Un plafond par catégorie, et une alerte dès que vous approchez de la limite.</p></div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--savings-soft); color: var(--savings)"><i class="bi bi-piggy-bank"></i></span>
                    <h5>Objectifs d'épargne</h5><p>Un projet, un montant cible : suivez votre progression jusqu'à l'objectif.</p></div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--income-soft); color: var(--income)"><i class="bi bi-arrow-repeat"></i></span>
                    <h5>Dépenses récurrentes</h5><p>Loyer, abonnements, factures : enregistrez-les une fois, retrouvez-les chaque mois.</p></div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature"><span class="ico" style="background: var(--surface-3); color: var(--text-2)"><i class="bi bi-file-earmark-bar-graph"></i></span>
                    <h5>Rapports, CSV & PDF</h5><p>Graphiques par catégorie, historique filtrable, export Excel et bilan mensuel imprimable.</p></div>
            </div>
            <div class="col-12">
                <div class="feature is-wide">
                    <span class="ico flex-shrink-0" style="background: rgba(255,255,255,.08); color: var(--gold)"><i class="bi bi-shield-lock-fill"></i></span>
                    <div>
                        <h5>Vos finances restent les vôtres</h5>
                        <p>Mots de passe chiffrés (bcrypt), requêtes sécurisées et comptes strictement isolés : personne d'autre ne voit vos chiffres.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="l-section" id="faq">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="l-head">
                    <div class="eyebrow">Questions fréquentes</div>
                    <h2>Avant de <em>commencer</em>.</h2>
                    <p>Tout ce qu'il faut savoir pour se lancer sereinement.</p>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="accordion faq" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header m-0">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#q1" aria-expanded="true" aria-controls="q1">L'application est-elle vraiment gratuite ?</button>
                        </h3>
                        <div id="q1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body"><strong>Oui, entièrement.</strong> Dépenses illimitées, budgets, objectifs, graphiques, export CSV et bilan PDF : tout est inclus.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header m-0">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q2" aria-expanded="false" aria-controls="q2">Mes données sont-elles privées ?</button>
                        </h3>
                        <div id="q2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body"><strong>Absolument.</strong> Chaque compte est isolé et votre mot de passe est haché de façon irréversible avec bcrypt.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header m-0">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q3" aria-expanded="false" aria-controls="q3">Puis-je choisir ma devise ?</button>
                        </h3>
                        <div id="q3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body"><strong>Oui.</strong> FCFA, euro, dollar, dollar canadien, dirham, dinar, franc guinéen… à l'inscription ou plus tard depuis votre profil.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header m-0">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#q4" aria-expanded="false" aria-controls="q4">Ça marche sur mon téléphone ?</button>
                        </h3>
                        <div id="q4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body"><strong>Oui.</strong> L'interface s'adapte à l'écran et le bouton de dépense rapide reste toujours sous votre pouce.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Appel à l'action -->
<section class="pb-5">
    <div class="container">
        <div class="cta">
            <div class="eyebrow justify-content-center" style="color: var(--gold)">Commencez aujourd'hui</div>
            <h2 class="mb-3">Votre prochain franc mérite d'être <em>suivi</em>.</h2>
            <p class="mb-4 mx-auto" style="max-width: 520px">Créez votre compte en une minute et notez votre première dépense dans la foulée.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= $isLogged ? 'dashboard.php' : 'register.php' ?>" class="btn btn-warning btn-lg"><?= $isLogged ? 'Aller au tableau de bord' : 'Créer mon compte gratuit' ?> <i class="bi bi-arrow-right ms-1"></i></a>
                <?php if (!$isLogged): ?><a href="login.php" class="btn btn-outline-light btn-lg">Se connecter</a><?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Pied de page -->
<footer class="l-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <a href="index.php" class="d-inline-flex align-items-center gap-2 mb-3">
                    <span class="brand-mark"><i class="bi bi-wallet2"></i></span>
                    <span class="brand-name on-light">Mon<em>Budget</em></span>
                </a>
                <p class="text-muted small mb-0" style="max-width: 340px">Le carnet de comptes personnel pour suivre vos dépenses, tenir vos budgets et bâtir votre épargne.</p>
            </div>
            <div class="col-6 col-lg-3 offset-lg-1">
                <h6>Découvrir</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="#pourquoi">Pourquoi MonBudget</a></li>
                    <li><a href="#comment">Comment ça marche</a></li>
                    <li><a href="#fonctionnalites">Fonctionnalités</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Espace membre</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="login.php">Se connecter</a></li>
                    <li><a href="register.php">Créer un compte</a></li>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                </ul>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between gap-2 mt-5 pt-4 border-top small text-muted">
            <span>© <?= date('Y') ?> MonBudget</span>
            <span>Fait avec PHP & MySQL</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/app.js?v=3"></script>
</body>
</html>
