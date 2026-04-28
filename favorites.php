<?php
/**
 * ScootBladi — Favorites Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$auth_instance->requireLogin();
$pageTitle = 'Mes Favoris — ScootBladi';
$basePath  = '/scooter-rental';

// Get all scooters so JS can show favorites from localStorage
$scooters = [];
$r = $conn->query("SELECT * FROM scooters ORDER BY rental_count DESC");
if ($r) while ($row = $r->fetch_assoc()) $scooters[] = $row;

require_once __DIR__ . '/includes/header.php';
?>

<div style="padding-top:var(--nav-h);">
<section class="section-sm">
<div class="container">

  <div class="section-head animate-in" style="margin-bottom:40px;">
    <div class="section-tag">Wishlist</div>
    <h1 class="section-title">❤️ Mes Favoris</h1>
    <p class="section-desc">Vos scooters enregistrés pour une réservation rapide.</p>
  </div>

  <!-- Hidden: all scooters data for JS to filter by favorites -->
  <div class="grid-auto" id="favGrid">
    <?php foreach ($scooters as $s):
      $imgSrc   = !empty($s['image_url']) ? $s['image_url'] : '/scooter-rental/assets/images/scooter_adult.png';
      $catBadge = $s['category'] === 'kids' ? 'badge-kids' : 'badge-adult';
      $catLabel = $s['category'] === 'kids' ? '👶 Enfant' : '👨 Adulte';
      $battClass = $s['battery_level']>=60?'high':($s['battery_level']>=30?'medium':'low');
      $priceDay  = !empty($s['price_per_day']) ? number_format($s['price_per_day'],2,',',' ').' DH/j' : '';
    ?>
    <div class="scooter-card-wrap" data-fav-id="<?= $s['id'] ?>" style="display:none;">
      <div class="scooter-card">
        <div class="scooter-card-img-wrap">
          <div class="scooter-card-badge">
            <span class="badge <?= $catBadge ?>"><?= $catLabel ?></span>
          </div>
          <span class="scooter-card-fav fav-btn active" data-id="<?= $s['id'] ?>" title="Retirer des favoris">❤️</span>
          <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($s['name']) ?>"
               class="scooter-card-img" onerror="this.textContent='🛴';this.src=''">
        </div>
        <div class="scooter-card-body">
          <div class="scooter-card-name"><?= htmlspecialchars($s['name']) ?></div>
          <div class="scooter-card-model"><?= htmlspecialchars($s['model'] ?? '') ?></div>
          <div class="scooter-card-pricing">
            <div class="scooter-price-hour"><?= number_format($s['price_per_hour'],2,',',' ') ?> DH<span>/heure</span></div>
            <?php if ($priceDay): ?><div class="scooter-price-day"><?= $priceDay ?></div><?php endif; ?>
          </div>
          <div class="scooter-battery">
            <span style="font-size:.75rem;color:var(--text-3);">🔋</span>
            <div class="battery-bar"><div class="battery-fill <?= $battClass ?>" style="width:<?= $s['battery_level'] ?>%"></div></div>
            <span class="battery-pct"><?= $s['battery_level'] ?>%</span>
          </div>
          <div class="scooter-card-actions">
            <?php if ($s['status'] === 'Disponible'): ?>
              <a href="/scooter-rental/rent.php?id=<?= $s['id'] ?>" class="btn btn-primary">🛴 Réserver</a>
            <?php else: ?>
              <span class="btn btn-outline" style="cursor:not-allowed;opacity:.5;">Indisponible</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Empty State -->
  <div id="favEmpty" style="text-align:center;padding:80px 24px;">
    <div style="font-size:4rem;margin-bottom:16px;">💔</div>
    <h3 style="margin-bottom:8px;">Aucun favori enregistré</h3>
    <p style="color:var(--text-3);margin-bottom:24px;">Parcourez nos scooters et cliquez sur ❤️ pour les ajouter à vos favoris.</p>
    <a href="/scooter-rental/scooters.php" class="btn btn-primary">🛴 Voir les scooters →</a>
  </div>

</div>
</section>
</div>

<script>
window.addEventListener('load', () => {
  const favs = JSON.parse(localStorage.getItem('scootbladi_favorites') || '[]');
  const cards = document.querySelectorAll('.scooter-card-wrap[data-fav-id]');
  let shown = 0;
  cards.forEach(card => {
    const id = card.dataset.favId;
    if (favs.includes(id)) { card.style.display = ''; shown++; }
  });
  if (shown > 0) document.getElementById('favEmpty').style.display = 'none';

  // Re-bind fav buttons so removing works live
  document.querySelectorAll('.fav-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const id = this.dataset.id;
      const newFavs = ScootFav.toggle(id);
      const card = document.querySelector(`.scooter-card-wrap[data-fav-id="${id}"]`);
      if (card) card.style.display = 'none';
      const remaining = document.querySelectorAll('.scooter-card-wrap[data-fav-id]');
      const visible = [...remaining].filter(c => c.style.display !== 'none');
      if (visible.length === 0) document.getElementById('favEmpty').style.display = '';
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
