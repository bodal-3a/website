<?php
/**
 * ScootBladi — Register Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($auth_instance->isLoggedIn()) {
    header('Location: /scooter-rental/dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');

    if ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit comporter au moins 6 caractères.';
    } else {
        $result = $auth_instance->register($name, $email, $password, $phone, $address);
        if ($result['success']) {
            $success = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
        } else {
            $error = $result['message'];
        }
    }
}
$pageTitle = "Créer un compte — ScootBladi";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/scooter-rental/assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🛴</text></svg>">
</head>
<body>
<div class="auth-page">
  <!-- Visual Side -->
  <div class="auth-visual">
    <div class="auth-visual-grid"></div>
    <div class="auth-visual-content">
      <img src="/scooter-rental/assets/images/scooter_kids.png" alt="ScootBladi" style="animation:float 4s ease-in-out infinite;filter:drop-shadow(0 0 40px rgba(0,217,126,0.4));width:200px;" onerror="this.textContent='🛴';this.style.fontSize='120px'">
      <div class="auth-visual-title" style="margin-top:24px;">Rejoignez<br><span style="color:var(--green);">ScootBladi</span></div>
      <div class="auth-visual-desc">Créez votre compte et commencez à explorer Berrechid à votre rythme.</div>

      <div style="margin-top:36px;display:flex;flex-direction:column;gap:12px;text-align:left;max-width:280px;margin-left:auto;margin-right:auto;">
        <?php
        $perks = ['✅ Inscription gratuite en 1 minute', '🛴 Accès à toute la flotte', '🧾 Factures PDF automatiques', '❤️ Sauvegardez vos favoris'];
        foreach ($perks as $p):
        ?>
        <div style="display:flex;align-items:center;gap:10px;font-size:.85rem;color:rgba(255,255,255,.7);"><?= $p ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Form Side -->
  <div class="auth-form-side" style="padding:40px 60px;overflow-y:auto;">
    <div class="auth-form-wrap" style="max-width:440px;">
      <div class="auth-logo">
        <img src="/scooter-rental/assets/images/logo.png" alt="ScootBladi" onerror="this.style.display='none'">
        <span>ScootBladi</span>
      </div>

      <h1 class="auth-title">Créer un compte</h1>
      <p class="auth-sub">Déjà inscrit ? <a href="/scooter-rental/login.php" style="color:var(--green);font-weight:600;">Se connecter →</a></p>

      <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?>
          <a href="/scooter-rental/login.php" style="color:var(--green);font-weight:600;margin-left:8px;">→ Connexion</a>
        </div>
      <?php endif; ?>

      <?php if (!$success): ?>
      <form method="POST" id="registerForm">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="name">Nom complet *</label>
            <input type="text" id="name" name="name" class="form-control"
                   placeholder="Mohamed El Fassi" required
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Téléphone</label>
            <input type="tel" id="phone" name="phone" class="form-control"
                   placeholder="+212 6XX-XXXXXX"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="email">Adresse e-mail *</label>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="vous@exemple.com" required
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="address">Adresse</label>
          <input type="text" id="address" name="address" class="form-control"
                 placeholder="123 Rue Hassan II, Berrechid"
                 value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="password">Mot de passe *</label>
            <div style="position:relative;">
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="Min. 6 caractères" required>
              <button type="button" onclick="togglePwd('password', this)"
                      style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;color:var(--text-3);cursor:pointer;font-size:16px;border:none;">👁️</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="confirm_password">Confirmer *</label>
            <div style="position:relative;">
              <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                     placeholder="Retaper le mot de passe" required>
            </div>
          </div>
        </div>

        <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:24px;">
          <input type="checkbox" id="terms" required style="margin-top:3px;accent-color:var(--green);">
          <label for="terms" style="font-size:.82rem;color:var(--text-2);cursor:pointer;">
            J'accepte les <a href="#" style="color:var(--green);">Conditions d'utilisation</a> et la <a href="#" style="color:var(--green);">Politique de confidentialité</a>.
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitBtn">
          Créer mon compte →
        </button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="/scooter-rental/assets/js/app.js"></script>
<script>
function togglePwd(id, btn) {
  const inp = document.getElementById(id);
  if (inp.type === 'password') { inp.type = 'text'; btn.textContent = '🙈'; }
  else { inp.type = 'password'; btn.textContent = '👁️'; }
}
document.getElementById('registerForm')?.addEventListener('submit', function() {
  const btn = document.getElementById('submitBtn');
  btn.innerHTML = '<span class="loading"></span> Création...';
  btn.disabled = true;
});
</script>
</body>
</html>
