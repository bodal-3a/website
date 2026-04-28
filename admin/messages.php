<?php
/**
 * ScootBladi — Admin Messages
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$auth_instance->requireAdmin();

// Mark all as read when page opened
$conn->query("UPDATE messages SET is_read=1 WHERE is_read=0");

// Delete message
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM messages WHERE id=$did");
    header('Location: /scooter-rental/admin/messages.php?deleted=1');
    exit();
}

// Fetch all messages
$messages = [];
$r = $conn->query("SELECT m.*, u.email as user_email FROM messages m LEFT JOIN users u ON m.user_id=u.id ORDER BY m.created_at DESC");
if ($r) while ($row = $r->fetch_assoc()) $messages[] = $row;

$unreadCount = 0;
$msgQ  = $conn->query("SELECT COUNT(*) as c FROM messages WHERE is_read=0"); 
$unreadCount = $msgQ ? $msgQ->fetch_assoc()['c'] : 0;

$pageTitle = 'Messages — Admin ScootBladi';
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
</head>
<body>
<div class="app-layout">
<aside class="sidebar" style="position:fixed;height:100vh;">
  <div class="sidebar-logo">
    <img src="/scooter-rental/assets/images/logo.png" alt="ScootBladi" style="height:32px;" onerror="this.style.display='none'">
    <div class="app-name">ScootBladi Admin</div>
  </div>
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Tableau de bord</div>
    <a href="/scooter-rental/admin/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/admin/scooters.php" class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php" class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/stats.php" class="sidebar-link">📈 Statistiques</a>
    <a href="/scooter-rental/admin/messages.php" class="sidebar-link active">💬 Messages</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Navigation</div>
    <a href="/scooter-rental/" class="sidebar-link">🏠 Site public</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <h1 class="page-title">💬 Messages Support</h1>
  <p class="page-desc"><?= count($messages) ?> message(s) reçu(s) — Tous marqués comme lus</p>

  <?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success alert-auto-dismiss">✅ Message supprimé.</div>
  <?php endif; ?>

  <?php if (empty($messages)): ?>
    <div class="card" style="padding:60px 24px;text-align:center;">
      <div style="font-size:4rem;margin-bottom:16px;">📭</div>
      <h3 style="margin-bottom:8px;">Aucun message</h3>
      <p style="color:var(--text-3);">Vous recevrez ici les messages des utilisateurs via le formulaire de contact.</p>
    </div>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <?php foreach ($messages as $msg): ?>
      <div class="card animate-in" style="<?= !$msg['is_read'] ? 'border-color:var(--green);' : '' ?>">
        <div class="card-header" style="align-items:flex-start;flex-direction:column;gap:8px;">
          <div style="width:100%;display:flex;align-items:center;justify-content:space-between;gap:16px;">
            <div>
              <span style="font-weight:700;color:var(--text);">
                <?= htmlspecialchars($msg['name']) ?>
              </span>
              <span style="color:var(--text-3);font-size:.82rem;margin-left:10px;"><?= htmlspecialchars($msg['email']) ?></span>
              <?php if (!$msg['is_read']): ?>
                <span class="badge badge-green" style="margin-left:8px;">NOUVEAU</span>
              <?php endif; ?>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
              <span style="font-size:.8rem;color:var(--text-3);"><?= formatDate($msg['created_at']) ?></span>
              <a href="mailto:<?= htmlspecialchars($msg['email']) ?>?subject=Re: <?= htmlspecialchars($msg['subject'] ?? 'Votre message') ?>"
                 class="btn btn-outline btn-sm">✉️ Répondre</a>
              <a href="/scooter-rental/admin/messages.php?delete=<?= $msg['id'] ?>"
                 class="btn btn-danger btn-sm"
                 data-confirm="Supprimer ce message définitivement ?">🗑️</a>
            </div>
          </div>
          <?php if ($msg['subject']): ?>
          <div style="font-size:.85rem;font-weight:600;color:var(--text-2);">📌 <?= htmlspecialchars($msg['subject']) ?></div>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <p style="font-size:.9rem;color:var(--text-2);line-height:1.7;white-space:pre-wrap;"><?= htmlspecialchars($msg['message']) ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
