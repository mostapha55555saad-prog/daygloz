<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

$sql = "SELECT g.date_fin, m.numero AS numero_marche, m.objet, s.nom AS societe
        FROM garanties g
        JOIN marches m ON g.marche_id = m.id
        JOIN societes s ON m.societe_id = s.id";
$result = mysqli_query($conn, $sql);

$garanties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $garanties[] = $row;
}

$echeances_par_date = [];
foreach ($garanties as $g) {
    $echeances_par_date[$g['date_fin']][] = $g;
}

$annee = isset($_GET['annee']) ? (int)$_GET['annee'] : (int)date('Y');
$mois = isset($_GET['mois']) ? (int)$_GET['mois'] : (int)date('m');

$premier_jour_du_mois = mktime(0, 0, 0, $mois, 1, $annee);
$nombre_jours = date('t', $premier_jour_du_mois);
$jour_semaine_debut = date('N', $premier_jour_du_mois);

$prev_mois = $mois - 1;
$prev_annee = $annee;
if ($prev_mois == 0) { $prev_mois = 12; $prev_annee--; }

$next_mois = $mois + 1;
$next_annee = $annee;
if ($next_mois == 13) { $next_mois = 1; $next_annee++; }

$nom_mois = ["", "Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"];

function statutInfo($date_fin) {
    $jours = (strtotime($date_fin) - time()) / 86400;
    if ($jours < 0)   return ['bg-red-50 border-red-500 text-red-900', 'Expirée'];
    if ($jours <= 7)  return ['bg-red-50 border-red-500 text-red-900', 'Alerte'];
    if ($jours <= 15) return ['bg-amber-50 border-amber-500 text-amber-900', 'Bientôt'];
    return ['bg-emerald-50 border-emerald-500 text-emerald-900', 'OK'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendrier des échéances - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroc-vert: #006233; --maroc-vert-dark: #004422; --maroc-rouge: #c1272d; --maroc-or: #c8a75e;
            --dark-bg: #0d1f16; --bg-body: #f7f5f0;
        }
        body { font-family: 'Cairo', -apple-system, sans-serif; background-color: var(--bg-body); }
        h1, h2, .brand-text { font-family: 'Playfair Display', Georgia, serif; }
        .cal-cell { transition: background-color .15s ease; }
        .cal-cell:hover { background-color: #f8fafc; }
        .echeance-chip { transition: transform .15s ease, box-shadow .15s ease; }
        .echeance-chip:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        .sidebar-maroc { background: linear-gradient(180deg, var(--dark-bg) 0%, #071309 100%); border-right: 3px solid var(--maroc-or); }
        .sidebar-brand-maroc { border-bottom: 1px solid rgba(200, 167, 94, 0.25); }
        .logo-box-maroc { border: 3px solid var(--maroc-or); box-shadow: 0 4px 14px rgba(0,0,0,0.35); }
        .brand-sub-maroc { color: var(--maroc-or); letter-spacing: 0.08em; }
        .nav-link-maroc { color: #c9d1c7; transition: all 0.2s ease; position: relative; }
        .nav-link-maroc:hover { background-color: rgba(200, 167, 94, 0.15); color: #fff; }
        .nav-link-maroc.active { background: var(--maroc-vert); color: #fff; box-shadow: 0 4px 12px rgba(0, 98, 51, 0.4); border-left: 3px solid var(--maroc-or); }
        .nav-badge { margin-left: auto; background: var(--maroc-rouge); color: #fff; font-size: 0.72rem; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .header-maroc { border-bottom: 2px solid var(--maroc-or); }
        .today-badge { background: var(--maroc-vert) !important; }
    </style>
</head>
<body class="bg-slate-50 flex min-h-screen">

    <div class="sidebar-maroc w-64 text-white flex flex-col p-0 shrink-0">
        <div class="sidebar-brand-maroc flex flex-col items-center text-center px-4 py-8">
            <div class="logo-box-maroc w-20 h-20 rounded-full overflow-hidden bg-white flex items-center justify-center p-1.5 mb-3">
                <img src="<?= $logo_url ?>" alt="Logo" class="w-full h-full object-contain">
            </div>
            <p class="brand-text font-bold text-lg leading-tight">Gestion des<br>Garanties</p>
            <p class="brand-sub-maroc text-[11px] uppercase mt-1">Royaume du Maroc</p>
        </div>
        <nav class="p-4 space-y-1">
            <a href="../dashboard/index.php" class="nav-link-maroc flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-house w-4"></i> <span>Tableau de bord</span>
            </a>
            <a href="../marches/index.php" class="nav-link-maroc flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-file-lines w-4"></i> <span>Marchés</span>
            </a>
            <a href="index.php" class="nav-link-maroc active flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-calendar-days w-4"></i> <span>Calendrier</span>
            </a>
            <a href="../notifications/index.php" class="nav-link-maroc flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-bell w-4"></i> <span>Notifications</span>
                <?php if ($nb_notifications > 0): ?>
                <span class="nav-badge"><?= $nb_notifications ?></span>
                <?php endif; ?>
            </a>
            <a href="../rapports/actives.php" class="nav-link-maroc flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-chart-column w-4"></i> <span>Rapports</span>
            </a>
            <a href="../utilisateurs/index.php" class="nav-link-maroc flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm">
                <i class="fa-solid fa-users w-4"></i> <span>Utilisateurs</span>
            </a>
            <a href="../auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-red-300 hover:bg-slate-800 transition text-sm mt-6">
                <i class="fa-solid fa-right-from-bracket w-4"></i> <span>Déconnexion</span>
            </a>
        </nav>
    </div>

    <div class="flex-1 flex flex-col">
        <header class="header-maroc bg-white/80 backdrop-blur h-16 flex items-center justify-between px-8">
            <h1 class="text-xl font-bold text-slate-800">Calendrier des échéances</h1>
        </header>

        <main class="p-8 max-w-6xl w-full mx-auto">

            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-3">
                    <a href="?annee=<?= $prev_annee ?>&mois=<?= $prev_mois ?>"
                       class="w-9 h-9 flex items-center justify-center bg-white border border-slate-200 rounded-full hover:bg-slate-50 hover:border-yellow-600 transition shadow-sm text-slate-600">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </a>
                    <h2 class="text-xl font-bold text-slate-800 min-w-[180px] text-center"><?= $nom_mois[$mois] . " " . $annee ?></h2>
                    <a href="?annee=<?= $next_annee ?>&mois=<?= $next_mois ?>"
                       class="w-9 h-9 flex items-center justify-center bg-white border border-slate-200 rounded-full hover:bg-slate-50 hover:border-yellow-600 transition shadow-sm text-slate-600">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </a>
                </div>
                <a href="index.php" class="bg-white border border-slate-200 text-sm font-medium text-slate-600 px-4 py-2 rounded-lg hover:bg-slate-50 transition shadow-sm">
                    <i class="fa-regular fa-calendar-check mr-1"></i> Aujourd'hui
                </a>
            </div>

            <div class="flex items-center gap-5 mb-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Alerte / Expirée</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Bientôt</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> OK</span>
            </div>

            <div class="bg-white rounded-2xl shadow-md border border-slate-200 overflow-hidden">
                <div class="grid grid-cols-7" style="background: #006233;">
                    <?php foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $j): ?>
                    <div class="text-center text-xs font-bold text-white uppercase py-3 tracking-wide"><?= $j ?></div>
                    <?php endforeach; ?>
                </div>

                <div class="grid grid-cols-7 text-sm">
                    <?php
                    for ($i = 1; $i < $jour_semaine_debut; $i++) {
                        echo '<div class="border border-slate-100 bg-slate-50/60 min-h-[110px]"></div>';
                    }

                    for ($jour = 1; $jour <= $nombre_jours; $jour++) {
                        $date_str = sprintf("%04d-%02d-%02d", $annee, $mois, $jour);
                        $est_aujourdhui = ($date_str == date('Y-m-d'));
                        $cell_bg = $est_aujourdhui ? 'bg-yellow-50/70 ring-1 ring-inset ring-yellow-400' : 'bg-white';

                        echo '<div class="cal-cell border border-slate-100 p-2 flex flex-col min-h-[110px] ' . $cell_bg . '">';
                        echo '<div class="flex items-center justify-center mb-1">';
                        echo '<span class="w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold '
                            . ($est_aujourdhui ? 'today-badge text-white' : 'text-slate-500') . '">' . $jour . '</span>';
                        echo '</div>';

                        if (isset($echeances_par_date[$date_str])) {
                            echo '<div class="space-y-1 overflow-y-auto max-h-[70px] pr-0.5">';
                            foreach ($echeances_par_date[$date_str] as $g) {
                                [$classes, $label] = statutInfo($g['date_fin']);
                                echo '<div class="echeance-chip border-l-4 rounded-md px-2 py-1 text-[10.5px] font-medium leading-tight cursor-default ' . $classes . '" title="' . htmlspecialchars($g['objet']) . '">';
                                echo '<div class="font-bold">N° ' . htmlspecialchars($g['numero_marche']) . '</div>';
                                echo '<div class="opacity-80">' . htmlspecialchars($g['societe']) . '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                        }

                        echo '</div>';
                    }

                    $total_cellules = ($jour_semaine_debut - 1) + $nombre_jours;
                    $reste = 7 - ($total_cellules % 7);
                    if ($reste < 7) {
                        for ($i = 0; $i < $reste; $i++) {
                            echo '<div class="border border-slate-100 bg-slate-50/60 min-h-[110px]"></div>';
                        }
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>