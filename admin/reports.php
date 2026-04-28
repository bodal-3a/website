<?php
/**
 * ============================================================
 * Admin : Rapports & Statistiques
 * ============================================================
 */
$pageTitle = 'Rapports & Statistiques';
$adminPage = 'reports';
require_once __DIR__ . '/layout.php';

$stats       = getAdminStats();
$revenueData = getMonthlyRevenueChart();
$statusData  = getScooterStatusChart();

// Top trottinettes les plus louées
$topScooters = dbFetchAll(
    "SELECT s.model, s.code, COUNT(b.id) AS nb_rentals, COALESCE(SUM(b.total_price),0) AS revenue
     FROM scooters s
     LEFT JOIN bookings b ON b.scooter_id = s.id AND b.status IN ('completed','active')
     GROUP BY s.id ORDER BY nb_rentals DESC LIMIT 5"
);

// Top clients
$topClients = dbFetchAll(
    "SELECT u.name, u.email, COUNT(b.id) AS nb_bookings, COALESCE(SUM(b.total_price),0) AS spent
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.id AND b.status IN ('completed','active')
     WHERE u.role = 'USER'
     GROUP BY u.id ORDER BY spent DESC LIMIT 5"
);

// Revenus par méthode de paiement
$paymentMix = dbFetchAll(
    "SELECT payment_method, COUNT(*) AS count, COALESCE(SUM(total_price),0) AS revenue
     FROM bookings WHERE status IN ('completed','active') GROUP BY payment_method"
);
?>

<div class="admin-page-header">
    <div>
        <div class="admin-page-title">📈 Rapports & Statistiques</div>
        <div class="admin-page-subtitle">Analyse complète de l'activité – généré le <?= date('d/m/Y à H:i') ?></div>
    </div>
    <button onclick="window.print()" class="btn btn-outline">🖨️ Imprimer le rapport</button>
</div>

<!-- KPIs -->
<div class="stats-grid" style="margin-bottom:var(--gap-lg)">
    <div class="stat-card success">
        <div class="stat-icon">💶</div>
        <div class="stat-info">
            <div class="stat-value"><?= formatPrice($stats['total_revenue']) ?></div>
            <div class="stat-label">Revenu total</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon">📅</div>
        <div class="stat-info">
            <div class="stat-value"><?= formatPrice($stats['monthly_revenue']) ?></div>
            <div class="stat-label">Ce mois-ci</div>
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon">📋</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_bookings'] ?></div>
            <div class="stat-label">Total réservations</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Clients inscrits</div>
        </div>
    </div>
</div>

<!-- Graphiques -->
<div class="charts-grid" style="margin-bottom:var(--gap-lg)">
    <div class="chart-card">
        <div class="chart-title">📈 Revenus mensuels (12 derniers mois)</div>
        <canvas id="revenueChart" height="120"></canvas>
    </div>
    <div class="chart-card">
        <div class="chart-title">💳 Revenus par mode de paiement</div>
        <canvas id="paymentChart" height="120"></canvas>
    </div>
</div>

<!-- Graphique statut + Top tables -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--gap-md);margin-bottom:var(--gap-lg)">
    <!-- Statuts trottinettes -->
    <div class="chart-card">
        <div class="chart-title">🛴 Répartition du parc</div>
        <canvas id="statusChart" height="160"></canvas>
    </div>

    <!-- Top trottinettes -->
    <div class="chart-card">
        <div class="chart-title">🏆 Top 5 trottinettes les plus louées</div>
        <table class="table" style="margin-top:var(--gap-sm)">
            <thead><tr><th>#</th><th>Modèle</th><th>Locations</th><th>Revenus</th></tr></thead>
            <tbody>
            <?php foreach ($topScooters as $i => $sc): ?>
                <tr>
                    <td><strong><?= $i+1 ?></strong></td>
                    <td>🛴 <?= e($sc['model']) ?> <small class="text-muted"><?= e($sc['code']) ?></small></td>
                    <td class="text-center"><strong><?= $sc['nb_rentals'] ?></strong></td>
                    <td class="text-primary fw-bold"><?= formatPrice($sc['revenue']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($topScooters)): ?>
                <tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-muted)">Pas encore de données</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Top clients -->
<div class="recent-section">
    <div class="recent-header">
        <span class="recent-title">⭐ Top 5 Meilleurs Clients</span>
    </div>
    <table class="table">
        <thead><tr><th>#</th><th>Client</th><th>Réservations</th><th>Total dépensé</th></tr></thead>
        <tbody>
        <?php foreach ($topClients as $i => $c): ?>
            <tr>
                <td>
                    <span style="font-size:1.2rem"><?= ['🥇','🥈','🥉','4️⃣','5️⃣'][$i] ?></span>
                </td>
                <td>
                    <strong><?= e($c['name']) ?></strong><br>
                    <small class="text-muted"><?= e($c['email']) ?></small>
                </td>
                <td class="text-center"><strong><?= $c['nb_bookings'] ?></strong></td>
                <td class="fw-bold text-primary"><?= formatPrice($c['spent']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($topClients)): ?>
            <tr><td colspan="4" style="text-align:center;padding:30px;color:var(--text-muted)">Pas encore de données clients</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/charts.js"></script>
<script>
const revenueData = <?= json_encode([
    'labels'   => array_column($revenueData, 'label'),
    'revenues' => array_map('floatval', array_column($revenueData, 'revenue')),
    'counts'   => array_map('intval',   array_column($revenueData, 'count')),
]) ?>;

const statusLabels = {available:'Disponible',rented:'En location',maintenance:'Maintenance',stopped:'Arrêtée'};
const statusData = <?= json_encode([
    'labels' => array_map(fn($r) => $r['status'], $statusData),
    'counts' => array_map(fn($r) => (int)$r['count'], $statusData),
]) ?>;
statusData.labels = statusData.labels.map(l => statusLabels[l]||l);

const payData = <?= json_encode([
    'labels'   => array_map(fn($r) => $r['payment_method']==='card'?'💳 Carte':'💵 Espèces', $paymentMix),
    'revenues' => array_map(fn($r) => (float)$r['revenue'], $paymentMix),
]) ?>;

if (revenueData.labels.length) initRevenueChart('revenueChart', revenueData);
initStatusChart('statusChart', statusData);
if (payData.labels.length) initPaymentChart('paymentChart', payData);
</script>

</main></div>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body></html>
