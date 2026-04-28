<?php
/**
 * ============================================================
 * Page : Historique des locations utilisateur
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$userId = currentUserId();

// Filtre statut
$filterStatus = sanitize($_GET['status'] ?? 'all');
$where  = 'b.user_id = :uid';
$params = [':uid' => $userId];
if ($filterStatus && $filterStatus !== 'all') {
    $where .= ' AND b.status = :status';
    $params[':status'] = $filterStatus;
}

// Pagination simple
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;
$total   = (int) dbFetchColumn("SELECT COUNT(*) FROM bookings b WHERE $where", $params);
$pages   = (int) ceil($total / $perPage);

$bookings = dbFetchAll(
    "SELECT b.*, s.model AS scooter_model, s.code AS scooter_code, s.location,
            p.transaction_id, p.status AS payment_status
     FROM bookings b
     JOIN scooters  s ON b.scooter_id = s.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE $where
     ORDER BY b.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$stats = getUserStats($userId);

$pageTitle  = 'Mes Locations';
$activePage = 'rentals';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero" style="padding:var(--gap-lg) 0">
    <div class="container">
        <h1>📋 Mes Locations</h1>
        <p>Consultez l'historique complet de vos réservations et téléchargez vos factures.</p>
    </div>
</div>

<div class="container">

    <!-- Stats rapides -->
    <div class="stats-grid" style="margin-bottom:var(--gap-lg)">
        <div class="stat-card">
            <div class="stat-icon">📋</div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['total_bookings'] ?></div>
                <div class="stat-label">Total réservations</div>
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
    </div>

    <!-- Filtres -->
    <div class="filter-bar" style="margin-bottom:var(--gap-md)">
        <div class="filter-chips">
            <?php foreach ([
                'all'       => 'Toutes',
                'active'    => '🔄 En cours',
                'completed' => '✅ Terminées',
                'pending'   => '⏳ En attente',
                'cancelled' => '❌ Annulées',
            ] as $val => $label): ?>
                <a href="?status=<?= $val ?>"
                   class="filter-chip <?= $filterStatus === $val || ($filterStatus === 'all' && $val === 'all') ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div style="margin-left:auto;font-size:.875rem;color:var(--text-muted)"><?= $total ?> résultat(s)</div>
    </div>

    <!-- Tableau -->
    <?php if (empty($bookings)): ?>
        <div class="empty-state">
            <span class="empty-state-icon">📋</span>
            <h3>Aucune location trouvée</h3>
            <p>Vous n'avez pas encore effectué de réservation avec ce filtre.</p>
            <a href="<?= APP_URL ?>/pages/scooters.php" class="btn btn-primary">🛴 Parcourir les trottinettes</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper" style="margin-bottom:var(--gap-md)">
            <table class="table">
                <thead>
                    <tr>
                        <th>Réf.</th>
                        <th>Trottinette</th>
                        <th>Localisation</th>
                        <th>Date début</th>
                        <th>Durée</th>
                        <th>Montant</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td>
                            <strong>#<?= $b['id'] ?></strong>
                            <?php if ($b['transaction_id']): ?>
                                <br><small class="text-muted" title="Transaction ID"><?= e(substr($b['transaction_id'], 0, 18)) ?>…</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <span style="font-size:1.4rem">🛴</span>
                                <div>
                                    <strong><?= e($b['scooter_model']) ?></strong>
                                    <br><small class="text-muted"><?= e($b['scooter_code']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:.85rem">📍 <?= e($b['location']) ?></td>
                        <td style="white-space:nowrap;font-size:.85rem"><?= formatDate($b['start_time']) ?></td>
                        <td>
                            <strong><?= $b['duration_value'] ?></strong>
                            <span class="text-muted"> <?= $b['duration_type'] === 'hour' ? 'heure(s)' : 'jour(s)' ?></span>
                        </td>
                        <td>
                            <strong class="text-primary"><?= formatPrice($b['total_price']) ?></strong>
                        </td>
                        <td>
                            <span title="Mode de paiement">
                                <?= $b['payment_method'] === 'card' ? '💳 Carte' : '💵 Espèces' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= bookingStatusClass($b['status']) ?>">
                                <?= bookingStatusLabel($b['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="<?= APP_URL ?>/pages/invoice.php?id=<?= $b['id'] ?>"
                                   class="btn btn-outline btn-sm" title="Voir facture" target="_blank">
                                    🧾 Facture
                                </a>
                                <?php if ($b['status'] === 'active'): ?>
                                    <a href="<?= APP_URL ?>/pages/return-scooter.php?id=<?= $b['id'] ?>"
                                       class="btn btn-success btn-sm"
                                       data-confirm="Confirmer le retour de la trottinette ?">
                                        ✅ Retourner
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?status=<?= $filterStatus ?>&page=<?= $page-1 ?>" class="page-btn">‹ Préc.</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="?status=<?= $filterStatus ?>&page=<?= $i ?>"
                       class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a href="?status=<?= $filterStatus ?>&page=<?= $page+1 ?>" class="page-btn">Suiv. ›</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
