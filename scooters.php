<?php
/**
 * ScootBladi — Scooter Catalog Page
 */
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'Scooters — ScootBladi';
$basePath  = '/scooter-rental';

// Pre-filter from URL
$catFilter = isset($_GET['cat']) && in_array($_GET['cat'], ['kids','adult']) ? $_GET['cat'] : '';

// Fetch all scooters
$scooters = [];
$result = $conn->query("SELECT * FROM scooters ORDER BY rental_count DESC, id ASC");
if ($result) while ($row = $result->fetch_assoc()) $scooters[] = $row;

// Max price for slider
$maxPriceResult = $conn->query("SELECT MAX(price_per_hour) as mp FROM scooters");
$maxPrice = $maxPriceResult ? (float)$maxPriceResult->fetch_assoc()['mp'] : 10;

require_once __DIR__ . '/includes/header.php';
?>

<div style="padding-top: var(--nav-h);">
<section class="section-sm">
  <div class="container">

    <!-- Page Header -->
    <div class="section-head animate-in" style="margin-bottom:40px;">
      <div class="section-tag">Catalogue</div>
      <h1 class="section-title">Nos Scooters Électriques</h1>
      <p class="section-desc">
        <?= count($scooters) ?> scooters disponibles — choisissez le vôtre en filtrant par catégorie, prix ou disponibilité.
      </p>
    </div>

    <!-- Category Tabs -->
    <div class="cat-tabs animate-in">
      <button class="cat-tab <?= $catFilter==='' ? 'active' : '' ?>" data-cat="all">
        🛴 Tous <span style="font-size:.75rem;opacity:.6;">(<?= count($scooters) ?>)</span>
      </button>
      <button class="cat-tab <?= $catFilter==='kids' ? 'active' : '' ?>" data-cat="kids">
        👶 Enfants (6–14 ans)
      </button>
      <button class="cat-tab <?= $catFilter==='adult' ? 'active' : '' ?>" data-cat="adult">
        👨 Adultes
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar animate-in">
      <!-- Search -->
      <div class="search-bar" style="flex:1;min-width:200px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <input type="text" id="searchInput" placeholder="Rechercher un scooter..." autocomplete="off">
      </div>

      <!-- Sort -->
      <div class="filter-group">
        <label class="filter-label">Trier par</label>
        <select class="form-control" id="sortSelect" style="width:auto;padding:8px 12px;">
          <option value="popular">⭐ Popularité</option>
          <option value="price-asc">💰 Prix croissant</option>
          <option value="price-desc">💰 Prix décroissant</option>
          <option value="newest">🆕 Plus récents</option>
        </select>
      </div>

      <!-- Status -->
      <div class="filter-group">
        <label class="filter-label">Statut</label>
        <select class="form-control" id="filterStatus" style="width:auto;padding:8px 12px;">
          <option value="">Tous</option>
          <option value="Disponible">✅ Disponible</option>
          <option value="Louée">🔵 Louée</option>
          <option value="En maintenance">🟡 Maintenance</option>
        </select>
      </div>

      <!-- Price Range -->
      <div class="filter-group" style="flex-direction:column;align-items:flex-start;gap:6px;">
        <div style="display:flex;justify-content:space-between;width:180px;">
          <label class="filter-label">Prix max/h</label>
          <span id="priceRangeVal" style="font-size:.8rem;color:var(--green);"><?= $maxPrice ?> DH</span>
        </div>
        <input type="range" class="range-slider" id="priceRange"
               min="0" max="<?= ceil($maxPrice) ?>" step="0.5" value="<?= ceil($maxPrice) ?>" style="width:180px;">
      </div>
    </div>

    <!-- Scooter Grid -->
    <div class="grid-auto" id="scooterGrid">
      <?php foreach ($scooters as $s):
        $battClass = $s['battery_level'] >= 60 ? 'high' : ($s['battery_level'] >= 30 ? 'medium' : 'low');
        $catLabel  = $s['category'] === 'kids' ? '👶 Enfant' : '👨 Adulte';
        $catBadge  = $s['category'] === 'kids' ? 'badge-kids' : 'badge-adult';
        $imgSrc    = !empty($s['image_url']) ? $s['image_url'] : '/scooter-rental/assets/images/scooter_adult.png';
        $priceDay  = !empty($s['price_per_day']) ? number_format($s['price_per_day'],2,',',' ').' DH/j' : '';
        $statusBadgeClass = 'badge-green';
        if ($s['status'] === 'Louée') $statusBadgeClass = 'badge-blue';
        elseif ($s['status'] === 'En maintenance') $statusBadgeClass = 'badge-yellow';
        elseif ($s['status'] === 'Endommagée') $statusBadgeClass = 'badge-red';
      ?>
      <div class="scooter-card-wrap animate-in"
           data-name="<?= htmlspecialchars(strtolower($s['name'].' '.$s['model'])) ?>"
           data-price="<?= $s['price_per_hour'] ?>"
           data-status="<?= htmlspecialchars($s['status']) ?>"
           data-category="<?= htmlspecialchars($s['category']) ?>"
           data-popular="<?= $s['rental_count'] ?? 0 ?>"
           data-date="<?= strtotime($s['created_at'] ?? 'now') ?>">
        <div class="scooter-card">
          <!-- Image -->
          <div class="scooter-card-img-wrap">
            <div class="scooter-card-badge">
              <span class="badge <?= $catBadge ?>"><?= $catLabel ?></span>
              <span class="badge <?= $statusBadgeClass ?>"><?= htmlspecialchars($s['status']) ?></span>
            </div>
            <span class="scooter-card-fav fav-btn" data-id="<?= $s['id'] ?>" title="Ajouter aux favoris">❤️</span>
            <img src="<?= htmlspecialchars($imgSrc) ?>"
                 alt="<?= htmlspecialchars($s['name']) ?>"
                 class="scooter-card-img"
                 onerror="this.style.fontSize='80px';this.style.lineHeight='160px';this.style.display='block';this.src='';this.textContent='🛴'">
          </div>

          <!-- Info -->
          <div class="scooter-card-body">
            <div class="scooter-card-name"><?= htmlspecialchars($s['name']) ?></div>
            <div class="scooter-card-model"><?= htmlspecialchars($s['model'] ?? '') ?></div>

            <!-- Stats Row -->
            <div class="scooter-card-stats">
              <?php if (!empty($s['speed_max'])): ?>
              <div class="scooter-stat">⚡ <?= $s['speed_max'] ?> km/h</div>
              <?php endif; ?>
              <?php if (!empty($s['range_km'])): ?>
              <div class="scooter-stat">🗺️ <?= $s['range_km'] ?> km</div>
              <?php endif; ?>
              <?php if (!empty($s['weight_kg'])): ?>
              <div class="scooter-stat">⚖️ <?= $s['weight_kg'] ?> kg</div>
              <?php endif; ?>
            </div>

            <!-- Description -->
            <?php if (!empty($s['description'])): ?>
            <p style="font-size:.82rem;color:var(--text-3);margin-bottom:12px;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
              <?= htmlspecialchars($s['description']) ?>
            </p>
            <?php endif; ?>

            <!-- Pricing -->
            <div class="scooter-card-pricing">
              <div class="scooter-price-hour"><?= number_format($s['price_per_hour'],2,',',' ') ?> DH<span>/heure</span></div>
              <?php if ($priceDay): ?>
              <div class="scooter-price-day"><?= $priceDay ?></div>
              <?php endif; ?>
            </div>

            <!-- Battery -->
            <div class="scooter-battery">
              <span style="font-size:.75rem;color:var(--text-3);">🔋</span>
              <div class="battery-bar">
                <div class="battery-fill <?= $battClass ?>" style="width:<?= $s['battery_level'] ?>%"></div>
              </div>
              <span class="battery-pct"><?= $s['battery_level'] ?>%</span>
            </div>

            <!-- Actions -->
            <div class="scooter-card-actions">
              <?php if ($s['status'] === 'Disponible'): ?>
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                  <a href="/scooter-rental/rent.php?id=<?= $s['id'] ?>" class="btn btn-primary">🛴 Réserver</a>
                <?php else: ?>
                  <a href="/scooter-rental/login.php" class="btn btn-primary">🔐 Connexion</a>
                <?php endif; ?>
              <?php else: ?>
                <span class="btn btn-outline" style="cursor:not-allowed;opacity:.5;">Indisponible</span>
              <?php endif; ?>
              <a href="/scooter-rental/contact.php" class="btn btn-ghost btn-sm" title="Plus d'infos">ℹ️</a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Empty State -->
    <div id="emptyState" class="hidden" style="text-align:center;padding:80px 24px;">
      <div style="font-size:4rem;margin-bottom:16px;">🔍</div>
      <h3 style="margin-bottom:8px;">Aucun scooter trouvé</h3>
      <p style="color:var(--text-3);">Modifiez vos filtres pour voir plus de résultats.</p>
    </div>

  </div>
</section>
</div>

<script>
// Pre-activate category from URL
document.addEventListener('DOMContentLoaded', () => {
  const urlCat = '<?= $catFilter ?>';
  if (urlCat) {
    const tab = document.querySelector(`.cat-tab[data-cat="${urlCat}"]`);
    if (tab) tab.click();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
