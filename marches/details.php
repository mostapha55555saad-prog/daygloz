<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

// --- Compter les notifications actives (badge sidebar) ---
$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

$id = (int)($_GET['id'] ?? 0);

// Récupérer le marché + société
$stmt = mysqli_prepare($conn, "SELECT m.*, s.nom AS societe_nom, s.contact, s.telephone, s.email AS societe_email
                                FROM marches m
                                JOIN societes s ON m.societe_id = s.id
                                WHERE m.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$marche = mysqli_fetch_assoc($result);

if (!$marche) {
    header('Location: index.php');
    exit;
}

// Récupérer la/les garantie(s) liée(s)
$stmt = mysqli_prepare($conn, "SELECT *, DATEDIFF(date_fin, CURDATE()) AS jours_restants
                                FROM garanties WHERE marche_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$garanties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $garanties[] = $row;
}

// Récupérer les documents liés
$stmt = mysqli_prepare($conn, "SELECT * FROM documents WHERE marche_id = ? ORDER BY date_upload DESC");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$documents = [];
while ($row = mysqli_fetch_assoc($result)) {
    $documents[] = $row;
}

function getStatutBadge($jours_restants)
{
    if ($jours_restants < 0) {
        return ['label' => 'Expirée', 'class' => 'badge-expiree'];
    } elseif ($jours_restants <= SEUIL_ALERTE) {
        return ['label' => 'Alerte (≤ 7 jours)', 'class' => 'badge-alerte'];
    } elseif ($jours_restants <= SEUIL_BIENTOT) {
        return ['label' => 'Bientôt (≤ 15 jours)', 'class' => 'badge-bientot'];
    } else {
        return ['label' => 'OK', 'class' => 'badge-ok'];
    }
}

$icones_documents = [
    'cps' => 'bi-file-earmark-text',
    'rc' => 'bi-file-earmark-check',
    'avis' => 'bi-file-earmark-medical',
    'autres' => 'bi-file-earmark'
];

$labels_documents = [
    'cps' => 'CPS',
    'rc' => 'RC',
    'avis' => 'Avis',
    'autres' => 'Autres'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du marché - <?= APP_NAME ?></title>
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
        .breadcrumb-muted { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 2px; }
        .info-label { color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.03em; margin-bottom: 4px; }
        .info-value { font-size: 0.98rem; font-weight: 600; color: var(--dark-bg); margin-bottom: 18px; }
        .badge-statut { font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 4px; }
        .badge-ok { background: #dcfce7; color: #15803d; }
        .badge-bientot { background: #fdf1d8; color: #92600a; }
        .badge-alerte { background: #fbe3e4; color: #a3181e; }
        .badge-expiree { background: var(--maroc-rouge); color: #fff; }
        .doc-item { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid #e5ddc8; border-radius: 8px; margin-bottom: 10px; }
        .doc-icon { width: 40px; height: 40px; border-radius: 8px; background: #e6f2ec; color: var(--maroc-vert); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
        .doc-actions a { color: var(--text-muted); margin-left: 8px; text-decoration: none; }
        .doc-actions a:hover { color: var(--maroc-vert); }
        .btn-outline-secondary { border-radius: 8px; font-weight: 700; padding: 8px 16px; }
        .btn-primary { background: var(--maroc-vert); border-color: var(--maroc-vert); border-radius: 8px; font-weight: 700; padding: 8px 16px; }
        .btn-primary:hover { background: var(--maroc-vert-dark); border-color: var(--maroc-vert-dark); }
        .section-heading { font-family: 'Playfair Display', serif; font-weight: 700; color: var(--dark-bg); border-bottom: 2px solid var(--maroc-or); padding-bottom: 8px; margin-bottom: 16px; display: inline-block; }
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
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <p class="breadcrumb-muted mb-0">Marchés &gt; Détails du marché</p>
                <h3 class="page-title mb-0">Marché N° <?= htmlspecialchars($marche['numero']) ?></h3>
            </div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
                <a href="edit.php?id=<?= $marche['id'] ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Modifier</a>
            </div>
        </div>

        <div class="row g-3">
            <!-- Infos marché -->
            <div class="col-md-7">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="section-heading">Informations du marché</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">N° Marché</div>
                                <div class="info-value"><?= htmlspecialchars($marche['numero']) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Date de réception</div>
                                <div class="info-value"><?= date('d/m/Y', strtotime($marche['date_reception'])) ?></div>
                            </div>
                            <div class="col-12">
                                <div class="info-label">Objet</div>
                                <div class="info-value"><?= htmlspecialchars($marche['objet']) ?></div>
                            </div>
                        </div>

                        <hr style="border-color: #e5ddc8;">
                        <h6 class="section-heading">Société</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Nom</div>
                                <div class="info-value"><?= htmlspecialchars($marche['societe_nom']) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Contact</div>
                                <div class="info-value"><?= htmlspecialchars($marche['contact'] ?: '—') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Téléphone</div>
                                <div class="info-value"><?= htmlspecialchars($marche['telephone'] ?: '—') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Email</div>
                                <div class="info-value"><?= htmlspecialchars($marche['societe_email'] ?: '—') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Documents -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="section-heading mb-0">Documents</h6>
                            <a href="../documents/upload.php?marche_id=<?= $marche['id'] ?>" class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Ajouter</a>
                        </div>

                        <?php foreach ($documents as $doc): ?>
                        <div class="doc-item">
                            <div class="doc-icon"><i class="bi <?= $icones_documents[$doc['type_document']] ?? 'bi-file-earmark' ?>"></i></div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small"><?= htmlspecialchars($doc['nom_fichier']) ?></div>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    <?= $labels_documents[$doc['type_document']] ?? 'Autres' ?> · <?= date('d/m/Y', strtotime($doc['date_upload'])) ?>
                                </div>
                            </div>
                            <div class="doc-actions">
                                <a href="../documents/visualiser.php?id=<?= $doc['id'] ?>" title="Visualiser"><i class="bi bi-eye"></i></a>
                                <a href="../documents/telecharger.php?id=<?= $doc['id'] ?>" title="Télécharger"><i class="bi bi-download"></i></a>
                                <a href="../documents/delete.php?id=<?= $doc['id'] ?>" title="Supprimer" onclick="return confirm('Supprimer ce document ?');"><i class="bi bi-trash"></i></a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($documents)): ?>
                        <p class="text-muted small mb-0">Aucun document n'a été ajouté pour ce marché.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Garantie -->
            <div class="col-md-5">
                <div class="card">
                    <div class="card-body">
                        <h6 class="section-heading">Garantie</h6>

                        <?php foreach ($garanties as $g): 
                            $badge = getStatutBadge($g['jours_restants']); ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge-statut <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                                <a href="edit.php?id=<?= $marche['id'] ?>" style="color: var(--maroc-vert); font-weight:600;" class="small"><i class="bi bi-pencil"></i> Modifier</a>
                            </div>
                            <div class="info-label">Date début</div>
                            <div class="info-value"><?= date('d/m/Y', strtotime($g['date_debut'])) ?></div>
                            <div class="info-label">Durée</div>
                            <div class="info-value"><?= $g['duree_mois'] ?> mois</div>
                            <div class="info-label">Date fin</div>
                            <div class="info-value"><?= date('d/m/Y', strtotime($g['date_fin'])) ?></div>
                            <?php if ($g['observation']): ?>
                            <div class="info-label">Observation</div>
                            <div class="info-value" style="font-weight:400;"><?= nl2br(htmlspecialchars($g['observation'])) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($garanties)): ?>
                        <p class="text-muted small mb-0">Aucune garantie associée à ce marché.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>