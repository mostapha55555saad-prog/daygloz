<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties");
$total_garanties = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin > DATE_ADD(CURDATE(), INTERVAL 15 DAY)");
$garanties_en_cours = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$echeances_a_venir = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin < CURDATE()");
$garanties_expirees = mysqli_fetch_assoc($result)['total'];

$pct_en_cours = $total_garanties > 0 ? round(($garanties_en_cours / $total_garanties) * 100) : 0;
$pct_a_venir  = $total_garanties > 0 ? round(($echeances_a_venir / $total_garanties) * 100) : 0;
$pct_expirees = $total_garanties > 0 ? round(($garanties_expirees / $total_garanties) * 100) : 0;

$sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_fin,
               DATEDIFF(g.date_fin, CURDATE()) AS jours_restants
        FROM garanties g
        JOIN marches m ON g.marche_id = m.id
        JOIN societes s ON m.societe_id = s.id
        WHERE g.date_fin >= CURDATE()
        ORDER BY g.date_fin ASC
        LIMIT 5";
$result = mysqli_query($conn, $sql);
$echeances = [];
while ($row = mysqli_fetch_assoc($result)) {
    $echeances[] = $row;
}

function getStatutBadge($jours_restants)
{
    if ($jours_restants <= SEUIL_ALERTE) {
        return ['label' => 'Alerte (≤ 7 jours)', 'class' => 'badge-alerte'];
    } elseif ($jours_restants <= SEUIL_BIENTOT) {
        return ['label' => 'Bientôt (≤ 15 jours)', 'class' => 'badge-bientot'];
    } else {
        return ['label' => 'OK', 'class' => 'badge-ok'];
    }
}

