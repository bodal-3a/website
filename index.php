<?php
/**
 * ScootBladi — Landing Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

// Fetch a few featured scooters
$featured = $conn->query("SELECT * FROM scooters WHERE status = 'Disponible' ORDER BY rental_count DESC LIMIT 3");
$featuredScooters = [];
if ($featured) while ($row = $featured->fetch_assoc()) $featuredScooters[] = $row;

// counts
$r = $conn->query("SELECT COUNT(*) as c FROM scooters WHERE status='Disponible'"); $avail = $r ? $r->fetch_assoc()['c'] : 8;
$r2 = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'"); $users = $r2 ? $r2->fetch_assoc()['c'] : 50;
$r3 = $conn->query("SELECT COUNT(*) as c FROM rentals"); $rentals = $r3 ? $r3->fetch_assoc()['c'] : 200;
?>

<!-- ============================
     HERO
     ============================ -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <div class="container hero-content">
    <div class="hero-text">
      <div class="hero-tag">
        <span class="dot"></span>
        Maintenant disponible à Berrechid
      </div>
      <h1 class="hero-title">
        Louez votre<br>
        <span class="gradient-text">Trottinette</span><br>
        en 3 clics 🛴
      </h1>
      <p class="hero-desc">
        ScootBladi révolutionne la mobilité urbaine au Maroc. 
        Scooters électriques pour enfants et adultes — sûrs, modernes et abordables.
      </p>
      <div class="hero-actions">
        <a href="/scooter-rental/scooters.php" class="btn btn-primary btn-lg">
          🛴 Voir les scooters
        </a>
        <a href="#how-it-works" class="btn btn-outline btn-lg">
          Comment ça marche ?
        </a>
      </div>
      <div class="hero-stats">
        <div>
          <div class="hero-stat-num"><?= $avail ?>+</div>
          <div class="hero-stat-label">Scooters disponibles</div>
        </div>
        <div>
          <div class="hero-stat-num"><?= $users ?>+</div>
          <div class="hero-stat-label">Utilisateurs actifs</div>
        </div>
        <div>
          <div class="hero-stat-num"><?= $rentals ?>+</div>
          <div class="hero-stat-label">Locations effectuées</div>
        </div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-glow"></div>
      <img src="/scooter-rental/assets/images/scooter_adult.png" alt="ScootBladi Scooter" class="hero-scooter"
           onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 200 200%22><text y=%221em%22 font-size=%22180%22>🛴</text></svg>'">
    </div>
  </div>
</section>

<!-- ============================
     HOW IT WORKS
     ============================ -->
<section class="section" id="how-it-works" style="background: var(--bg-2);">
  <div class="container">
    <div class="section-head text-center animate-in">
      <div class="section-tag" style="margin:0 auto 16px;">Comment ça marche</div>
      <h2 class="section-title">Louez en 3 étapes simples</h2>
      <p class="section-desc" style="margin:0 auto;">Pas de paperasse, pas d'attente. Réservez en ligne et roulez en quelques minutes.</p>
    </div>
    <div class="grid-3">
      <div class="step-card animate-in animate-delay-1">
        <div class="step-num">1</div>
        <div class="step-title">Choisissez</div>
        <p class="step-desc">Parcourez notre catalogue, filtrez par catégorie (enfants/adultes), disponibilité et prix.</p>
      </div>
      <div class="step-card animate-in animate-delay-2">
        <div class="step-num">2</div>
        <div class="step-title">Réservez</div>
        <p class="step-desc">Sélectionnez vos dates, confirmez la réservation et recevez votre facture instantanément.</p>
      </div>
      <div class="step-card animate-in animate-delay-3">
        <div class="step-num">3</div>
        <div class="step-title">Roulez !</div>
        <p class="step-desc">Récupérez votre scooter et profitez de votre trajet. Retour flexible selon vos besoins.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============================
     FEATURES
     ============================ -->
<section class="section">
  <div class="container">
    <div class="section-head animate-in">
      <div class="section-tag">Pourquoi nous choisir</div>
      <h2 class="section-title">Une plateforme pensée<br>pour vous</h2>
    </div>
    <div class="grid-3">
      <?php
      $features = [
        ['🔒', 'Sécurité Garantie', 'Tous nos scooters sont vérifiés quotidiennement. Les modèles enfants ont des limiteurs de vitesse intégrés.'],
        ['⚡', '100% Électrique', 'Zéro émission, bruit minimal. Contribuez à un environnement plus propre à Berrechid.'],
        ['📍', 'Suivi GPS', 'Localisez votre scooter en temps réel via notre tableau de bord.'],
        ['💳', 'Paiement Simple', 'Réglez en ligne ou sur place. Factures PDF téléchargeables instantanément.'],
        ['🧾', 'Contrats Inclus', 'Contrat de location généré automatiquement à chaque réservation.'],
        ['🛠️', 'Support 7j/7', 'Notre équipe est disponible de 7h à 22h pour tout problème technique.'],
      ];
      foreach ($features as $i => $f):
      ?>
      <div class="feature-card animate-in animate-delay-<?= ($i % 3) + 1 ?>">
        <div class="feature-icon"><?= $f[0] ?></div>
        <div class="feature-title"><?= $f[1] ?></div>
        <p class="feature-desc"><?= $f[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================
     CATEGORIES
     ============================ -->
<section class="section" style="background: var(--bg-2);">
  <div class="container">
    <div class="section-head text-center animate-in">
      <div class="section-tag" style="margin:0 auto 16px;">Nos catégories</div>
      <h2 class="section-title">Pour tous les âges</h2>
    </div>
    <div class="grid-2">
      <!-- Kids -->
      <div class="card card-hover animate-in animate-delay-1" style="overflow:hidden;">
        <div style="background:linear-gradient(135deg,rgba(255,122,0,0.15) 0%,var(--surface) 100%);padding:40px;display:flex;align-items:center;gap:32px;">
          <img src="/scooter-rental/assets/images/scooter_kids.png" alt="Scooters Enfants"
               style="width:160px;height:130px;object-fit:contain;animation:float 3s ease-in-out infinite;"
               onerror="this.style.fontSize='80px';this.src='';this.textContent='🛴'">
          <div>
            <div class="badge badge-kids" style="margin-bottom:14px;">👶 6 à 14 ans</div>
            <h3 class="feature-title" style="font-size:1.4rem;margin-bottom:10px;">Scooters Enfants</h3>
            <p class="feature-desc" style="margin-bottom:20px;">Vitesse max 16 km/h · Design sécurisé · Taille adaptée · Contrôles parentaux</p>
            <a href="/scooter-rental/scooters.php?cat=kids" class="btn btn-outline btn-sm">Voir les modèles →</a>
          </div>
        </div>
      </div>
      <!-- Adults -->
      <div class="card card-hover animate-in animate-delay-2" style="overflow:hidden;">
        <div style="background:linear-gradient(135deg,var(--green-dim) 0%,var(--surface) 100%);padding:40px;display:flex;align-items:center;gap:32px;">
          <img src="/scooter-rental/assets/images/scooter_adult.png" alt="Scooters Adultes"
               style="width:160px;height:130px;object-fit:contain;animation:float 3.5s ease-in-out infinite 0.5s;"
               onerror="this.style.fontSize='80px';this.src='';this.textContent='🛴'">
          <div>
            <div class="badge badge-adult" style="margin-bottom:14px;">👨 Adultes</div>
            <h3 class="feature-title" style="font-size:1.4rem;margin-bottom:10px;">Scooters Adultes</h3>
            <p class="feature-desc" style="margin-bottom:20px;">Haute performance · Longue portée · Connectivité GPS · Confort premium</p>
            <a href="/scooter-rental/scooters.php?cat=adult" class="btn btn-primary btn-sm">Voir les modèles →</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================
     FEATURED SCOOTERS
     ============================ -->
<?php if (!empty($featuredScooters)): ?>
<section class="section">
  <div class="container">
    <div class="flex-between section-head animate-in">
      <div>
        <div class="section-tag">Sélection</div>
        <h2 class="section-title">Scooters populaires</h2>
      </div>
      <a href="/scooter-rental/scooters.php" class="btn btn-outline">Voir tout →</a>
    </div>
    <div class="grid-3">
      <?php foreach ($featuredScooters as $i => $s):
        $battClass = $s['battery_level'] >= 60 ? 'high' : ($s['battery_level'] >= 30 ? 'medium' : 'low');
        $catLabel  = $s['category'] === 'kids' ? '👶 Enfant' : '👨 Adulte';
        $catBadge  = $s['category'] === 'kids' ? 'badge-kids' : 'badge-adult';
        $imgSrc    = !empty($s['image_url']) ? $s['image_url'] : '/scooter-rental/assets/images/scooter_adult.png';
        $priceDay  = !empty($s['price_per_day']) ? number_format($s['price_per_day'],2,',',' ').' DH/j' : '';
      ?>
      <div class="scooter-card animate-in animate-delay-<?= $i+1 ?>">
        <div class="scooter-card-img-wrap">
          <div class="scooter-card-badge">
            <span class="badge <?= $catBadge ?>"><?= $catLabel ?></span>
            <?php if ($s['status'] === 'Disponible'): ?>
              <span class="badge badge-green">✅ Dispo</span>
            <?php endif; ?>
          </div>
          <span class="scooter-card-fav fav-btn" data-id="<?= $s['id'] ?>">❤️</span>
          <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($s['name']) ?>" class="scooter-card-img">
        </div>
        <div class="scooter-card-body">
          <div class="scooter-card-name"><?= htmlspecialchars($s['name']) ?></div>
          <div class="scooter-card-model"><?= htmlspecialchars($s['model'] ?? '') ?></div>
          <div class="scooter-card-stats">
            <?php if (!empty($s['speed_max'])): ?>
            <div class="scooter-stat">⚡ <?= $s['speed_max'] ?> km/h</div>
            <?php endif; ?>
            <?php if (!empty($s['range_km'])): ?>
            <div class="scooter-stat">🗺️ <?= $s['range_km'] ?> km</div>
            <?php endif; ?>
          </div>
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
              <a href="/scooter-rental/rent.php?id=<?= $s['id'] ?>" class="btn btn-primary">Réserver</a>
            <?php else: ?>
              <span class="btn btn-outline" style="cursor:not-allowed;opacity:.5;">Indisponible</span>
            <?php endif; ?>
            <a href="/scooter-rental/scooters.php" class="btn btn-ghost btn-sm">Détails</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============================
     STATS SECTION
     ============================ -->
<section class="stats-section">
  <div class="container">
    <div class="grid-4">
      <div class="stat-card animate-in">
        <div class="stat-num" data-target="<?= $avail ?>" data-suffix="+">0</div>
        <div class="stat-label">Scooters Disponibles</div>
      </div>
      <div class="stat-card animate-in animate-delay-1">
        <div class="stat-num" data-target="<?= $users ?>" data-suffix="+">0</div>
        <div class="stat-label">Clients Satisfaits</div>
      </div>
      <div class="stat-card animate-in animate-delay-2">
        <div class="stat-num" data-target="<?= $rentals ?>" data-suffix="+">0</div>
        <div class="stat-label">Locations Réalisées</div>
      </div>
      <div class="stat-card animate-in animate-delay-3">
        <div class="stat-num" data-target="99" data-suffix="%">0</div>
        <div class="stat-label">Clients Satisfaits</div>
      </div>
    </div>
  </div>
</section>

<!-- ============================
     PRICING
     ============================ -->
<section class="section">
  <div class="container">
    <div class="section-head text-center animate-in">
      <div class="section-tag" style="margin:0 auto 16px;">Tarifs</div>
      <h2 class="section-title">Des prix transparents</h2>
      <p class="section-desc" style="margin:0 auto;">Pas de frais cachés. Le prix affiché est le prix payé.</p>
    </div>
    <div class="grid-3" style="max-width:900px;margin:0 auto;">
      <div class="pricing-card animate-in animate-delay-1">
        <div class="pricing-name">👶 Enfants</div>
        <div class="pricing-price"><sup>DH</sup>20</div>
        <div class="pricing-period">par heure</div>
        <div class="pricing-features">
          <div class="pricing-feature"><span class="check">✓</span> Vitesse max 16 km/h</div>
          <div class="pricing-feature"><span class="check">✓</span> Protège-poignets inclus</div>
          <div class="pricing-feature"><span class="check">✓</span> À partir de 6 ans</div>
          <div class="pricing-feature"><span class="check">✓</span> <strong>DH 150/jour</strong></div>
        </div>
        <a href="/scooter-rental/scooters.php?cat=kids" class="btn btn-outline btn-full">Voir les modèles</a>
      </div>
      <div class="pricing-card featured animate-in animate-delay-2">
        <div class="pricing-name">👨 Adultes Standard</div>
        <div class="pricing-price"><sup>DH</sup>35</div>
        <div class="pricing-period">par heure</div>
        <div class="pricing-features">
          <div class="pricing-feature"><span class="check">✓</span> Jusqu'à 35 km/h</div>
          <div class="pricing-feature"><span class="check">✓</span> 40 km d'autonomie</div>
          <div class="pricing-feature"><span class="check">✓</span> GPS intégré</div>
          <div class="pricing-feature"><span class="check">✓</span> <strong>DH 250/jour</strong></div>
        </div>
        <a href="/scooter-rental/scooters.php?cat=adult" class="btn btn-primary btn-full">Réserver maintenant</a>
      </div>
      <div class="pricing-card animate-in animate-delay-3">
        <div class="pricing-name">🚀 Adultes Premium</div>
        <div class="pricing-price"><sup>DH</sup>55</div>
        <div class="pricing-period">par heure</div>
        <div class="pricing-features">
          <div class="pricing-feature"><span class="check">✓</span> Jusqu'à 50 km/h</div>
          <div class="pricing-feature"><span class="check">✓</span> 60 km d'autonomie</div>
          <div class="pricing-feature"><span class="check">✓</span> Suspension avancée</div>
          <div class="pricing-feature"><span class="check">✓</span> <strong>DH 400/jour</strong></div>
        </div>
        <a href="/scooter-rental/scooters.php" class="btn btn-outline btn-full">Voir les modèles</a>
      </div>
    </div>
  </div>
</section>

<!-- ============================
     CTA BANNER
     ============================ -->
<section style="background:linear-gradient(135deg,#0a1f0a 0%,#0d2d0d 100%);border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:80px 0;">
  <div class="container text-center">
    <h2 class="section-title animate-in" style="font-size:2.5rem;margin-bottom:16px;">Prêt à rouler?</h2>
    <p class="section-desc animate-in" style="margin:0 auto 36px;">Inscrivez-vous gratuitement et louez votre premier scooter en moins de 5 minutes.</p>
    <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;" class="animate-in">
      <a href="/scooter-rental/register.php" class="btn btn-primary btn-lg">Créer mon compte gratuitement →</a>
      <a href="/scooter-rental/contact.php" class="btn btn-outline btn-lg">Nous contacter</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
