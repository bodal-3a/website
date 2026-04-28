<?php
/**
 * ScootBladi — Shared Footer
 */
$basePath = $basePath ?? '/scooter-rental';
?>
<!-- ============================
     FOOTER
     ============================ -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand animate-in">
        <img src="<?= $basePath ?>/assets/images/logo.png" alt="ScootBladi" style="height:40px;" onerror="this.style.display='none'">
        <p style="margin-top:12px;">ScootBladi — Votre partenaire de mobilité électrique au Maroc. Location de trottinettes modernes pour enfants et adultes à Berrechid.</p>
        <div class="social-links" style="margin-top:20px;">
          <a href="#" class="social-link" aria-label="Instagram">📷</a>
          <a href="#" class="social-link" aria-label="Facebook">📘</a>
          <a href="#" class="social-link" aria-label="TikTok">🎵</a>
          <a href="#" class="social-link" aria-label="WhatsApp">💬</a>
        </div>
      </div>
      <div class="animate-in animate-delay-1">
        <div class="footer-col-title">Navigation</div>
        <div class="footer-links">
          <a href="<?= $basePath ?>/">Accueil</a>
          <a href="<?= $basePath ?>/scooters.php">Scooters</a>
          <a href="<?= $basePath ?>/scooters.php?cat=kids">Enfants</a>
          <a href="<?= $basePath ?>/scooters.php?cat=adult">Adultes</a>
          <a href="<?= $basePath ?>/contact.php">Contact</a>
        </div>
      </div>
      <div class="animate-in animate-delay-2">
        <div class="footer-col-title">Mon Compte</div>
        <div class="footer-links">
          <a href="<?= $basePath ?>/login.php">Connexion</a>
          <a href="<?= $basePath ?>/register.php">S'inscrire</a>
          <a href="<?= $basePath ?>/dashboard.php">Dashboard</a>
          <a href="<?= $basePath ?>/payments.php">Paiements</a>
          <a href="<?= $basePath ?>/documents.php">Factures</a>
        </div>
      </div>
      <div class="animate-in animate-delay-3">
        <div class="footer-col-title">Contact</div>
        <div class="footer-links">
          <span style="display:flex;align-items:center;gap:8px;color:var(--text-3);font-size:.875rem;">📍 Berrechid, Maroc</span>
          <a href="tel:+212600000000">📞 +212 6XX-XXXXXX</a>
          <a href="mailto:contact@scootbladi.ma">✉️ contact@scootbladi.ma</a>
          <span style="color:var(--text-3);font-size:.875rem;">🕐 7h - 22h (7j/7)</span>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© <?= date('Y') ?> ScootBladi · Tous droits réservés</span>
      <span style="display:flex;gap:20px;">
        <a href="#" style="color:var(--text-3);transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text-3)'">Confidentialité</a>
        <a href="#" style="color:var(--text-3);transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text-3)'">CGU</a>
        <a href="#" style="color:var(--text-3);transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text-3)'">Mentions légales</a>
      </span>
    </div>
  </div>
</footer>

<!-- jsPDF CDN for invoice generation -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Main JS -->
<script src="<?= $basePath ?>/assets/js/app.js"></script>
</body>
</html>
