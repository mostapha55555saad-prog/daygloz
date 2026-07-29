<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$recherche = trim($_GET['q'] ?? '');

$sql = "SELECT m.id, m.numero, m.objet, s.nom AS societe, m.date_reception,
               (SELECT g.date_fin FROM garanties g WHERE g.marche_id = m.id ORDER BY g.id DESC LIMIT 1) AS date_fin
        FROM marches m
        JOIN societes s ON m.societe_id = s.id";

if ($recherche !== '') {
    $sql .= " WHERE m.numero LIKE ? OR m.objet LIKE ? OR s.nom LIKE ? ORDER BY m.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    $like = "%$recherche%";
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql . " ORDER BY m.id DESC");
}

$marches = [];
while ($row = mysqli_fetch_assoc($result)) {
    $marches[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des marchés - <?= APP_NAME ?></title>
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
        .table thead th { color: #fff; background: var(--maroc-vert); font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; padding: 12px 10px; }
        .table thead tr th:first-child { border-top-left-radius: 8px; }
        .table thead tr th:last-child { border-top-right-radius: 8px; }
        .table tbody td { padding: 14px 10px; vertical-align: middle; font-size: 0.9rem; border-bottom: 1px solid #f1efe8; }
        .action-icon { width: 32px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; margin-right: 4px; color: var(--text-muted); text-decoration: none; transition: all 0.15s ease; }
        .action-icon:hover { background: #f1efe8; color: var(--maroc-vert); }
        .action-icon.delete:hover { color: var(--maroc-rouge); background: #fbe3e4; }
        .btn-primary { background: var(--maroc-vert); border-color: var(--maroc-vert); border-radius: 8px; font-weight: 700; padding: 10px 18px; }
        .btn-primary:hover { background: var(--maroc-vert-dark); border-color: var(--maroc-vert-dark); }
        .form-control { border-radius: 8px; border: 1px solid #e5ddc8; padding: 10px 14px; font-size: 0.9rem; }
        .form-control:focus { border-color: var(--maroc-vert); box-shadow: 0 0 0 3px rgba(0, 98, 51, 0.12); }
        .page-title { color: var(--dark-bg); font-weight: 700; border-bottom: 2px solid var(--maroc-or); padding-bottom: 10px; display: inline-block; }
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
            <li><a class="nav-link active" href="index.php"><i class="bi bi-file-earmark-text"></i>Marchés</a></li>
            <li><a class="nav-link" href="../garanties/calendrier.php"><i class="bi bi-calendar3"></i>Calendrier</a></li>
            <li><a class="nav-link" href="../notifications/index.php"><i class="bi bi-bell"></i>Notifications</a></li>
            <li><a class="nav-link" href="../rapports/actives.php"><i class="bi bi-bar-chart"></i>Rapports</a></li>
            <li><a class="nav-link" href="../utilisateurs/index.php"><i class="bi bi-people"></i>Utilisateurs</a></li>
            <li class="mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="page-title mb-0">Liste des marchés</h3>
            <a href="create.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajouter un marché</a>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="GET" class="mb-3">
                    <input type="text" name="q" class="form-control" placeholder="Rechercher un marché..." value="<?= htmlspecialchars($recherche) ?>">
                </form>

                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>N° Marché</th>
                            <th>Objet</th>
                            <th>Société</th>
                            <th>Date réception</th>
                            <th>Date fin garantie</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($marches as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['numero']) ?></td>
                            <td><?= htmlspecialchars($m['objet']) ?></td>
                            <td><?= htmlspecialchars($m['societe']) ?></td>
                            <td><?= date('d/m/Y', strtotime($m['date_reception'])) ?></td>
                            <td><?= $m['date_fin'] ? date('d/m/Y', strtotime($m['date_fin'])) : '<span class="text-muted">—</span>' ?></td>
                            <td>
                                <a href="details.php?id=<?= $m['id'] ?>" class="action-icon" title="Voir"><i class="bi bi-eye"></i></a>
                                <a href="edit.php?id=<?= $m['id'] ?>" class="action-icon" title="Modifier"><i class="bi bi-pencil"></i></a>
                                <a href="delete.php?id=<?= $m['id'] ?>" class="action-icon delete" title="Supprimer" onclick="return confirm('Confirmer la suppression ?');"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($marches)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Aucun marché trouvé.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>