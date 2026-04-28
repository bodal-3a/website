<?php
/**
 * ============================================================
 * Page : Dashboard Utilisateur
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$userId = currentUserId();
$user   = currentUser();
$stats  = getUserStats($userId);

// Dernières réservations
$recentBookings = dbFetchAll(
    "SELECT b.*, s.model AS scooter_model, s.code AS scooter_code
     FROM bookings b
     JOIN scooters s ON b.scooter_id = s.id
     WHERE b.user_id = :uid
     ORDER BY b.created_at DESC
     LIMIT 5",
    [':uid' => $userId]
);

// Trottinettes disponibles (aperçu)
$availableScooters = dbFetchAll(
    "SELECT * FROM scooters WHERE status = 'available' ORDER BY RAND() LIMIT 3"
);

// Réservation active en cours
$activeBooking = dbFetchOne(
    "SELECT b.*, s.model AS scooter_model, s.code, s.location
     FROM bookings b
     JOIN scooters s ON b.scooter_id = s.id
     WHERE b.user_id = :uid AND b.status = 'active'
     LIMIT 1",
    [':uid' => $userId]
);

$pageTitle  = 'Mon Tableau de Bord';
$activePage = 'dashboard';
$extraJs    = [];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ── HERO ──────────────────────────────────────────────────── -->
<div class="page-hero" style="margin-bottom:0;padding:var(--gap-lg) 0">
    <div class="container">
        <h1>Bonjour, <?= e(explode(' ', $user['name'])[0]) ?> 👋</h1>
        <p>Bienvenue sur votre espace personnel. Gérez vos locations en toute simplicité.</p>
    </div>
</div>

<div class="container" style="padding-top:var(--gap-lg)">

    <!-- ── Réservation active ──────────────────────────────── -->
    <?php if ($activeBooking): ?>
    <div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:var(--radius-md);padding:var(--gap-md);color:#fff;margin-bottom:var(--gap-lg);display:flex;align-items:center;gap:var(--gap-md);flex-wrap:wrap;box-shadow:var(--shadow-md)">
        <div style="font-size:3rem">🛴</div>
        <div style="flex:1;min-width:0">
            <div style="font-size:.8rem;opacity:.8;font-weight:600;text-transform:uppercase;letter-spacing:.06em">Location en cours</div>
            <div style="font-size:1.2rem;font-weight:800;margin:4px 0"><?= e($activeBooking['scooter_model']) ?> – <?= e($activeBooking['code']) ?></div>
            <div style="font-size:.875rem;opacity:.85">📍 <?= e($activeBooking['location']) ?> &nbsp;|&nbsp; Démarré le <?= formatDate($activeBooking['start_time']) ?></div>
        </div>
        <a href="<?= APP_URL ?>/pages/my-rentals.php" class="btn" style="background:rgba(255,255,255,.2);color:#fff;border-color:rgba(255,255,255,.4);flex-shrink:0">
            Voir les détails →
        </a>
    </div>
    <?php endif; ?>

    <!-- ── Statistiques rapides ───────────────────────────── -->
    <div class="stats-grid" style="margin-bottom:var(--gap-lg)">
        <div class="stat-card">
            <div class="stat-icon">📋</div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['total_bookings'] ?></div>
                <div class="stat-label">Total locations</div>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon">🔄</div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['active_bookings'] ?></div>
                <div class="stat-label">En cours</div>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon">💶</div>
            <div class="stat-info">
                <div class="stat-value"><?= formatPrice($stats['total_spent']) ?></div>
                <div class="stat-label">Total dépensé</div>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">⭐</div>
            <div class="stat-info">
                <div class="stat-value"><?= $user['is_active'] ? 'Actif' : 'Inactif' ?></div>
                <div class="stat-label">Statut du compte</div>
            </div>
        </div>
    </div>

    <!-- ── Grille principale ──────────────────────────────── -->
    <div style="display:grid;grid-template-columns:1fr 380px;gap:var(--gap-md);align-items:start">

        <!-- Dernières locations -->
        <div>
            <div class="d-flex justify-between align-center mb-2">
                <h2 class="section-title" style="margin:0">📋 Dernières locations</h2>
                <a href="<?= APP_URL ?>/pages/my-rentals.php" class="btn btn-outline btn-sm">Voir tout</a>
            </div>

            <?php if (empty($recentBookings)): ?>
                <div class="card">
                    <div class="empty-state">
                        <span class="empty-state-icon">🛴</span>
                        <h3>Aucune location pour l'instant</h3>
                        <p>Réservez votre première trottinette dès maintenant !</p>
                        <a href="<?= APP_URL ?>/pages/scooters.php" class="btn btn-primary">Parcourir les trottinettes</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Trottinette</th>
                                <th>Date</th>
                                <th>Durée</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentBookings as $b): ?>
                            <tr>
                                <td class="text-muted">#<?= $b['id'] ?></td>
                                <td>
                                    <strong><?= e($b['scooter_model']) ?></strong>
                                    <br><small class="text-muted"><?= e($b['scooter_code']) ?></small>
                                </td>
                                <td style="white-space:nowrap"><?= formatDate($b['created_at'], 'd/m/Y') ?></td>
                                <td><?= $b['duration_value'] ?> <?= $b['duration_type'] === 'hour' ? 'h' : 'jour(s)' ?></td>
                                <td class="fw-bold text-primary"><?= formatPrice($b['total_price']) ?></td>
                                <td><span class="badge <?= bookingStatusClass($b['status']) ?>"><?= bookingStatusLabel($b['status']) ?></span></td>
                                <td>
                                    <a href="<?= APP_URL ?>/pages/invoice.php?id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm" title="Facture">🧾</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar : Trottinettes disponibles + Actions rapides -->
        <div style="display:flex;flex-direction:column;gap:var(--gap-md)">

            <!-- Actions rapides -->
            <div class="card">
                <div class="card-header"><span class="card-title">⚡ Actions rapides</span></div>
                <div class="card-body" style="display:grid;gap:var(--gap-sm)">
                    <a href="<?= APP_URL ?>/pages/scooters.php" class="btn btn-primary btn-full">🛴 Réserver une trottinette</a>
                    <a href="<?= APP_URL ?>/pages/my-rentals.php" class="btn btn-outline btn-full">📋 Mes locations</a>
                    <a href="<?= APP_URL ?>/pages/profile.php" class="btn btn-secondary btn-full">👤 Mon profil</a>
                </div>
            </div>

            <!-- Trottinettes dispo -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title">✅ Disponibles maintenant</span>
                    <a href="<?= APP_URL ?>/pages/scooters.php" style="font-size:.8rem;color:var(--primary)">Voir tout →</a>
                </div>
                <div class="card-body" style="display:grid;gap:var(--gap-sm);padding:var(--gap)">
                <?php foreach ($availableScooters as $sc): ?>
                    <div style="display:flex;align-items:center;gap:var(--gap-sm);padding:var(--gap-sm) var(--gap);background:var(--gray-50);border-radius:var(--radius);border:1px solid var(--border)">
                        <span style="font-size:1.6rem">🛴</span>
                        <div style="flex:1;min-width:0">
                            <div style="font-weight:600;font-size:.875rem"><?= e($sc['model']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted)">📍 <?= e($sc['location']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted)"><?= batteryIcon($sc['battery_level']) ?></div>
                        </div>
                        <div style="text-align:right;flex-shrink:0">
                            <div class="fw-bold text-primary" style="font-size:.9rem"><?= formatPrice($sc['price_hour']) ?>/h</div>
                            <a href="<?= APP_URL ?>/pages/booking.php?id=<?= $sc['id'] ?>" class="btn btn-primary btn-sm" style="margin-top:4px">Louer</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div><!-- /grille -->
</div><!-- /container -->

<?php
$extraJs = [];
require_once __DIR__ . '/../includes/footer.php';
?>
