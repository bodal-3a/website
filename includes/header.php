<?php
/**
 * ScootBladi — Shared Header
 * Usage: include at top of every page
 * $pageTitle, $bodyClass can be set before including
 */
if (session_status() === PHP_SESSION_NONE) session_start();

$pageTitle = $pageTitle ?? 'ScootBladi — Electric Mobility';
$bodyClass = $bodyClass ?? '';
$basePath  = '/scooter-rental';

// User state
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$isAdmin    = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$userName   = $_SESSION['name'] ?? '';
$userRole   = $_SESSION['role'] ?? 'guest';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="ScootBladi — Location de trottinettes électriques à Berrechid, Maroc. Scooters pour enfants et adultes.">
  <meta name="keywords" content="trottinette électrique, location scooter, Berrechid, Maroc">
  <title><?= htmlspecialchars($pageTitle) ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Styles -->
  <link rel="stylesheet" href="<?= $basePath ?>/assets/css/style.css">

  <!-- Favicon SVG -->
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🛴</text></svg>">
</head>
<body class="<?= htmlspecialchars($bodyClass) ?>">

<!-- ============================
     NAVBAR
     ============================ -->
<nav class="navbar" id="mainNav">
  <div class="container nav-inner">
    <!-- Logo -->
    <a href="<?= $basePath ?>/" class="nav-logo">
      <img src="<?= $basePath ?>/assets/images/logo.png" alt="ScootBladi" onerror="this.style.display='none'">
      <span class="nav-logo-text">ScootBladi</span>
    </a>

    <!-- Desktop Links -->
    <div class="nav-links">
      <a href="<?= $basePath ?>/">Accueil</a>
      <a href="<?= $basePath ?>/scooters.php">Scooters</a>
      <?php if ($isLoggedIn): ?>
        <a href="<?= $basePath ?>/dashboard.php">Dashboard</a>
        <a href="<?= $basePath ?>/payments.php">Paiements</a>
        <a href="<?= $basePath ?>/documents.php">Documents</a>
        <a href="<?= $basePath ?>/favorites.php">Favoris</a>
        <?php if ($isAdmin): ?>
          <a href="<?= $basePath ?>/admin/dashboard.php" style="color: var(--green);">Admin</a>
        <?php endif; ?>
      <?php endif; ?>
      <a href="<?= $basePath ?>/contact.php">Contact</a>
    </div>

    <!-- Actions -->
    <div class="nav-actions">
      <?php if ($isLoggedIn): ?>
        <div style="display:flex;align-items:center;gap:12px;">
          <a href="<?= $basePath ?>/favorites.php" class="btn btn-ghost btn-sm" title="Favoris" style="padding:8px;font-size:18px;">❤️</a>
          <span style="font-size:0.85rem;color:var(--text-2);">Bonjour, <strong style="color:var(--text);"><?= htmlspecialchars($userName) ?></strong></span>
          <a href="<?= $basePath ?>/logout.php" class="btn btn-outline btn-sm">Déconnexion</a>
        </div>
      <?php else: ?>
        <a href="<?= $basePath ?>/login.php" class="btn btn-ghost btn-sm">Connexion</a>
        <a href="<?= $basePath ?>/register.php" class="btn btn-primary btn-sm">Commencer →</a>
      <?php endif; ?>
    </div>

    <!-- Hamburger -->
    <div class="nav-hamburger" id="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </div>
  </div>
</nav>

<!-- Mobile Nav -->
<div class="mobile-nav" id="mobileNav">
  <a href="<?= $basePath ?>/">🏠 Accueil</a>
  <a href="<?= $basePath ?>/scooters.php">🛴 Scooters</a>
  <?php if ($isLoggedIn): ?>
    <a href="<?= $basePath ?>/dashboard.php">📊 Dashboard</a>
    <a href="<?= $basePath ?>/favorites.php">❤️ Favoris</a>
    <a href="<?= $basePath ?>/payments.php">💳 Paiements</a>
    <?php if ($isAdmin): ?>
      <a href="<?= $basePath ?>/admin/dashboard.php">🔧 Admin</a>
    <?php endif; ?>
    <a href="<?= $basePath ?>/logout.php">🚪 Déconnexion</a>
  <?php else: ?>
    <a href="<?= $basePath ?>/login.php">🔐 Connexion</a>
    <a href="<?= $basePath ?>/register.php">✅ S'inscrire</a>
  <?php endif; ?>
  <a href="<?= $basePath ?>/contact.php">💬 Contact</a>
</div>
