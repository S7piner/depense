<?php
/**
 * <head> commun à toutes les pages (app, admin, auth, accueil)
 * Variables attendues : $pageTitle (string), $assetBase ('' ou '../')
 */
$assetBase = $assetBase ?? '';
$pageTitle = $pageTitle ?? 'Gestionnaire Personnel de Dépenses';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0E2A20">
    <title><?= htmlspecialchars($pageTitle) ?> · MonBudget</title>

    <!-- Thème appliqué avant le rendu (évite le flash) -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('monbudget_theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='%230E2A20'/><path d='M18 42V22l14 12 14-12v20' fill='none' stroke='%23E3A21A' stroke-width='6' stroke-linecap='round' stroke-linejoin='round'/></svg>">

    <!-- Typographies : Fraunces (titres & montants) + Manrope (interface) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $assetBase ?>css/style.css?v=4">
</head>
