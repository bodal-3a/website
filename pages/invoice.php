<?php
/**
 * ============================================================
 * Facture complète : Contrat de location + Reçu de paiement
 * Une seule page imprimable / PDF
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$bookingId = (int)($_GET['id'] ?? 0);
if (!$bookingId) { redirect('pages/my-rentals.php'); }

$booking = dbFetchOne(
    "SELECT b.*,
            u.name AS user_name, u.email AS user_email, u.phone AS user_phone,
            s.model AS scooter_model, s.code AS scooter_code,
            s.location, s.max_speed, s.range_km, s.battery_level,
            s.price_hour, s.price_day,
            p.transaction_id, p.paid_at, p.status AS payment_status, p.method AS pay_method
     FROM bookings b
     JOIN users u    ON b.user_id    = u.id
     JOIN scooters s ON b.scooter_id = s.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.id = :id",
    [':id' => $bookingId]
);

if (!$booking || (!isAdmin() && $booking['user_id'] !== currentUserId())) {
    setFlash('error', 'Document introuvable.');
    redirect('pages/my-rentals.php');
}

$invoiceNo   = generateInvoiceNumber($bookingId);
$invoiceDate = date('d/m/Y');
$tva         = round($booking['total_price'] * 0.20, 2);
$htAmount    = round($booking['total_price'] - $tva, 2);
$durationLabel = $booking['duration_type'] === 'hour'
    ? $booking['duration_value'] . ' heure(s)'
    : $booking['duration_value'] . ' jour(s)';
$unitPrice = $booking['duration_type'] === 'hour' ? $booking['price_hour'] : $booking['price_day'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrat & Reçu – <?= e($invoiceNo) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; color: #1e293b; font-size: 13px; line-height: 1.5; }

        /* ── Wrapper unique ── */
        .document {
            max-width: 850px;
            margin: 24px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 40px rgba(0,0,0,.13);
            overflow: hidden;
        }

        /* ── En-tête document ── */
        .doc-header {
            background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
            color: #fff;
            padding: 32px 40px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }
        .doc-logo { }
        .doc-logo .icon { font-size: 2.6rem; display: block; }
        .doc-logo .name { font-size: 1.4rem; font-weight: 800; margin-top: 4px; }
        .doc-logo .sub  { font-size: .8rem; opacity: .75; }
        .doc-meta { text-align: right; }
        .doc-meta .ref  { font-size: 1.6rem; font-weight: 900; letter-spacing: -.02em; }
        .doc-meta .date { opacity: .8; font-size: .85rem; margin-top: 4px; }
        .doc-meta .badges { display: flex; gap: 8px; justify-content: flex-end; margin-top: 10px; flex-wrap: wrap;}
        .doc-meta .badge {
            padding: 4px 12px; border-radius: 99px; font-size: .72rem; font-weight: 700;
            background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35);
        }

        /* ── Sections ── */
        .doc-body { padding: 0 40px; }

        .section {
            padding: 24px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .section:last-child { border-bottom: none; }
        .section-title {
            font-size: .7rem; text-transform: uppercase; letter-spacing: .12em;
            color: #1a73e8; font-weight: 800; margin-bottom: 14px;
            display: flex; align-items: center; gap: 6px;
        }
        .section-title::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }

        /* ── Parties ── */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .party h4 { font-size: .75rem; font-weight: 700; color: #64748b; margin-bottom: 8px; text-transform: uppercase; letter-spacing: .05em; }
        .party p  { font-size: .88rem; line-height: 1.8; color: #334155; }
        .party strong { font-weight: 700; color: #1e293b; }

        /* ── Détails location ── */
        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }
        .detail-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
        }
        .detail-box .label { font-size: .7rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em; }
        .detail-box .value { font-weight: 700; color: #1e293b; margin-top: 3px; font-size: .9rem; }

        /* ── Tableau facture ── */
        .inv-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .inv-table th {
            background: #f8fafc; padding: 10px 14px; text-align: left;
            font-size: .7rem; text-transform: uppercase; letter-spacing: .08em;
            color: #64748b; border-bottom: 2px solid #e2e8f0;
        }
        .inv-table td { padding: 14px; border-bottom: 1px solid #f1f5f9; }
        .inv-table tfoot td { padding: 8px 14px; }
        .inv-table tfoot .total td { font-weight: 800; color: #1a73e8; font-size: 1rem; border-top: 2px solid #e2e8f0; padding-top: 12px; }

        /* ── Reçu paiement ── */
        .receipt-box {
            background: linear-gradient(135deg, #e8f5e9, #f1f8e9);
            border-radius: 12px;
            border: 2px solid #4caf50;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .receipt-icon { font-size: 2.5rem; flex-shrink: 0; }
        .receipt-info { flex: 1; }
        .receipt-info h3 { font-size: 1rem; font-weight: 800; color: #2e7d32; margin-bottom: 6px; }
        .receipt-meta { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-top: 12px; }
        .receipt-item .rl { font-size: .7rem; color: #558b2f; text-transform: uppercase; letter-spacing: .05em; }
        .receipt-item .rv { font-weight: 700; color: #1b5e20; margin-top: 2px; }
        .receipt-amount {
            text-align: right;
            font-size: 2rem;
            font-weight: 900;
            color: #2e7d32;
            flex-shrink: 0;
        }
        .receipt-amount small { display: block; font-size: .75rem; color: #558b2f; font-weight: 500; }

        /* ── Conditions ── */
        .conditions {
            background: #fafafa;
            border-radius: 8px;
            padding: 16px;
            font-size: .78rem;
            color: #64748b;
            line-height: 1.7;
            border: 1px solid #e2e8f0;
        }
        .conditions ol { padding-left: 18px; }
        .conditions li { margin-bottom: 4px; }

        /* ── Signature ── */
        .signature-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 10px;
        }
        .sig-block { border-top: 2px solid #cbd5e1; padding-top: 10px; font-size: .78rem; color: #64748b; }
        .sig-block strong { display: block; margin-bottom: 4px; color: #334155; }
        .sig-space { height: 50px; }

        /* ── Footer ── */
        .doc-footer {
            background: #0f172a;
            color: #64748b;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: .78rem;
        }
        .doc-footer strong { color: #94a3b8; }

        /* ── Boutons ── */
        .no-print {
            display: flex;
            gap: 12px;
            justify-content: center;
            padding: 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .btn-print { padding: 12px 28px; background: #1a73e8; color: #fff; border: none; border-radius: 99px; font-size: .9rem; font-weight: 700; cursor: pointer; font-family: inherit; }
        .btn-back  { padding: 12px 28px; background: #f1f5f9; color: #475569; border: none; border-radius: 99px; font-size: .9rem; font-weight: 600; cursor: pointer; font-family: inherit; }

        @media print {
            body      { background: #fff; }
            .no-print { display: none !important; }
            .document { box-shadow: none; border-radius: 0; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="document">

    <!-- ══════════════════════════════════════════════════ -->
    <!-- EN-TÊTE                                           -->
    <!-- ══════════════════════════════════════════════════ -->
    <div class="doc-header">
        <div class="doc-logo">
            <span class="icon">🛴</span>
            <div class="name"><?= APP_NAME ?></div>
            <div class="sub">Service de Location de Trottinettes Électriques</div>
        </div>
        <div class="doc-meta">
            <div class="ref"><?= e($invoiceNo) ?></div>
            <div class="date">Émis le <?= $invoiceDate ?></div>
            <div class="badges">
                <span class="badge">📄 CONTRAT</span>
                <span class="badge">🧾 FACTURE</span>
                <span class="badge">✅ REÇU</span>
            </div>
        </div>
    </div>

    <div class="doc-body">

        <!-- ══════════════════════════════════════════════ -->
        <!-- PARTIES                                       -->
        <!-- ══════════════════════════════════════════════ -->
        <div class="section">
            <div class="section-title">👥 Parties contractantes</div>
            <div class="parties">
                <div class="party">
                    <h4>Le Loueur</h4>
                    <p>
                        <strong><?= APP_NAME ?></strong><br>
                        123 Avenue de la Mobilité<br>
                        75001 Paris, France<br>
                        📞 +33 1 23 45 67 89<br>
                        ✉️ info@scooterrent.com<br>
                        SIRET : 123 456 789 00010<br>
                        N°TVA : FR12 345678900
                    </p>
                </div>
                <div class="party">
                    <h4>Le Locataire</h4>
                    <p>
                        <strong><?= e($booking['user_name']) ?></strong><br>
                        ✉️ <?= e($booking['user_email']) ?>
                        <?php if ($booking['user_phone']): ?><br>📞 <?= e($booking['user_phone']) ?><?php endif; ?><br>
                        <br>
                        <span style="font-size:.78rem;color:#64748b">Client depuis le <?= formatDate($booking['created_at'], 'd/m/Y') ?></span>
                    </p>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════ -->
        <!-- VÉHICULE & PÉRIODE                            -->
        <!-- ══════════════════════════════════════════════ -->
        <div class="section">
            <div class="section-title">🛴 Trottinette & Période de Location</div>
            <div class="details-grid">
                <div class="detail-box">
                    <div class="label">Modèle</div>
                    <div class="value">🛴 <?= e($booking['scooter_model']) ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Code véhicule</div>
                    <div class="value"><?= e($booking['scooter_code']) ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Lieu de départ</div>
                    <div class="value">📍 <?= e($booking['location']) ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Date & heure de début</div>
                    <div class="value"><?= formatDate($booking['start_time']) ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Date & heure de fin</div>
                    <div class="value"><?= $booking['end_time'] ? formatDate($booking['end_time']) : '— En cours' ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Durée totale</div>
                    <div class="value"><?= $durationLabel ?></div>
                </div>
                <div class="detail-box">
                    <div class="label">Vitesse max</div>
                    <div class="value">🚀 <?= $booking['max_speed'] ?> km/h</div>
                </div>
                <div class="detail-box">
                    <div class="label">Autonomie</div>
                    <div class="value">📏 <?= $booking['range_km'] ?> km</div>
                </div>
                <div class="detail-box">
                    <div class="label">Batterie au départ</div>
                    <div class="value">🔋 <?= $booking['battery_level'] ?>%</div>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════ -->
        <!-- FACTURE DÉTAILLÉE                             -->
        <!-- ══════════════════════════════════════════════ -->
        <div class="section">
            <div class="section-title">🧾 Détail de Facturation</div>
            <table class="inv-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Durée</th>
                        <th style="text-align:right">Prix unitaire HT</th>
                        <th style="text-align:right">Montant HT</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>Location trottinette <?= e($booking['scooter_model']) ?></strong><br>
                            <small style="color:#64748b">Réf. <?= e($booking['scooter_code']) ?> – Réservation #<?= $bookingId ?></small>
                        </td>
                        <td><?= $durationLabel ?></td>
                        <td style="text-align:right"><?= formatPrice(round($unitPrice / 1.20, 2)) ?>/<?= $booking['duration_type'] === 'hour' ? 'h' : 'j' ?></td>
                        <td style="text-align:right;font-weight:600"><?= formatPrice($htAmount) ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" style="text-align:right;color:#64748b">Sous-total HT</td><td style="text-align:right"><?= formatPrice($htAmount) ?></td></tr>
                    <tr><td colspan="3" style="text-align:right;color:#64748b">TVA 20%</td><td style="text-align:right"><?= formatPrice($tva) ?></td></tr>
                    <tr class="total"><td colspan="3" style="text-align:right">Total TTC</td><td style="text-align:right"><?= formatPrice($booking['total_price']) ?></td></tr>
                </tfoot>
            </table>
        </div>

        <!-- ══════════════════════════════════════════════ -->
        <!-- REÇU DE PAIEMENT                              -->
        <!-- ══════════════════════════════════════════════ -->
        <div class="section">
            <div class="section-title">✅ Reçu de Paiement</div>
            <div class="receipt-box">
                <div class="receipt-icon">✅</div>
                <div class="receipt-info">
                    <h3>Paiement Confirmé</h3>
                    <div class="receipt-meta">
                        <div class="receipt-item">
                            <div class="rl">Mode</div>
                            <div class="rv"><?= $booking['payment_method'] === 'card' ? '💳 Carte bancaire' : '💵 Espèces' ?></div>
                        </div>
                        <div class="receipt-item">
                            <div class="rl">Date paiement</div>
                            <div class="rv"><?= $booking['paid_at'] ? formatDate($booking['paid_at']) : formatDate($booking['start_time']) ?></div>
                        </div>
                        <div class="receipt-item">
                            <div class="rl">N° Transaction</div>
                            <div class="rv" style="font-size:.8rem"><?= e($booking['transaction_id'] ?? '–') ?></div>
                        </div>
                    </div>
                </div>
                <div class="receipt-amount">
                    <?= formatPrice($booking['total_price']) ?>
                    <small>TTC payé</small>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════ -->
        <!-- CONDITIONS GÉNÉRALES                          -->
        <!-- ══════════════════════════════════════════════ -->
        <div class="section">
            <div class="section-title">📋 Conditions Générales de Location</div>
            <div class="conditions">
                <ol>
                    <li>Le locataire s'engage à utiliser la trottinette conformément au Code de la Route et aux règlements en vigueur.</li>
                    <li>Le locataire est responsable de tout dommage causé au véhicule pendant la période de location.</li>
                    <li>La trottinette doit être restituée à l'heure convenue, en bon état de fonctionnement, à la station de départ ou agréée.</li>
                    <li>Toute prolongation de location doit être signalée à <?= APP_NAME ?> avant l'heure de fin prévue.</li>
                    <li>L'utilisation de la trottinette est strictement personnelle et ne peut être sous-louée à des tiers.</li>
                    <li>Le port du casque est fortement recommandé. <?= APP_NAME ?> décline toute responsabilité en cas d'accident.</li>
                    <li>En cas de panne ou accident, le locataire doit immédiatement contacter le service client au +33 1 23 45 67 89.</li>
                </ol>
            </div>

            <!-- Signatures -->
            <div class="signature-row" style="margin-top:20px">
                <div class="sig-block">
                    <strong>Signature du Loueur</strong>
                    <div class="sig-space"></div>
                    <div><?= APP_NAME ?> – Paris, le <?= $invoiceDate ?></div>
                </div>
                <div class="sig-block">
                    <strong>Signature du Locataire</strong>
                    <div class="sig-space"></div>
                    <div><?= e($booking['user_name']) ?> – Lu et approuvé</div>
                </div>
            </div>
        </div>

    </div><!-- /doc-body -->

    <!-- ══════════════════════════════════════════════════ -->
    <!-- PIED DE PAGE                                      -->
    <!-- ══════════════════════════════════════════════════ -->
    <div class="doc-footer">
        <div>
            <strong><?= APP_NAME ?></strong> – SIRET 123 456 789 00010 – N°TVA FR12345678900<br>
            123 Avenue de la Mobilité, 75001 Paris – info@scooterrent.com
        </div>
        <div style="text-align:right">
            Document <strong><?= e($invoiceNo) ?></strong><br>
            Conservez ce document 10 ans
        </div>
    </div>

    <!-- Boutons (masqués à l'impression) -->
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimer / Télécharger en PDF</button>
        <button class="btn-back"  onclick="history.back()">← Retour</button>
    </div>

</div><!-- /document -->

</body>
</html>
