<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

$erreur = '';

$societes = [];
$result = mysqli_query($conn, "SELECT id, nom FROM societes ORDER BY nom ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $societes[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero = trim($_POST['numero'] ?? '');
    $objet = trim($_POST['objet'] ?? '');
    $societe_id = (int)($_POST['societe_id'] ?? 0);
    $nouvelle_societe = trim($_POST['nouvelle_societe'] ?? '');
    $date_reception = $_POST['date_reception'] ?? '';
    $duree_mois = (int)($_POST['duree_mois'] ?? 0);
    $observation = trim($_POST['observation'] ?? '');

    if ($numero === '' || $objet === '' || $date_reception === '' || $duree_mois <= 0) {
        $erreur = "Veuillez remplir tous les champs obligatoires.";
    } elseif ($societe_id === 0 && $nouvelle_societe === '') {
        $erreur = "Veuillez sélectionner ou saisir une société.";
    } else {
        if ($societe_id === 0 && $nouvelle_societe !== '') {
            $stmt = mysqli_prepare($conn, "INSERT INTO societes (nom) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $nouvelle_societe);
            mysqli_stmt_execute($stmt);
            $societe_id = mysqli_insert_id($conn);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO marches (numero, objet, societe_id, date_reception) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssis", $numero, $objet, $societe_id, $date_reception);

        if (mysqli_stmt_execute($stmt)) {
            $marche_id = mysqli_insert_id($conn);

            $date_fin = date('Y-m-d', strtotime($date_reception . " +$duree_mois months"));

            $stmt = mysqli_prepare($conn, "INSERT INTO garanties (marche_id, date_debut, duree_mois, date_fin, observation) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isiss", $marche_id, $date_reception, $duree_mois, $date_fin, $observation);
            mysqli_stmt_execute($stmt);

            header('Location: index.php');
            exit;
        } else {
            $erreur = "Erreur lors de l'enregistrement.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un marché - <?= APP_NAME ?></title>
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
        .sidebar .nav-link { color: #c9d1c7; padding: 11px 14px; border-radius: 8px; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; margin-bottom: 4px; text-decoration: none; transition: all 0.2s ease; position: relative; }
        .sidebar .nav-link i { font-size: 1.05rem; width: 20px; text-align: center; }
        .sidebar .nav-link:hover { background-color: rgba(200, 167, 94, 0.15); color: #fff; }
        .sidebar .nav-link.active { background: var(--maroc-vert); color: #fff; box-shadow: 0 4px 12px rgba(0, 98, 51, 0.4); border-left: 3px solid var(--maroc-or); }
        .sidebar .nav-link.text-danger { color: #e08a8a !important; }
        .nav-badge { margin-left: auto; background: var(--maroc-rouge); color: #fff; font-size: 0.72rem; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .main-content { flex: 1; padding: 30px 36px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 12px rgba(13, 31, 22, 0.08); }
        .form-label { font-weight: 700; font-size: 0.85rem; color: var(--dark-bg); }
        .form-control, .form-select { border-radius: 8px; border: 1px solid #e5ddc8; padding: 10px 14px; font-size: 0.9rem; }
        .form-control:focus, .form-select:focus { border-color: var(--maroc-vert); box-shadow: 0 0 0 3px rgba(0, 98, 51, 0.12); }
        .btn-primary { background: var(--maroc-vert); border-color: var(--maroc-vert); border-radius: 8px; font-weight: 700; padding: 10px 18px; }
        .btn-primary:hover { background: var(--maroc-vert-dark); border-color: var(--maroc-vert-dark); }
        .btn-outline-secondary { border-radius: 8px; font-weight: 700; padding: 10px 18px; }
        .breadcrumb-muted { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 2px; }
        .page-title { color: var(--dark-bg); font-weight: 700; }
        .section-title { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1rem; color: var(--dark-bg); margin: 24px 0 14px; padding-top: 14px; border-top: 1px solid #e5ddc8; }
        .section-title:first-child { border-top: none; padding-top: 0; margin-top: 0; }
        #date_fin_preview { background: #e6f2ec; border: 1px solid var(--maroc-vert); border-radius: 8px; padding: 12px 16px; font-size: 0.88rem; color: var(--maroc-vert-dark); margin-top: 10px; }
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

    <div class="main-content">
        <p class="breadcrumb-muted mb-0">Marchés &gt; Ajouter un marché</p>
        <h3 class="page-title mb-4">Ajouter un marché et sa garantie</h3>

        <div class="card" style="max-width: 750px;">
            <div class="card-body">
                <?php if ($erreur): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                <?php endif; ?>

                <form method="POST" id="formMarche">
                    <div class="section-title">Informations du marché</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">N° Marché *</label>
                            <input type="text" name="numero" class="form-control" placeholder="Ex: 22/2024" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Société existante</label>
                            <select name="societe_id" class="form-select">
                                <option value="0">-- Sélectionner --</option>
                                <?php foreach ($societes as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ou nouvelle société</label>
                            <input type="text" name="nouvelle_societe" class="form-control" placeholder="Ex: ETP">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Objet du marché *</label>
                            <textarea name="objet" class="form-control" rows="2" placeholder="Description du marché..." required></textarea>
                        </div>
                    </div>

                    <div class="section-title">Garantie</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Date de réception *</label>
                            <input type="date" name="date_reception" id="date_reception" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Durée de la garantie (mois) *</label>
                            <input type="number" name="duree_mois" id="duree_mois" class="form-control" min="1" value="12" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observation (optionnel)</label>
                            <textarea name="observation" class="form-control" rows="2" placeholder="Remarque sur la garantie..."></textarea>
                        </div>
                        <div class="col-12">
                            <div id="date_fin_preview">
                                <i class="bi bi-calendar-check me-1"></i>
                                Date de fin de garantie estimée : <strong id="date_fin_texte">—</strong>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <a href="index.php" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const dateReception = document.getElementById('date_reception');
const dureeMois = document.getElementById('duree_mois');
const dateFinTexte = document.getElementById('date_fin_texte');

function calculerDateFin() {
    if (dateReception.value && dureeMois.value) {
        const debut = new Date(dateReception.value);
        debut.setMonth(debut.getMonth() + parseInt(dureeMois.value));
        const jour = String(debut.getDate()).padStart(2, '0');
        const mois = String(debut.getMonth() + 1).padStart(2, '0');
        const annee = debut.getFullYear();
        dateFinTexte.textContent = `${jour}/${mois}/${annee}`;
    } else {
        dateFinTexte.textContent = '—';
    }
}

dateReception.addEventListener('change', calculerDateFin);
dureeMois.addEventListener('input', calculerDateFin);
</script>
</body>
</html>