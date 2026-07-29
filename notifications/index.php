<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

// --- Notifications ≤ 30 jours (liste complète affichée) ---
$sql = "SELECT g.id, m.numero, m.objet, s.nom AS societe, g.date_fin,
               DATEDIFF(g.date_fin, CURDATE()) AS jours_restants
        FROM garanties g
        JOIN marches m ON g.marche_id = m.id
        JOIN societes s ON m.societe_id = s.id
        WHERE g.date_fin <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY g.date_fin ASC";
$result = mysqli_query($conn, $sql);

$alertes = [];
while ($row = mysqli_fetch_assoc($result)) {
    $alertes[] = $row;
}

$totalAlertes = count($alertes);

// --- Compter les notifications actives pour le badge sidebar (≤ 15 jours) ---
$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

function getStatutBadge($jours_restants)
{
    if ($jours_restants < 0) {
        return ['label' => 'Expirée', 'class' => 'badge-expiree', 'icon' => 'bi-x-circle-fill'];
    } elseif ($jours_restants <= SEUIL_ALERTE) {
        return ['label' => 'Alerte (≤ 7 jours)', 'class' => 'badge-alerte', 'icon' => 'bi-exclamation-triangle-fill'];
    } else {
        return ['label' => 'Bientôt (≤ 15 jours)', 'class' => 'badge-bientot', 'icon' => 'bi-clock-fill'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centre de Notifications - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroc-vert: #006233; --maroc-vert-dark: #004422; --maroc-rouge: #c1272d; --maroc-or: #c8a75e;
            --success: #16a34a; --warning: #b8860b; --dark-bg: #0d1f16; --bg-body: #f7f5f0; --text-muted: #6b6558;
        }
        * { box-sizing: border-box; }
        body { background-color: var(--bg-body); font-family: 'Cairo', sans-serif; margin: 0; }
        h1, h2, h3, h4, h5, h6, .brand-text { font-family: 'Playfair Display', Georgia, serif; }
        .app-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 270px; background: linear-gradient(180deg, var(--dark-bg) 0%, #071309 100%); padding: 0; position: sticky; top: 0; height: 100vh; overflow-y: auto; border-right: 3px solid var(--maroc-or); }
        .sidebar-brand { display: flex; flex-direction: column; align-items: center; text-align: center; color: #fff; padding: 32px 18px 24px; border-bottom: 1px solid rgba(200, 167, 94, 0.25); }
        .sidebar-brand .logo-box { width: 78px; height: 78px; border-radius: 50%; overflow: hidden; flex-shrink: 0; background: #fff; display: flex; align-items: center; justify-content: center; border: 3px solid var(--maroc-or); box-shadow: 0 4px 14px rgba(0,0,0,0.35); margin-bottom: 12px; padding: 6px; }
        .sidebar-brand .logo-box img { width: 100%; height: 100%; object-fit: contain; }
        .sidebar-brand .brand-text { font-size: 1.15rem; font-weight: 700; line-height: 1.3; color: #fff; }
        .sidebar-brand .brand-sub { font-size: 0.75rem; color: var(--maroc-or); letter-spacing: 0.08em; text-transform: uppercase; margin-top: 4px; font-family: 'Cairo', sans-serif; }
        .sidebar-nav { padding: 20px 16px; list-style: none; margin: 0; }
        .sidebar .nav-link { color: #c9d1c7; padding: 11px 14px; border-radius: 8px; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; margin-bottom: 4px; text-decoration: none; transition: all 0.2s ease; position: relative; }
        .sidebar .nav-link i { font-size: 1.05rem; width: 20px; text-align: center; }
        .sidebar .nav-link:hover { background-color: rgba(200, 167, 94, 0.15); color: #fff; }
        .sidebar .nav-link.active { background: var(--maroc-vert); color: #fff; box-shadow: 0 4px 12px rgba(0, 98, 51, 0.4); border-left: 3px solid var(--maroc-or); }
        .sidebar .nav-link.text-danger { color: #e08a8a !important; }
        .nav-badge {
            margin-left: auto;
            background: var(--maroc-rouge);
            color: #fff;
            font-size: 0.72rem;
            font-weight: 700;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .main-content { flex: 1; padding: 30px 36px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; padding-bottom: 18px; border-bottom: 2px solid var(--maroc-or); }
        .user-chip { display: flex; align-items: center; gap: 8px; background: #fff; padding: 6px 16px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); font-weight: 700; font-size: 0.88rem; border: 1px solid var(--maroc-or); color: var(--maroc-vert-dark); }
        .avatar-circle { width: 34px; height: 34px; border-radius: 50%; background: var(--maroc-vert); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 12px rgba(13, 31, 22, 0.08); }
        .total-chip { background: #e6f2ec; color: var(--maroc-vert); font-weight: 700; font-size: 0.85rem; padding: 8px 18px; border-radius: 6px; border: 1px solid var(--maroc-vert); }
        .badge-statut { font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 4px; }
        .badge-bientot { background: #fdf1d8; color: #92600a; }
        .badge-alerte { background: #fbe3e4; color: #a3181e; }
        .badge-expiree { background: var(--maroc-rouge); color: #fff; }
        .notif-item { display: flex; align-items: center; gap: 14px; padding: 16px; border: 1px solid #e5ddc8; border-radius: 8px; margin-bottom: 10px; transition: box-shadow 0.15s ease; }
        .notif-item:hover { box-shadow: 0 2px 8px rgba(13,31,22,0.08); }
        .notif-icon { width: 42px; height: 42px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
        .notif-icon.expiree { background: #fbe3e4; color: var(--maroc-rouge); }
        .notif-icon.alerte { background: #fbe3e4; color: #a3181e; }
        .notif-icon.bientot { background: #fdf1d8; color: #92600a; }
        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-icon { width: 70px; height: 70px; border-radius: 50%; background: #dcfce7; color: var(--success); display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 20px; }
        .page-title { color: var(--dark-bg); font-weight: 700; }
    </style>
</head>
<body>
<div class="app-wrapper">
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-box"><img src="<?= $logo_url ?>" alt="Logo"></div>
            <div class="brand-text">Gestion des<br>Garanties</div>
            <div class="brand-sub">Royaume du Maroc</div>
        </div>
        <ul class="sidebar-nav">
            <li><a class="nav-link" href="../dashboard/index.php"><i class="bi bi-house"></i>Tableau de bord</a></li>
            <li><a class="nav-link" href="../marches/index.php"><i class="bi bi-file-earmark-text"></i>Marchés</a></li>
            <li><a class="nav-link" href="../garanties/calendrier.php"><i class="bi bi-calendar3"></i>Calendrier</a></li>
            <li>
                <a class="nav-link active" href="index.php">
                    <i class="bi bi-bell"></i>Notifications
                    <?php if ($nb_notifications > 0): ?>
                    <span class="nav-badge"><?= $nb_notifications ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a class="nav-link" href="../rapports/actives.php"><i class="bi bi-bar-chart"></i>Rapports</a></li>
            <li><a class="nav-link" href="../utilisateurs/index.php"><i class="bi bi-people"></i>Utilisateurs</a></li>
            <li class="mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="topbar">
            <h3 class="page-title mb-0">Centre de Notifications</h3>
            <div class="user-chip">
                <span><?= htmlspecialchars($_SESSION['user_nom']) ?></span>
                <div class="avatar-circle"><?= strtoupper(substr($_SESSION['user_nom'], 0, 1)) ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h5 class="fw-bold mb-1">Alertes actives</h5>
                        <p class="text-muted mb-0 small">Garanties arrivant à échéance d'ici 30 jours ou déjà dépassées.</p>
                    </div>
                    <span class="total-chip"><?= $totalAlertes ?> alerte<?= $totalAlertes > 1 ? 's' : '' ?> au total</span>
                </div>

                <?php if (empty($alertes)): ?>
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-check-lg"></i></div>
                        <h5 class="fw-bold mb-2">Aucune alerte</h5>
                        <p class="text-muted mb-0">Toutes vos garanties sont en cours de validité pour les 30 prochains jours.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($alertes as $a): 
                        $badge = getStatutBadge($a['jours_restants']);
                        $iconClass = $a['jours_restants'] < 0 ? 'expiree' : ($a['jours_restants'] <= SEUIL_ALERTE ? 'alerte' : 'bientot'); ?>
                    <div class="notif-item">
                        <div class="notif-icon <?= $iconClass ?>"><i class="bi <?= $badge['icon'] ?>"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">Marché N° <?= htmlspecialchars($a['numero']) ?> — <?= htmlspecialchars($a['objet']) ?></div>
                            <div class="text-muted small">
                                <?= htmlspecialchars($a['societe']) ?> ·
                                <?php if ($a['jours_restants'] < 0): ?>
                                    Expirée depuis <?= abs($a['jours_restants']) ?> jour(s) (<?= date('d/m/Y', strtotime($a['date_fin'])) ?>)
                                <?php else: ?>
                                    Expire le <?= date('d/m/Y', strtotime($a['date_fin'])) ?> (dans <?= $a['jours_restants'] ?> jour<?= $a['jours_restants'] > 1 ? 's' : '' ?>)
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="badge-statut <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>