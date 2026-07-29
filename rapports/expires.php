<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://upload.wikimedia.org/wikipedia/commons/thumb/c/cc/Flag_of_Safi_province.svg/langfr-250px-Flag_of_Safi_province.svg.png";

$sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_debut, g.date_fin,
               DATEDIFF(CURDATE(), g.date_fin) AS jours_depasses
        FROM garanties g
        JOIN marches m ON g.marche_id = m.id
        JOIN societes s ON m.societe_id = s.id
        WHERE g.date_fin < CURDATE()
        ORDER BY g.date_fin DESC";
$result = mysqli_query($conn, $sql);

$garanties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $garanties[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garanties expirées - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --primary: #2563eb; --primary-dark: #1d4ed8; --danger: #dc2626; --dark-bg: #0f172a; --bg-body: #f1f5f9; --text-muted: #64748b; }
        * { box-sizing: border-box; }
        body { background-color: var(--bg-body); font-family: 'Segoe UI', Roboto, sans-serif; margin: 0; }
        .app-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, var(--dark-bg) 0%, #0b1120 100%); padding: 24px 18px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; color: #fff; font-weight: 700; font-size: 1.1rem; margin-bottom: 30px; padding: 0 6px; }
        .sidebar-brand .logo-box { width: 46px; height: 46px; border-radius: 10px; overflow: hidden; flex-shrink: 0; background: #fff; display: flex; align-items: center; justify-content: center; }
        .sidebar-brand .logo-box img { width: 100%; height: 100%; object-fit: cover; }
        .sidebar .nav-link { color: #94a3b8; padding: 11px 14px; border-radius: 10px; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; margin-bottom: 4px; text-decoration: none; transition: all 0.2s ease; }
        .sidebar .nav-link i { font-size: 1.05rem; width: 20px; text-align: center; }
        .sidebar .nav-link:hover { background-color: rgba(37, 99, 235, 0.15); color: #fff; }
        .sidebar .nav-link.active { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35); }
        .sidebar .nav-link.text-danger { color: #f87171 !important; }
        .main-content { flex: 1; padding: 30px 36px; }
        .card { border: none; border-radius: 14px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05); }
        .table thead th { color: var(--text-muted); font-weight: 600; font-size: 0.78rem; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; }
        .table tbody td { padding: 14px 10px; vertical-align: middle; font-size: 0.9rem; border-bottom: 1px solid #f1f5f9; }
        .badge-statut { font-size: 0.75rem; font-weight: 600; padding: 6px 12px; border-radius: 20px; background: var(--danger); color: #fff; }
        .btn-export { border-radius: 10px; font-weight: 600; padding: 9px 16px; font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="app-wrapper">
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-box"><img src="<?= $logo_url ?>" alt="Logo"></div>
            <div>Gestion des<br>Garanties</div>
        </div>
        <ul class="nav flex-column gap-1" style="list-style:none; padding:0;">
            <li><a class="nav-link" href="../dashboard/index.php"><i class="bi bi-house"></i>Tableau de bord</a></li>
            <li><a class="nav-link" href="../garanties/index.php"><i class="bi bi-shield"></i>Garanties</a></li>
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
            <div>
                <p class="text-muted small mb-0">Rapports &gt; Garanties expirées</p>
                <h3 class="fw-bold mb-0">Garanties expirées</h3>
            </div>
            <div class="d-flex gap-2">
                <a href="exel.php?type=expires" class="btn btn-success btn-export"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                <a href="pdf.php?type=expires" class="btn btn-danger btn-export"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>N° Marché</th>
                            <th>Objet</th>
                            <th>Société</th>
                            <th>Date début</th>
                            <th>Date fin</th>
                            <th>Jours dépassés</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($garanties as $g): ?>
                        <tr>
                            <td><?= htmlspecialchars($g['numero']) ?></td>
                            <td><?= htmlspecialchars($g['objet']) ?></td>
                            <td><?= htmlspecialchars($g['societe']) ?></td>
                            <td><?= date('d/m/Y', strtotime($g['date_debut'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($g['date_fin'])) ?></td>
                            <td><?= $g['jours_depasses'] ?> jours</td>
                            <td><span class="badge-statut">Expirée</span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($garanties)): ?>
                        <tr><td colspan="7" class="text-center text-muted">Aucune garantie expirée.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>