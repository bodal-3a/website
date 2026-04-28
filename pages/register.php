<?php
/**
 * ============================================================
 * Page : Inscription
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireGuest();

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_token'] ?? '')) {
        $errors[] = 'Session invalide.';
    } else {
        $name     = sanitize($_POST['name']     ?? '');
        $email    = sanitize($_POST['email']    ?? '');
        $phone    = sanitize($_POST['phone']    ?? '');
        $password = $_POST['password']          ?? '';
        $confirm  = $_POST['password_confirm']  ?? '';
        $terms    = !empty($_POST['terms']);

        $old = compact('name','email','phone');

        if (!$name)                        $errors[] = 'Le nom complet est requis.';
        if (!$email)                       $errors[] = "L'e-mail est requis.";
        elseif (!isValidEmail($email))     $errors[] = 'Adresse e-mail invalide.';
        if ($phone && !isValidPhone($phone)) $errors[] = 'Numéro de téléphone invalide.';
        if (!$password)                    $errors[] = 'Le mot de passe est requis.';
        elseif (!isStrongPassword($password)) $errors[] = 'Mot de passe trop faible (min. 8 chars, 1 majuscule, 1 chiffre).';
        if ($password !== $confirm)        $errors[] = 'Les mots de passe ne correspondent pas.';
        if (!$terms)                       $errors[] = 'Veuillez accepter les conditions d\'utilisation.';

        if (empty($errors)) {
            try {
                $userId = register($name, $email, $password, $phone);
                login($email, $password);
                setFlash('success', 'Inscription réussie ! Bienvenue sur ' . APP_NAME . ' 🎉');
                redirect('pages/dashboard.php');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Inscription';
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

<div class="auth-page" style="align-items:flex-start;padding:var(--gap-lg)">
    <div class="auth-card" style="max-width:520px">
        <!-- Logo -->
        <div class="auth-logo">
            <span class="brand-icon">🛴</span>
            <h1>Créer un compte</h1>
            <p>Rejoignez des milliers d'utilisateurs satisfaits</p>
        </div>

        <!-- Erreurs -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-bottom:var(--gap);flex-direction:column;align-items:flex-start;gap:4px">
                <strong>❌ Veuillez corriger les erreurs :</strong>
                <ul style="margin:4px 0 0 16px;font-size:.85rem">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Formulaire -->
        <form action="" method="POST" id="register_form" novalidate>
            <input type="hidden" name="_token" value="<?= csrfToken() ?>">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="name">Nom complet <span class="form-required">*</span></label>
                    <input class="form-control" type="text" id="name" name="name"
                           value="<?= e($old['name'] ?? '') ?>"
                           placeholder="Jean Dupont" autocomplete="name" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Téléphone</label>
                    <input class="form-control" type="tel" id="phone" name="phone"
                           value="<?= e($old['phone'] ?? '') ?>"
                           placeholder="06 00 00 00 00" autocomplete="tel">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Adresse e-mail <span class="form-required">*</span></label>
                <input class="form-control" type="email" id="email" name="email"
                       value="<?= e($old['email'] ?? '') ?>"
                       placeholder="exemple@email.com" autocomplete="email" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe <span class="form-required">*</span></label>
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Minimum 8 caractères" autocomplete="new-password" required>
                    <span class="form-hint">Min. 8 caractères, 1 majuscule, 1 chiffre</span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirm">Confirmer <span class="form-required">*</span></label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm"
                           placeholder="Répétez le mot de passe" autocomplete="new-password" required>
                </div>
            </div>

            <!-- Indicateur de force -->
            <div id="password_strength" style="margin-bottom:var(--gap)">
                <div style="display:flex;justify-content:space-between;font-size:.75rem;margin-bottom:4px">
                    <span style="color:var(--text-muted)">Force du mot de passe</span>
                    <span id="strength_label" style="font-weight:600"></span>
                </div>
                <div class="progress" style="height:6px">
                    <div class="progress-bar" id="strength_bar" style="width:0;transition:width .3s,background .3s"></div>
                </div>
            </div>

            <!-- Conditions -->
            <div style="display:flex;align-items:flex-start;gap:10px;padding:var(--gap);background:var(--gray-50);border-radius:var(--radius);border:1px solid var(--border);margin-bottom:var(--gap)">
                <input type="checkbox" id="terms" name="terms" style="margin-top:3px;width:16px;height:16px;accent-color:var(--primary)">
                <label for="terms" style="font-size:.875rem;cursor:pointer;line-height:1.5">
                    J'accepte les <a href="#" class="text-primary">conditions d'utilisation</a>
                    et la <a href="#" class="text-primary">politique de confidentialité</a>
                    <span class="form-required">*</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg">
                🚀 Créer mon compte
            </button>
        </form>

        <p class="text-center mt-2" style="font-size:.875rem;color:var(--text-muted)">
            Déjà un compte ?
            <a href="<?= APP_URL ?>/pages/login.php" class="text-primary fw-semibold">Se connecter</a>
        </p>
    </div>
</div>

<script>
// Indicateur de force du mot de passe
const pwInput    = document.getElementById('password');
const strengthBar = document.getElementById('strength_bar');
const strengthLabel = document.getElementById('strength_label');

pwInput.addEventListener('input', () => {
    const val = pwInput.value;
    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { label: '', color: 'transparent', w: '0%' },
        { label: 'Faible',    color: '#c62828', w: '25%' },
        { label: 'Moyen',     color: '#f57c00', w: '50%' },
        { label: 'Fort',      color: '#1565c0', w: '75%' },
        { label: 'Très fort', color: '#2e7d32', w: '100%' },
    ];
    const lvl = levels[Math.min(score, 4)];
    strengthBar.style.width      = lvl.w;
    strengthBar.style.background = lvl.color;
    strengthLabel.textContent    = lvl.label;
    strengthLabel.style.color    = lvl.color;
});

// Vérification correspondance passwords
const pwConfirm = document.getElementById('password_confirm');
pwConfirm.addEventListener('input', () => {
    if (pwConfirm.value && pwConfirm.value !== pwInput.value) {
        pwConfirm.classList.add('is-invalid');
    } else if (pwConfirm.value) {
        pwConfirm.classList.remove('is-invalid');
        pwConfirm.classList.add('is-valid');
    }
});
</script>
</body>
</html>