$sql = "SELECT * FROM notifications ORDER BY date_creation DESC LIMIT 3";
$result = mysqli_query($conn, $sql);
$notifications = [];
while ($row = mysqli_fetch_assoc($result)) {
    $notifications[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --maroc-vert: #006233; --maroc-vert-dark: #004422; --maroc-rouge: #c1272d; --maroc-or: #c8a75e;
            --success: #16a34a; --warning: #b8860b; --danger: #c1272d;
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
        .topbar h3 { color: var(--dark-bg); font-weight: 700; }
        .user-chip { display: flex; align-items: center; gap: 8px; background: #fff; padding: 6px 16px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); font-weight: 700; font-size: 0.88rem; border: 1px solid var(--maroc-or); color: var(--maroc-vert-dark); }
        .icon-btn { width: 40px; height: 40px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 4px rgba(0,0,0,0.08); color: var(--maroc-rouge); border: 1px solid #e5ddc8; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 12px rgba(13, 31, 22, 0.08); }
        .stat-card { border-top: 4px solid transparent; transition: transform 0.15s ease; background: #fff; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card.border-primary { border-top-color: var(--maroc-vert); }
        .stat-card.border-success { border-top-color: var(--success); }
        .stat-card.border-warning { border-top-color: var(--warning); }
        .stat-card.border-danger { border-top-color: var(--maroc-rouge); }
        .icon-box { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .icon-box.bg-primary-subtle { background: #e6f2ec; color: var(--maroc-vert); }
        .icon-box.bg-success-subtle { background: #dcfce7; color: var(--success); }
        .icon-box.bg-warning-subtle { background: #fdf1d8; color: var(--warning); }
        .icon-box.bg-danger-subtle { background: #fbe3e4; color: var(--maroc-rouge); }
        .stat-number { font-size: 2rem; font-weight: 700; color: var(--dark-bg); font-family: 'Playfair Display', serif; }
        .stat-label { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 4px; font-weight: 600; }
        .stat-link { font-size: 0.8rem; font-weight: 700; text-decoration: none; }
        .table { margin-bottom: 0; }
        .table thead th { color: #fff; background: var(--maroc-vert); font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; padding: 12px 10px; }
        .table thead tr th:first-child { border-top-left-radius: 8px; }
        .table thead tr th:last-child { border-top-right-radius: 8px; }
        .table tbody td { padding: 14px 10px; vertical-align: middle; font-size: 0.9rem; border-bottom: 1px solid #f1efe8; }
        .badge-statut { font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 4px; }
        .badge-ok { background: #dcfce7; color: #15803d; }
        .badge-bientot { background: #fdf1d8; color: #92600a; }
        .badge-alerte { background: #fbe3e4; color: #a3181e; }
        .section-heading { font-family: 'Playfair Display', serif; font-weight: 700; color: var(--dark-bg); border-bottom: 2px solid var(--maroc-or); padding-bottom: 8px; margin-bottom: 16px; display: inline-block; }
    </style>
</head>
<body>
<div class="app-wrapper">

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-box">
                <img src="<?= $logo_url ?>" alt="Logo">
            </div>
            <div class="brand-text">Gestion des<br>Garanties</div>
            <div class="brand-sub">Royaume du Maroc</div>
        </div>
        <ul class="sidebar-nav">
            <li><a class="nav-link active" href="index.php"><i class="bi bi-house"></i>Tableau de bord</a></li>
            <li><a class="nav-link" href="../marches/index.php"><i class="bi bi-file-earmark-text"></i>Marchés</a></li>
            <li><a class="nav-link" href="../calendrier/index.php"><i class="bi bi-calendar3"></i>Calendrier</a></li>
            <li>
                <a class="nav-link" href="../notifications/index.php">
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

    <!-- Main content -->
    <div class="main-content">
        <div class="topbar">
            <h3 class="mb-0">Tableau de bord</h3>
            <div class="d-flex align-items-center gap-3">
                <a href="../notifications/index.php" class="icon-btn"><i class="bi bi-bell"></i></a>
                <div class="user-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars(strtoupper($_SESSION['user_nom'])) ?></div>
            </div>
        </div>

        <!-- Cartes statistiques -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card border-primary">
                    <div class="card-body d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Total des garanties</p>
                            <div class="stat-number"><?= $total_garanties ?></div>
                            <a href="../marches/index.php" class="stat-link" style="color:var(--maroc-vert)">Voir toutes <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="icon-box bg-primary-subtle"><i class="bi bi-shield"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-success">
                    <div class="card-body d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Garanties en cours</p>
                            <div class="stat-number"><?= $garanties_en_cours ?></div>
                            <a href="../rapports/actives.php" class="stat-link text-success">Voir toutes <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="icon-box bg-success-subtle"><i class="bi bi-check-circle"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-warning">
                    <div class="card-body d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Échéances à venir</p>
                            <div class="stat-number"><?= $echeances_a_venir ?></div>
                            <span class="stat-link text-muted">Dans les 30 prochains jours</span>
                        </div>
                        <div class="icon-box bg-warning-subtle"><i class="bi bi-calendar-event"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card border-danger">
                    <div class="card-body d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Garanties expirées</p>
                            <div class="stat-number"><?= $garanties_expirees ?></div>
                            <a href="../rapports/expires.php" class="stat-link" style="color:var(--maroc-rouge)">Voir toutes <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="icon-box bg-danger-subtle"><i class="bi bi-x-circle"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Échéances -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h6 class="section-heading">Échéances prochaines (30 jours)</h6>
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>N° Marché</th>
                                    <th>Objet</th>
                                    <th>Société</th>
                                    <th>Date fin garantie</th>
                                    <th>Jours restants</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($echeances as $e): 
                                    $badge = getStatutBadge($e['jours_restants']); ?>
                                <tr>
                                    <td><?= htmlspecialchars($e['numero']) ?></td>
                                    <td><?= htmlspecialchars($e['objet']) ?></td>
                                    <td><?= htmlspecialchars($e['societe']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($e['date_fin'])) ?></td>
                                    <td><?= $e['jours_restants'] ?> jours</td>
                                    <td><span class="badge-statut <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($echeances)): ?>
                                <tr><td colspan="6" class="text-center text-muted">Aucune échéance à venir.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <a href="../marches/index.php" class="small" style="color:var(--maroc-vert); font-weight:600;">Voir toutes les échéances <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- Donut + notifications -->
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="section-heading">Statut des garanties</h6>
                        <canvas id="donutStatuts" height="180"></canvas>
                        <ul class="list-unstyled mt-3 small">
                            <li><span class="badge bg-success">&nbsp;</span> En cours — <?= $garanties_en_cours ?> (<?= $pct_en_cours ?>%)</li>
                            <li><span class="badge" style="background:var(--warning);">&nbsp;</span> Échéances à venir — <?= $echeances_a_venir ?> (<?= $pct_a_venir ?>%)</li>
                            <li><span class="badge" style="background:var(--maroc-rouge);">&nbsp;</span> Expirées — <?= $garanties_expirees ?> (<?= $pct_expirees ?>%)</li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h6 class="section-heading" style="font-size:1rem;">Notifications</h6>
                            <a href="../notifications/index.php" class="small" style="color:var(--maroc-vert); font-weight:600;">Voir toutes</a>
                        </div>
                        <?php foreach ($notifications as $n): ?>
                        <div class="border-bottom py-2">
                            <p class="mb-0 small"><?= htmlspecialchars($n['message']) ?></p>
                            <span class="text-muted" style="font-size:0.75rem;"><?= date('d/m/Y', strtotime($n['date_creation'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($notifications)): ?>
                        <p class="text-muted small mb-0">Aucune notification.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const ctx = document.getElementById('donutStatuts');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['En cours', 'Échéances à venir', 'Expirées'],
        datasets: [{
            data: [<?= $garanties_en_cours ?>, <?= $echeances_a_venir ?>, <?= $garanties_expirees ?>],
            backgroundColor: ['#16a34a', '#b8860b', '#c1272d'],
            borderWidth: 0
        }]
    },
    options: {
        cutout: '70%',
        plugins: { legend: { display: false } }
    }
});
</script>
<?php if ($nb_notifications > 0): ?>
<script>
function jouerSonAlerte() {
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioCtx.createOscillator();
    const gainNode = audioCtx.createGain();

    oscillator.connect(gainNode);
    gainNode.connect(audioCtx.destination);

    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(880, audioCtx.currentTime);
    gainNode.gain.setValueAtTime(0.3, audioCtx.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.5);

    oscillator.start(audioCtx.currentTime);
    oscillator.stop(audioCtx.currentTime + 0.5);
}

if (!sessionStorage.getItem('son_notif_joue')) {
    jouerSonAlerte();
    sessionStorage.setItem('son_notif_joue', 'true');
}
</script>
<?php endif; ?>
</body>
</html>