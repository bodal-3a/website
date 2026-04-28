<?php
/**
 * ScootBladi — Contact Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($conn->real_escape_string($_POST['name'] ?? ''));
    $email   = trim($conn->real_escape_string($_POST['email'] ?? ''));
    $subject = trim($conn->real_escape_string($_POST['subject'] ?? ''));
    $message = trim($conn->real_escape_string($_POST['message'] ?? ''));
    $userId  = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 'NULL';

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } else {
        $sql = "INSERT INTO messages (user_id, name, email, subject, message) VALUES ($userId, '$name', '$email', '$subject', '$message')";
        if ($conn->query($sql)) {
            $success = 'Votre message a bien été envoyé ! Notre équipe vous répondra dans les plus brefs délais.';
        } else {
            $error = 'Erreur lors de l\'envoi. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Contact & Support — ScootBladi';
?>

<div style="padding-top:var(--nav-h);">
<section class="section">
<div class="container" style="max-width:1000px;">

  <div class="section-head text-center animate-in" style="margin-bottom:56px;">
    <div class="section-tag" style="margin:0 auto 16px;">Support</div>
    <h1 class="section-title">Nous contacter</h1>
    <p class="section-desc" style="margin:0 auto;">Notre équipe est là pour vous aider du lundi au dimanche, de 7h à 22h.</p>
  </div>

  <div class="grid-2" style="align-items:start;gap:40px;">

    <!-- Contact Info Cards -->
    <div style="display:flex;flex-direction:column;gap:20px;">
      <?php
      $contacts = [
        ['📍', 'Adresse', 'Centre-ville, Berrechid, Maroc', 'Visitez notre agence'],
        ['📞', 'Téléphone', '+212 6XX-XXXXXX', '7h - 22h, 7 jours sur 7'],
        ['✉️', 'Email', 'contact@scootbladi.ma', 'Réponse sous 24h'],
        ['💬', 'WhatsApp', '+212 6XX-XXXXXX', 'Réponse rapide garantie'],
      ];
      foreach ($contacts as $i => $c):
      ?>
      <div class="feature-card animate-in animate-delay-<?= $i+1 ?>" style="display:flex;align-items:flex-start;gap:16px;padding:20px 24px;">
        <div class="feature-icon" style="margin-bottom:0;flex-shrink:0;"><?= $c[0] ?></div>
        <div>
          <div style="font-weight:700;font-size:.9rem;margin-bottom:4px;"><?= $c[1] ?></div>
          <div style="color:var(--green);font-size:.95rem;font-weight:600;margin-bottom:2px;"><?= $c[2] ?></div>
          <div style="font-size:.8rem;color:var(--text-3);"><?= $c[3] ?></div>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- FAQ -->
      <div class="card animate-in" style="padding:24px;">
        <h3 style="font-family:var(--font-head);font-weight:700;margin-bottom:16px;">❓ Questions fréquentes</h3>
        <?php
        $faqs = [
          ['Quel est l\'âge minimum ?', 'Les enfants de 6 ans et plus peuvent utiliser nos scooters enfants. Pour les adultes, il faut avoir 16 ans minimum.'],
          ['Puis-je annuler ma réservation ?', 'Oui, vous pouvez annuler jusqu\'à 30 minutes avant le début de la location sans frais.'],
          ['Comment obtenir ma facture ?', 'Votre facture PDF est générée automatiquement et disponible dans l\'espace "Documents".'],
        ];
        foreach ($faqs as $faq):
        ?>
        <details style="margin-bottom:12px;border-bottom:1px solid var(--border);padding-bottom:12px;">
          <summary style="cursor:pointer;font-size:.875rem;font-weight:600;color:var(--text);"><?= $faq[0] ?></summary>
          <p style="font-size:.85rem;color:var(--text-2);margin-top:8px;line-height:1.6;"><?= $faq[1] ?></p>
        </details>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Contact Form -->
    <div class="card animate-in animate-delay-2">
      <div class="card-header">
        <h2 class="card-title">✉️ Envoyer un message</h2>
      </div>
      <div class="card-body">
        <?php if ($success): ?>
          <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" id="contactForm">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="cnt_name">Nom complet *</label>
              <input type="text" id="cnt_name" name="name" class="form-control"
                     placeholder="Votre nom" required
                     value="<?= htmlspecialchars($isLoggedIn ? $_SESSION['name'] : ($_POST['name'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="cnt_email">E-mail *</label>
              <input type="email" id="cnt_email" name="email" class="form-control"
                     placeholder="votre@email.com" required
                     value="<?= htmlspecialchars($isLoggedIn ? $_SESSION['email'] : ($_POST['email'] ?? '')) ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="cnt_subject">Sujet</label>
            <select id="cnt_subject" name="subject" class="form-control">
              <option value="">Choisir un sujet...</option>
              <option value="Réservation">Réservation</option>
              <option value="Problème technique">Problème technique</option>
              <option value="Facturation">Facturation</option>
              <option value="Partenariat">Partenariat</option>
              <option value="Autre">Autre</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="cnt_message">Message *</label>
            <textarea id="cnt_message" name="message" class="form-control" rows="6"
                      placeholder="Décrivez votre demande en détail..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-full" id="sendBtn">
            📨 Envoyer le message
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
</section>
</div>

<script>
document.getElementById('contactForm')?.addEventListener('submit', function() {
  const btn = document.getElementById('sendBtn');
  btn.innerHTML = '<span class="loading"></span> Envoi en cours...';
  btn.disabled = true;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
