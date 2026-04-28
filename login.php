<?php
/**
 * ScootBladi — Login Page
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
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $result   = $auth_instance->login($email, $password);

    if ($result['success']) {
        if ($result['role'] === 'admin') {
            header('Location: /scooter-rental/admin/dashboard.php');
        } else {
            header('Location: /scooter-rental/dashboard.php');
        }
        exit();
    } else {
        $error = $result['message'];
    }
}
$pageTitle = 'Connexion — ScootBladi';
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
      <img src="/scooter-rental/assets/images/scooter_adult.png" alt="ScootBladi" style="animation:float 4s ease-in-out infinite;filter:drop-shadow(0 0 40px rgba(0,217,126,0.4));" onerror="this.textContent='🛴';this.style.fontSize='120px'">
      <div class="auth-visual-title" style="margin-top:24px;">Bienvenue sur<br><span style="color:var(--green);">ScootBladi</span></div>
      <div class="auth-visual-desc">La mobilité électrique au cœur du Maroc.<br>Louez, roulez, explorez.</div>
      <div style="display:flex;gap:20px;justify-content:center;margin-top:36px;">
        <?php $stats_q = $conn->query("SELECT COUNT(*) as c FROM scooters WHERE status='Disponible'"); $avail_count = $stats_q ? $stats_q->fetch_assoc()['c'] : 8; ?>
        <div style="text-align:center;">
          <div style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--green);"><?= $avail_count ?>+</div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.4);">Scooters</div>
        </div>
        <div style="text-align:center;">
          <div style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--green);">2</div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.4);">Catégories</div>
        </div>
        <div style="text-align:center;">
          <div style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--green);">7/7</div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.4);">Support</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Side -->
  <div class="auth-form-side">
    <div class="auth-form-wrap">
      <div class="auth-logo">
        <img src="/scooter-rental/assets/images/logo.png" alt="ScootBladi" onerror="this.style.display='none'">
        <span>ScootBladi</span>
      </div>

      <h1 class="auth-title">Connexion 👋</h1>
      <p class="auth-sub">Pas encore de compte ? <a href="/scooter-rental/register.php" style="color:var(--green);font-weight:600;">S'inscrire gratuitement →</a></p>

      <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="on" id="loginForm">
        <div class="form-group">
          <label class="form-label" for="email">Adresse e-mail</label>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="vous@exemple.com" required autocomplete="email"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="password">
            Mot de passe
            <a href="#" style="float:right;font-size:.8rem;color:var(--green);">Mot de passe oublié ?</a>
          </label>
          <div style="position:relative;">
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="••••••••" required autocomplete="current-password">
            <button type="button" onclick="togglePwd('password', this)"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;color:var(--text-3);cursor:pointer;font-size:18px;border:none;">👁️</button>
          </div>
        </div>

        <div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;">
          <input type="checkbox" id="remember" name="remember" style="accent-color:var(--green);">
          <label for="remember" style="font-size:.875rem;color:var(--text-2);cursor:pointer;">Se souvenir de moi</label>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitBtn">
          Connexion →
        </button>
      </form>

      <div class="auth-divider">Comptes de démonstration</div>
      <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px 16px;font-size:.82rem;color:var(--text-2);">
        <div style="margin-bottom:8px;"><strong style="color:var(--green);">Admin :</strong> admin@scooter.com / admin123</div>
        <div><strong style="color:var(--text);">Utilisateur :</strong> jean@email.com / password123</div>
      </div>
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
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('submitBtn');
  btn.innerHTML = '<span class="loading"></span> Connexion...';
  btn.disabled = true;
});
</script>
</body>
</html>
