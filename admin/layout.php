<?php
/**
 * ============================================================
 * Admin : Layout commun (sidebar)
 * Inclus dans chaque page admin – NE PAS appeler directement
 * ============================================================
 * Variables attendues dans le scope appelant :
 *   $adminPage (string) : identifiant de la page active
 *   $pageTitle (string) : titre de la page
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$adminPage = $adminPage ?? '';
$pageTitle = $pageTitle ?? 'Admin';
$stats     = getAdminStats();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Admin – <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛴</text></svg>">
    <?php if (!empty($extraCss)): foreach ($extraCss as $c): ?>
        <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/<?= e($c) ?>">
    <?php endforeach; endif; ?>
</head>
<body>

<!-- ── NAVBAR ADMIN ───────────────────────────────────────────── -->
<nav class="navbar" id="main-navbar">
    <div class="navbar-inner container" style="max-width:100%;padding:0 var(--gap-md)">
        <a href="<?= APP_URL ?>/admin/index.php" class="navbar-brand">
            <span class="brand-icon">🛴</span>
            <span class="brand-text">ScooterRent <strong>Pro</strong>
                <span style="font-size:.7rem;font-weight:700;background:var(--danger);color:#fff;padding:2px 8px;border-radius:var(--radius-full);margin-left:6px">ADMIN</span>
            </span>
        </a>

        <ul class="navbar-menu" style="margin-left:auto">
            <li><a href="<?= APP_URL ?>/pages/dashboard.php" class="nav-link">🙍 Vue utilisateur</a></li>
            <li class="nav-dropdown">
                <button class="nav-avatar" id="userDropdownBtn">
                    <span class="avatar-circle" style="background:linear-gradient(135deg,var(--danger),#e91e63)">A</span>
                    <span><?= e(explode(' ', currentUserName())[0]) ?></span>
                    <span class="dropdown-arrow">▾</span>
                </button>
                <ul class="dropdown-menu" id="userDropdown">
                    <li class="dropdown-header">Administrateur<br><strong><?= e(currentUserName()) ?></strong></li>
                    <li class="dropdown-divider"></li>
                    <li><a href="<?= APP_URL ?>/pages/profile.php">👤 Mon profil</a></li>
                    <li class="dropdown-divider"></li>
                    <li><a href="<?= APP_URL ?>/pages/logout.php" class="text-danger">🚪 Déconnexion</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>

<!-- Flash messages -->
<div class="flash-container" id="flashContainer">
    <?= renderFlash() ?>
</div>

<!-- ── LAYOUT ─────────────────────────────────────────────────── -->
<div class="admin-layout">

    <!-- ── SIDEBAR ─────────────────────────────────────────────── -->
    <aside class="admin-sidebar">
        <!-- Stats rapides -->
        <div class="sidebar-section" style="padding:var(--gap-sm) var(--gap-md) var(--gap)">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                <div style="background:rgba(255,255,255,.05);border-radius:var(--radius);padding:10px;text-align:center">
                    <div style="font-size:1.2rem;font-weight:800;color:#fff"><?= $stats['available'] ?></div>
                    <div style="font-size:.65rem;color:var(--gray-500);text-transform:uppercase">Dispo.</div>
                </div>
                <div style="background:rgba(255,255,255,.05);border-radius:var(--radius);padding:10px;text-align:center">
                    <div style="font-size:1.2rem;font-weight:800;color:#fff"><?= $stats['active_bookings'] ?></div>
                    <div style="font-size:.65rem;color:var(--gray-500);text-transform:uppercase">En cours</div>
                </div>
            </div>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-section-label">Menu principal</div>
            <a href="<?= APP_URL ?>/admin/index.php" class="sidebar-link <?= $adminPage === 'dashboard' ? 'active' : '' ?>">
                <span class="link-icon">📊</span> Dashboard
            </a>
            <a href="<?= APP_URL ?>/admin/scooters.php" class="sidebar-link <?= $adminPage === 'scooters' ? 'active' : '' ?>">
                <span class="link-icon">🛴</span> Trottinettes
                <span class="link-badge"><?= $stats['total_scooters'] ?></span>
            </a>
            <a href="<?= APP_URL ?>/admin/bookings.php" class="sidebar-link <?= $adminPage === 'bookings' ? 'active' : '' ?>">
                <span class="link-icon">📅</span> Réservations
                <span class="link-badge"><?= $stats['active_bookings'] ?></span>
            </a>
            <a href="<?= APP_URL ?>/admin/users.php" class="sidebar-link <?= $adminPage === 'users' ? 'active' : '' ?>">
                <span class="link-icon">👥</span> Utilisateurs
            </a>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-section-label">Analytique</div>
            <a href="<?= APP_URL ?>/admin/reports.php" class="sidebar-link <?= $adminPage === 'reports' ? 'active' : '' ?>">
                <span class="link-icon">📈</span> Rapports
            </a>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-section-label">Navigation</div>
            <a href="<?= APP_URL ?>/pages/scooters.php" class="sidebar-link" target="_blank">
                <span class="link-icon">🔗</span> Site public
            </a>
            <a href="<?= APP_URL ?>/pages/logout.php" class="sidebar-link" style="color:#ef4444">
                <span class="link-icon">🚪</span> Déconnexion
            </a>
        </div>

        <!-- Revenu mensuel -->
        <div style="padding:var(--gap-sm) var(--gap-md)">
            <div style="background:rgba(26,115,232,.15);border-radius:var(--radius);padding:var(--gap);border:1px solid rgba(26,115,232,.2)">
                <div style="font-size:.7rem;color:var(--gray-500);text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px">Revenu ce mois</div>
                <div style="font-size:1.3rem;font-weight:800;color:#1a73e8"><?= formatPrice($stats['monthly_revenue']) ?></div>
            </div>
        </div>
    </aside>

    <!-- ── CONTENU PRINCIPAL ──────────────────────────────────── -->
    <main class="admin-main">
