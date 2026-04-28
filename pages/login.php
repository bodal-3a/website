<?php
/**
 * ============================================================
 * Page : Connexion
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_token'] ?? '')) {
        $errors[] = 'Session invalide. Veuillez rafraîchir la page.';
    } else {
        $email    = sanitize($_POST['email']    ?? '');
        $password = $_POST['password']          ?? '';

        if (!$email || !$password) {
            $errors[] = 'Veuillez remplir tous les champs.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Adresse e-mail invalide.';
        } else {
            $user = login($email, $password);
            if ($user) {
                setFlash('success', 'Bienvenue, ' . $user['name'] . ' ! 👋');
                $dest = ($user['role'] === 'ADMIN') ? 'admin/index.php' : 'pages/dashboard.php';
                redirect($dest);
            } else {
                $errors[] = 'Email ou mot de passe incorrect.';
            }
        }
    }
}

$pageTitle = 'Connexion';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛴</text></svg>">
</head>
<body>

<div class="auth-page">
    <div class="auth-card">
        <!-- Logo -->
        <div class="auth-logo">
            <span class="brand-icon">🛴</span>
            <h1><?= APP_NAME ?></h1>
            <p>Connectez-vous à votre espace personnel</p>
        </div>

        <!-- Erreurs -->
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error" style="margin-bottom:var(--gap)">❌ <?= e($err) ?></div>
        <?php endforeach; ?>

        <!-- Formulaire -->
        <form action="" method="POST" id="login_form" novalidate>
            <input type="hidden" name="_token" value="<?= csrfToken() ?>">

            <div class="form-group">
                <label class="form-label" for="email">Adresse e-mail <span class="form-required">*</span></label>
                <input
                    class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>"
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    placeholder="exemple@email.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Mot de passe <span class="form-required">*</span></label>
                <div class="input-group">
                    <input
                        class="form-control"
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        required
                        style="border-radius:var(--radius) 0 0 var(--radius)"
                    >
                    <button
                        type="button"
                        class="input-addon"
                        style="cursor:pointer;background:var(--surface);border-left:none"
                        id="togglePassword"
                        title="Afficher/masquer"
                    >👁️</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:var(--gap-sm)">
                🔑 Se connecter
            </button>
        </form>

        <div class="auth-divider">ou</div>

        <!-- Comptes de démonstration -->
        <div style="background:var(--gray-50);border-radius:var(--radius);padding:var(--gap);border:1px solid var(--border);font-size:.8rem">
            <p class="fw-bold mb-1" style="color:var(--gray-700)">🧪 Comptes de démonstration :</p>
            <p>👨‍💼 <strong>Admin :</strong> admin@scooterrent.com</p>
            <p>🙍 <strong>User :</strong> jean@example.com</p>
            <p style="color:var(--text-muted);margin-top:4px">Mot de passe : <code style="background:var(--gray-200);padding:2px 6px;border-radius:4px">password</code></p>
        </div>

        <p class="text-center mt-2" style="font-size:.875rem;color:var(--text-muted)">
            Pas encore de compte ?
            <a href="<?= APP_URL ?>/pages/register.php" class="text-primary fw-semibold">S'inscrire</a>
        </p>
    </div>
</div>

<script>
// Toggle mot de passe
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('password');
    const showing = input.type === 'password';
    input.type = showing ? 'text' : 'password';
    this.textContent = showing ? '🙈' : '👁️';
});

// Auto-remplissage depuis les comptes demo
document.querySelectorAll('p strong').forEach((el) => {
    el.closest?.('p')?.addEventListener('click', () => {
        const text = el.closest('p').textContent;
        const emailMatch = text.match(/[\w.-]+@[\w.-]+\.\w+/);
        if (emailMatch) {
            document.getElementById('email').value = emailMatch[0];
            document.getElementById('password').value = 'password';
        }
    });
});
</script>
</body>
</html>
