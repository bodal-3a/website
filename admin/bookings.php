<?php
/**
 * ============================================================
 * Admin : Gestion des Réservations
 * ============================================================
 */
$pageTitle = 'Gestion des Réservations';
$adminPage = 'bookings';
require_once __DIR__ . '/layout.php';

// Filtre statut
$filterStatus = sanitize($_GET['status'] ?? 'all');
$where  = '1=1';
$params = [];
if ($filterStatus !== 'all') {
    $where .= ' AND b.status = :status';
    $params[':status'] = $filterStatus;
}

// Annuler une réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['_token'] ?? '')) {
    $bid = (int)$_POST['booking_id'];
    $act = sanitize($_POST['action'] ?? '');
    if ($act === 'cancel') {
        $bk = dbFetchOne('SELECT * FROM bookings WHERE id = :id', [':id' => $bid]);
        if ($bk && in_array($bk['status'], ['pending','active'])) {
            dbUpdate('bookings', ['status' => 'cancelled'], 'id = :id', [':id' => $bid]);
            if ($bk['status'] === 'active') {
                dbUpdate('scooters', ['status' => 'available'], 'id = :id', [':id' => $bk['scooter_id']]);
            }
            setFlash('success', '✅ Réservation annulée.');
        }
    }
    if ($act === 'complete') {
        $bk = dbFetchOne('SELECT * FROM bookings WHERE id = :id', [':id' => $bid]);
        if ($bk && $bk['status'] === 'active') {
            dbUpdate('bookings', ['status' => 'completed', 'end_time' => date('Y-m-d H:i:s')], 'id = :id', [':id' => $bid]);
            dbUpdate('scooters', ['status' => 'available'], 'id = :id', [':id' => $bk['scooter_id']]);
            setFlash('success', '✅ Réservation clôturée.');
        }
    }
    redirect('admin/bookings.php?status=' . $filterStatus);
}

// Pagination
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;
$total   = (int) dbFetchColumn("SELECT COUNT(*) FROM bookings b WHERE $where", $params);
$pages   = (int) ceil($total / $perPage);

$bookings = dbFetchAll(
    "SELECT b.*, u.name AS user_name, u.email AS user_email,
            s.model AS scooter_model, s.code AS scooter_code,
            p.transaction_id, p.status AS pay_status
     FROM bookings b
     JOIN users u    ON b.user_id    = u.id
     JOIN scooters s ON b.scooter_id = s.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE $where
     ORDER BY b.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$counts = [];
foreach (['all','pending','active','completed','cancelled'] as $st) {
    $counts[$st] = $st === 'all'
        ? dbCount('bookings')
        : dbCount('bookings', "status = '$st'");
}
?>

<div class="admin-page-header">
    <div>
        <div class="admin-page-title">📅 Reservations</div>
        <div class="admin-page-subtitle"><?= $total ?> réservation(s) trouvée(s)</div>
    </div>
</div>

<!-- Filtres -->
<div class="filter-bar" style="margin-bottom:var(--gap-md)">
    <div class="filter-chips">
        <?php foreach ([
            'all'       => 'Toutes',
            'active'    => '🔄 En cours',
            'pending'   => '⏳ En attente',
            'completed' => '✅ Terminées',
            'cancelled' => '❌ Annulées',
        ] as $val => $label): ?>
            <a href="?status=<?= $val ?>"
               class="filter-chip <?= $filterStatus === $val ? 'active' : '' ?>">
                <?= $label ?> (<?= $counts[$val] ?>)
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-wrapper" style="margin-bottom:var(--gap-md)">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Client</th>
                <th>Trottinette</th>
                <th>Début</th>
                <th>Durée</th>
                <th>Montant</th>
                <th>Paiement</th>
                <th>Transaction</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($bookings)): ?>
            <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted)">Aucune réservation trouvée</td></tr>
        <?php else: ?>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><strong>#<?= $b['id'] ?></strong></td>
                <td>
                    <strong><?= e($b['user_name']) ?></strong><br>
                    <small class="text-muted"><?= e($b['user_email']) ?></small>
                </td>
                <td>
                    🛴 <?= e($b['scooter_model']) ?><br>
                    <small class="text-muted"><?= e($b['scooter_code']) ?></small>
                </td>
                <td style="white-space:nowrap;font-size:.82rem"><?= formatDate($b['start_time']) ?></td>
                <td>
                    <strong><?= $b['duration_value'] ?></strong>
                    <?= $b['duration_type'] === 'hour' ? 'h' : 'j' ?>
                </td>
                <td class="fw-bold text-primary"><?= formatPrice($b['total_price']) ?></td>
                <td><?= $b['payment_method'] === 'card' ? '💳 Carte' : '💵 Espèces' ?></td>
                <td style="font-size:.75rem;color:var(--text-muted)">
                    <?= $b['transaction_id'] ? e(substr($b['transaction_id'], 0, 16)) . '…' : '–' ?>
                </td>
                <td><span class="badge <?= bookingStatusClass($b['status']) ?>"><?= bookingStatusLabel($b['status']) ?></span></td>
                <td>
                    <div class="actions">
                        <a href="<?= APP_URL ?>/pages/invoice.php?id=<?= $b['id'] ?>"
                           class="btn btn-ghost btn-sm" target="_blank" title="Facture + Contrat">🧾</a>
                        <?php if ($b['status'] === 'active'): ?>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <button class="btn btn-success btn-sm" title="Clôturer">✅</button>
                            </form>
                        <?php endif; ?>
                        <?php if (in_array($b['status'], ['pending','active'])): ?>
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Annuler la réservation #<?= $b['id'] ?> ?')">
                                <input type="hidden" name="_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <button class="btn btn-danger btn-sm" title="Annuler">❌</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?status=<?= $filterStatus ?>&page=<?= $page-1 ?>" class="page-btn">‹ Préc.</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
        <a href="?status=<?= $filterStatus ?>&page=<?= $i ?>"
           class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $pages): ?>
        <a href="?status=<?= $filterStatus ?>&page=<?= $page+1 ?>" class="page-btn">Suiv. ›</a>
    <?php endif; ?>
</div>
<?php endif; ?>

</main></div>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body></html>
