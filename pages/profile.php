<?php
/**
 * ============================================================
 * Page : Profil utilisateur
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$user   = currentUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_token'] ?? '')) {
        $errors[] = 'Session invalide.';
    } else {
        $name  = sanitize($_POST['name']  ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $newPw = $_POST['new_password']   ?? '';
        $confPw = $_POST['confirm_password'] ?? '';

        if (!$name)  $errors[] = 'Le nom est requis.';
        if ($phone && !isValidPhone($phone)) $errors[] = 'Numéro de téléphone invalide.';
        if ($newPw) {
            if (!isStrongPassword($newPw)) $errors[] = 'Nouveau mot de passe trop faible.';
            if ($newPw !== $confPw)        $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if (empty($errors)) {
            $data = ['name' => $name, 'phone' => $phone];
            if ($newPw) $data['password'] = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            dbUpdate('users', $data, 'id = :id', [':id' => currentUserId()]);
            $_SESSION['user_name'] = $name;
            setFlash('success', 'Profil mis à jour avec succès ✅');
            redirect('pages/profile.php');
        }
    }
}

$stats      = getUserStats(currentUserId());
$pageTitle  = 'Mon Profil';
$activePage = '';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero" style="padding:var(--gap-lg) 0">
    <div class="container">
        <h1>👤 Mon Profil</h1>
        <p>Gérez vos informations personnelles et vos préférences.</p>
    </div>
</div>

<div class="container">
    <div style="display:grid;grid-template-columns:300px 1fr;gap:var(--gap-lg);align-items:start">

        <!-- Sidebar profil -->
        <div>
            <div class="card" style="text-align:center;padding:var(--gap-lg)">
                <div style="width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));color:#fff;display:flex;align-items:center;justify-content:center;font-size:2.5rem;font-weight:800;margin:0 auto var(--gap-md)">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <h2 style="font-size:1.2rem;font-weight:700"><?= e($user['name']) ?></h2>
                <p style="color:var(--text-muted);font-size:.875rem;margin:4px 0 var(--gap)"><?= e($user['email']) ?></p>
                <span class="badge <?= $user['role'] === 'ADMIN' ? 'badge-danger' : 'badge-primary' ?>">
                    <?= $user['role'] === 'ADMIN' ? '👑 Administrateur' : '🙍 Utilisateur' ?>
                </span>
                <div style="margin-top:var(--gap-md);font-size:.8rem;color:var(--text-muted)">
                    Membre depuis <?= formatDate($user['created_at'], 'd/m/Y') ?>
                </div>
            </div>

            <!-- Mini stats -->
            <div class="card" style="margin-top:var(--gap)">
                <div class="card-header"><span class="card-title">📊 Mes stats</span></div>
                <div class="card-body" style="display:grid;gap:var(--gap-sm)">
                    <div style="display:flex;justify-content:space-between;font-size:.875rem">
                        <span class="text-muted">Réservations</span>
                        <strong><?= $stats['total_bookings'] ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem">
                        <span class="text-muted">En cours</span>
                        <strong><?= $stats['active_bookings'] ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem">
                        <span class="text-muted">Total dépensé</span>
                        <strong class="text-primary"><?= formatPrice($stats['total_spent']) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire -->
        <div>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="margin-bottom:var(--gap)">
                    ❌ <?= e(implode(' — ', $errors)) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" novalidate>
                <input type="hidden" name="_token" value="<?= csrfToken() ?>">

                <!-- Infos personnelles -->
                <div class="card" style="margin-bottom:var(--gap-md)">
                    <div class="card-header"><span class="card-title">📝 Informations personnelles</span></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="name">Nom complet <span class="form-required">*</span></label>
                                <input class="form-control" type="text" id="name" name="name"
                                       value="<?= e($user['name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="phone">Téléphone</label>
                                <input class="form-control" type="tel" id="phone" name="phone"
                                       value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Adresse e-mail</label>
                            <input class="form-control" type="email" value="<?= e($user['email']) ?>" disabled
                                   style="background:var(--gray-100);cursor:not-allowed">
                            <span class="form-hint">L'email ne peut pas être modifié.</span>
                        </div>
                    </div>
                </div>

                <!-- Mot de passe -->
                <div class="card" style="margin-bottom:var(--gap-md)">
                    <div class="card-header"><span class="card-title">🔒 Changer le mot de passe</span></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="new_password">Nouveau mot de passe</label>
                                <input class="form-control" type="password" id="new_password"
                                       name="new_password" placeholder="Laisser vide pour ne pas changer"
                                       autocomplete="new-password">
                                <span class="form-hint">Min. 8 chars, 1 majuscule, 1 chiffre</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirmer</label>
                                <input class="form-control" type="password" id="confirm_password"
                                       name="confirm_password" placeholder="Répétez le nouveau mot de passe"
                                       autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">💾 Sauvegarder les modifications</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
