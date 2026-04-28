<?php
/**
 * ============================================================
 * Page : Catalogue des trottinettes
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Pour les utilisateurs normaux : uniquement les disponibles
$isAdminView = isAdmin();
$status = sanitize($_GET['status'] ?? ($isAdminView ? 'all' : 'available'));
$search = sanitize($_GET['q'] ?? '');

// Construction requête
$where  = '1=1';
$params = [];

// Utilisateur non-admin → force uniquement 'available'
if (!$isAdminView) {
    $where .= " AND status = 'available'";
} elseif ($status && $status !== 'all') {
    $where .= ' AND status = :status';
    $params[':status'] = $status;
}
if ($search) {
    $where .= ' AND (model LIKE :q OR code LIKE :q OR location LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$scooters = dbFetchAll("SELECT * FROM scooters WHERE $where ORDER BY model ASC", $params);
$counts = [
    'all'         => dbCount('scooters'),
    'available'   => dbCount('scooters', "status = 'available'"),
    'rented'      => dbCount('scooters', "status = 'rented'"),
    'maintenance' => dbCount('scooters', "status = 'maintenance'"),
];

// Icônes des trottinettes
$scooterEmojis = ['🛴','🛵','⚡','🚀','🌟','💨','🔥','✨'];

$pageTitle  = 'Nos Trottinettes';
$activePage = 'scooters';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ── HERO ──────────────────────────────────────────────────── -->
<div class="page-hero">
    <div class="container">
        <h1>🛴 Nos Trottinettes</h1>
        <p>Choisissez parmi notre flotte de trottinettes électriques disponibles à Berrechid et région.</p>
    </div>
</div>

<div class="container">

    <!-- ── Barre de filtres ───────────────────────────────── -->
    <div class="filter-bar">
        <!-- Recherche -->
        <div class="search-input-wrapper" style="flex:1;min-width:220px;position:relative">
            <span class="search-icon" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none">🔍</span>
            <input
                type="text"
                id="searchInput"
                class="form-control"
                placeholder="Rechercher modèle, code, localisation…"
                value="<?= e($search) ?>"
                style="padding-left:38px"
                autocomplete="off"
            >
        </div>

        <!-- Chips de statut : admin voit tout, user voit uniquement disponibles -->
        <?php if ($isAdminView): ?>
        <div class="filter-chips">
            <a href="?status=all" class="filter-chip <?= ($status==='all'||!$status)?'active':'' ?>">Tous (<?= $counts['all'] ?>)</a>
            <a href="?status=available" class="filter-chip <?= $status==='available'?'active':'' ?>">✅ Disponibles (<?= $counts['available'] ?>)</a>
            <a href="?status=rented" class="filter-chip <?= $status==='rented'?'active':'' ?>">🟡 En location (<?= $counts['rented'] ?>)</a>
            <a href="?status=maintenance" class="filter-chip <?= $status==='maintenance'?'active':'' ?>">🔧 Maintenance (<?= $counts['maintenance'] ?>)</a>
        </div>
        <?php else: ?>
        <div style="font-size:.875rem;color:var(--text-muted);display:flex;align-items:center;gap:6px">
            <span>✅</span> <strong><?= $counts['available'] ?></strong> trottinette(s) disponible(s) à Berrechid
        </div>
        <?php endif; ?>
    </div>

    <!-- ── Nb de résultats ────────────────────────────────── -->
    <p class="section-subtitle" id="results_count">
        <?= count($scooters) ?> trottinette<?= count($scooters) > 1 ? 's' : '' ?> trouvée<?= count($scooters) > 1 ? 's' : '' ?>
        <?= $search ? 'pour "<strong>' . e($search) . '</strong>"' : '' ?>
    </p>

    <!-- ── Grille de cartes ───────────────────────────────── -->
    <?php if (empty($scooters)): ?>
        <div class="empty-state">
            <span class="empty-state-icon">🔍</span>
            <h3>Aucune trottinette trouvée</h3>
            <p>Essayez de modifier vos filtres ou votre recherche.</p>
            <a href="?" class="btn btn-primary">Réinitialiser</a>
        </div>
    <?php else: ?>
        <div class="scooters-grid" id="scootersGrid">
        <?php foreach ($scooters as $i => $sc): ?>
            <div class="scooter-card animate-on-scroll"
                 data-status="<?= e($sc['status']) ?>"
                 data-search="<?= e(strtolower($sc['model'] . ' ' . $sc['code'] . ' ' . $sc['location'])) ?>"
                 style="animation-delay:<?= $i * .04 ?>s">

                <!-- Image -->
                <div class="scooter-image">
                    <span style="z-index:1;position:relative"><?= $scooterEmojis[$i % count($scooterEmojis)] ?></span>
                    <span class="badge <?= scooterStatusClass($sc['status']) ?> scooter-status-badge">
                        <?= scooterStatusLabel($sc['status']) ?>
                    </span>
                </div>

                <!-- Corps -->
                <div class="scooter-body">
                    <div class="scooter-code"><?= e($sc['code']) ?></div>
                    <div class="scooter-model"><?= e($sc['model']) ?></div>

                    <div class="scooter-meta">
                        <div class="scooter-meta-item">📍 <?= e($sc['location']) ?></div>
                        <div class="scooter-meta-item"><?= batteryIcon($sc['battery_level']) ?></div>
                        <div class="scooter-meta-item">🚀 <?= e($sc['max_speed']) ?> km/h</div>
                        <div class="scooter-meta-item">📏 <?= e($sc['range_km']) ?> km</div>
                    </div>

                    <!-- Batterie visuelle -->
                    <div class="progress" style="margin-bottom:var(--gap)">
                        <div class="progress-bar <?= $sc['battery_level'] >= 60 ? 'success' : ($sc['battery_level'] >= 30 ? 'warning' : 'danger') ?>"
                             style="width:<?= $sc['battery_level'] ?>%"></div>
                    </div>

                    <!-- Prix -->
                    <div class="scooter-price">
                        <span class="price-main"><?= formatPrice($sc['price_hour']) ?></span>
                        <span class="price-per">/heure</span>
                        <span style="color:var(--border)">|</span>
                        <span class="price-day"><?= formatPrice($sc['price_day']) ?>/jour</span>
                    </div>

                    <!-- Description -->
                    <?php if ($sc['description']): ?>
                        <p style="font-size:.8rem;color:var(--text-muted);margin-bottom:var(--gap);line-height:1.5">
                            <?= e($sc['description']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Footer carte -->
                <div class="scooter-footer">
                    <?php if ($sc['status'] === 'available'): ?>
                        <?php if (isLoggedIn()): ?>
                            <a href="<?= APP_URL ?>/pages/booking.php?id=<?= $sc['id'] ?>"
                               class="btn btn-primary" style="flex:1">
                               🛴 Réserver
                            </a>
                        <?php else: ?>
                            <a href="<?= APP_URL ?>/pages/login.php" class="btn btn-primary" style="flex:1">
                                🔑 Se connecter pour louer
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn btn-secondary" style="flex:1" disabled>
                            <?= $sc['status'] === 'rented' ? '🟡 En location' : '🔧 Indisponible' ?>
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-ghost btn-icon" title="Détails"
                            onclick="showDetails(<?= htmlspecialchars(json_encode($sc)) ?>)">
                        ℹ️
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div><!-- /container -->

<!-- ── Modal Détails ─────────────────────────────────────────── -->
<div class="modal-overlay" id="detailModal">
    <div class="modal" style="max-width:480px">
        <div class="modal-header">
            <span class="modal-title" id="modal_model">Détails</span>
            <button class="modal-close">✕</button>
        </div>
        <div class="modal-body" id="modal_body"></div>
        <div class="modal-footer">
            <button class="btn btn-secondary modal-close">Fermer</button>
            <a href="#" id="modal_book_btn" class="btn btn-primary">🛴 Réserver</a>
        </div>
    </div>
</div>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
// Recherche temps réel
const searchInput = document.getElementById('searchInput');
let searchTimeout;
searchInput?.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        const q = searchInput.value.toLowerCase().trim();
        let count = 0;
        document.querySelectorAll('.scooter-card').forEach((card) => {
            const txt = card.dataset.search || '';
            const show = !q || txt.includes(q);
            card.style.display = show ? '' : 'none';
            if (show) count++;
        });
        const rc = document.getElementById('results_count');
        if (rc) rc.textContent = count + ' trottinette' + (count > 1 ? 's' : '') + ' trouvée' + (count > 1 ? 's' : '');
    }, 200);
});

// Modal détails
function showDetails(sc) {
    document.getElementById('modal_model').textContent = sc.model + ' – ' + sc.code;
    const bat = parseInt(sc.battery_level);
    const batColor = bat >= 60 ? '#2e7d32' : bat >= 30 ? '#f57c00' : '#c62828';
    document.getElementById('modal_body').innerHTML = `
        <div style="display:grid;gap:12px">
            <div style="text-align:center;font-size:4rem;padding:16px 0;background:var(--gray-50);border-radius:var(--radius)">🛴</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:.875rem">
                <div><span style="color:var(--text-muted)">Code</span><br><strong>${sc.code}</strong></div>
                <div><span style="color:var(--text-muted)">Statut</span><br><strong>${sc.status}</strong></div>
                <div><span style="color:var(--text-muted)">Vitesse max</span><br><strong>${sc.max_speed} km/h</strong></div>
                <div><span style="color:var(--text-muted)">Autonomie</span><br><strong>${sc.range_km} km</strong></div>
                <div><span style="color:var(--text-muted)">Prix / heure</span><br><strong style="color:var(--primary)">${parseFloat(sc.price_hour).toFixed(2)} DH</strong></div>
                <div><span style="color:var(--text-muted)">Prix / jour</span><br><strong style="color:var(--primary)">${parseFloat(sc.price_day).toFixed(2)} DH</strong></div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:4px">
                    <span>Batterie</span><span style="color:${batColor};font-weight:700">${bat}%</span>
                </div>
                <div class="progress"><div class="progress-bar" style="width:${bat}%;background:${batColor}"></div></div>
            </div>
            <div style="font-size:.8rem;color:var(--text-muted)">📍 ${sc.location}</div>
            ${sc.description ? `<p style="font-size:.875rem;color:var(--gray-600);border-top:1px solid var(--border);padding-top:12px">${sc.description}</p>` : ''}
        </div>
    `;
    const bookBtn = document.getElementById('modal_book_btn');
    if (sc.status === 'available') {
        bookBtn.href = '<?= APP_URL ?>/pages/booking.php?id=' + sc.id;
        bookBtn.style.display = '';
    } else {
        bookBtn.style.display = 'none';
    }
    ModalManager.open('detailModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
