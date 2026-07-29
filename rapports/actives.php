<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_debut, g.date_fin,
               DATEDIFF(g.date_fin, CURDATE()) AS jours_restants
        FROM garanties g
        JOIN marches m ON g.marche_id = m.id
        JOIN societes s ON m.societe_id = s.id
        WHERE g.date_fin >= CURDATE()
        ORDER BY g.date_fin ASC";
$result = mysqli_query($conn, $sql);

$garanties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $garanties[] = $row;
}

function getStatutBadge($jours_restants)
{
    if ($jours_restants <= SEUIL_ALERTE) {
        return ['label' => 'Alerte', 'class' => 'badge-alerte'];
    } elseif ($jours_restants <= SEUIL_BIENTOT) {
        return ['label' => 'Bientôt', 'class' => 'badge-bientot'];
    } else {
        return ['label' => 'OK', 'class' => 'badge-ok'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garanties actives - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroc-vert: #006233; --maroc-vert-dark: #004422; --maroc-rouge: #c1272d; --maroc-or: #c8a75e;
            --dark-bg: #0d1f16; --bg-body: #f7f5f0; --text-muted: #6b6558;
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
        .sidebar .nav-link { color: #c9d1c7; padding: 11px 14px; border-radius: 8px; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; margin-bottom: 4px; text-decoration: none; transition: all 0.2s ease; }
        .sidebar .nav-link i { font-size: 1.05rem; width: 20px; text-align: center; }
        .sidebar .nav-link:hover { background-color: rgba(200, 167, 94, 0.15); color: #fff; }
        .sidebar .nav-link.active { background: var(--maroc-vert); color: #fff; box-shadow: 0 4px 12px rgba(0, 98, 51, 0.4); border-left: 3px solid var(--maroc-or); }
        .sidebar .nav-link.text-danger { color: #e08a8a !important; }
        .main-content { flex: 1; padding: 30px 36px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 12px rgba(13, 31, 22, 0.08); }
        .table thead th { color: #fff; background: var(--maroc-vert); font-weight: 700; font-size: 0.75rem; text-transform: uppercase; padding: 12px 10px; }
        .table tbody td { padding: 14px 10px; vertical-align: middle; font-size: 0.9rem; border-bottom: 1px solid #f1efe8; }
        .badge-statut { font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 4px; }
        .badge-ok { background: #dcfce7; color: #15803d; }
        .badge-bientot { background: #fdf1d8; color: #92600a; }
        .badge-alerte { background: #fbe3e4; color: #a3181e; }
        .btn-export { border-radius: 8px; font-weight: 700; padding: 9px 16px; font-size: 0.85rem; }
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
            <li><a class="nav-link" href="../notifications/index.php"><i class="bi bi-bell"></i>Notifications</a></li>
            <li><a class="nav-link active" href="actives.php"><i class="bi bi-bar-chart"></i>Rapports</a></li>
            <li><a class="nav-link" href="../utilisateurs/index.php"><i class="bi bi-people"></i>Utilisateurs</a></li>
            <li class="mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="page-title mb-0">Garanties actives</h3>
            <div class="d-flex gap-2">
                <a href="exel.php?type=actives" class="btn btn-success btn-export"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                <a href="pdf.php?type=actives" class="btn btn-danger btn-export"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>N° Marché</th><th>Objet</th><th>Société</th><th>Date début</th><th>Date fin</th><th>Jours restants</th><th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($garanties as $g): 
                            $badge = getStatutBadge($g['jours_restants']); ?>
                        <tr>
                            <td><?= htmlspecialchars($g['numero']) ?></td>
                            <td><?= htmlspecialchars($g['objet']) ?></td>
                            <td><?= htmlspecialchars($g['societe']) ?></td>
                            <td><?= date('d/m/Y', strtotime($g['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($g['date_fin'])) ?></td>
                            <td><?= $g['jours_restants'] ?> jours</td>
                            <td><span class="badge-statut <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($garanties)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Aucune garantie active.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>