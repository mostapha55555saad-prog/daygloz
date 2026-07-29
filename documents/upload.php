<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://upload.wikimedia.org/wikipedia/commons/thumb/c/cc/Flag_of_Safi_province.svg/langfr-250px-Flag_of_Safi_province.svg.png";

$marche_id = (int)($_GET['marche_id'] ?? $_POST['marche_id'] ?? 0);
$erreur = '';

// Vérifier que le marché existe
$stmt = mysqli_prepare($conn, "SELECT id, numero, objet FROM marches WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $marche_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$marche = mysqli_fetch_assoc($result);

if (!$marche) {
    header('Location: ../marches/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type_document = $_POST['type_document'] ?? '';
    $types_valides = ['cps', 'rc', 'avis', 'autres'];

    if (!in_array($type_document, $types_valides)) {
        $erreur = "Type de document invalide.";
    } elseif (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $erreur = "Veuillez sélectionner un fichier valide.";
    } else {
        $fichier = $_FILES['fichier'];
        $extensionsAutorisees = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, $extensionsAutorisees)) {
            $erreur = "Extension non autorisée. Formats acceptés : PDF, DOC, DOCX, JPG, PNG.";
        } elseif ($fichier['size'] > 10 * 1024 * 1024) {
            $erreur = "Le fichier est trop volumineux (max 10 Mo).";
        } else {
            $dossierCible = UPLOAD_PATH . $type_document . '/';
            if (!is_dir($dossierCible)) {
                mkdir($dossierCible, 0755, true);
            }

            $nomFichierUnique = uniqid() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $fichier['name']);
            $cheminComplet = $dossierCible . $nomFichierUnique;
            $cheminRelatif = 'uploads/' . $type_document . '/' . $nomFichierUnique;

            if (move_uploaded_file($fichier['tmp_name'], $cheminComplet)) {
                $stmt = mysqli_prepare($conn, "INSERT INTO documents (marche_id, type_document, nom_fichier, chemin_fichier) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isss", $marche_id, $type_document, $fichier['name'], $cheminRelatif);
                mysqli_stmt_execute($stmt);

                header('Location: ../marches/details.php?id=' . $marche_id);
                exit;
            } else {
                $erreur = "Erreur lors du téléversement du fichier.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un document - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --primary: #2563eb; --primary-dark: #1d4ed8; --dark-bg: #0f172a; --bg-body: #f1f5f9; }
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
        .form-label { font-weight: 600; font-size: 0.85rem; color: #334155; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 14px; font-size: 0.9rem; }
        .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
        .btn-primary { background: var(--primary); border-color: var(--primary); border-radius: 10px; font-weight: 600; padding: 10px 18px; }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }
        .btn-outline-secondary { border-radius: 10px; font-weight: 600; padding: 10px 18px; }
        .breadcrumb-muted { color: #64748b; font-size: 0.85rem; margin-bottom: 2px; }
        .upload-zone { border: 2px dashed #cbd5e1; border-radius: 12px; padding: 30px; text-align: center; color: #64748b; }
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
            <li><a class="nav-link active" href="../marches/index.php"><i class="bi bi-file-earmark-text"></i>Marchés</a></li>
            <li><a class="nav-link" href="../garanties/calendrier.php"><i class="bi bi-calendar3"></i>Calendrier</a></li>
            <li><a class="nav-link" href="../notifications/index.php"><i class="bi bi-bell"></i>Notifications</a></li>
            <li><a class="nav-link" href="../rapports/garanties_actives.php"><i class="bi bi-bar-chart"></i>Rapports</a></li>
            <li><a class="nav-link" href="../utilisateurs/index.php"><i class="bi bi-people"></i>Utilisateurs</a></li>
            <li class="mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <p class="breadcrumb-muted mb-0">Marchés &gt; <?= htmlspecialchars($marche['numero']) ?> &gt; Ajouter un document</p>
        <h3 class="fw-bold mb-4">Ajouter un document</h3>

        <div class="card" style="max-width: 600px;">
            <div class="card-body">
                <?php if ($erreur): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="marche_id" value="<?= $marche_id ?>">

                    <div class="mb-3">
                        <label class="form-label">Type de document *</label>
                        <select name="type_document" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="cps">CPS</option>
                            <option value="rc">RC</option>
                            <option value="avis">Avis</option>
                            <option value="autres">Autres</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fichier *</label>
                        <div class="upload-zone">
                            <i class="bi bi-cloud-upload fs-2 mb-2 d-block"></i>
                            <input type="file" name="fichier" class="form-control" required>
                            <small class="d-block mt-2">Formats acceptés : PDF, DOC, DOCX, JPG, PNG (max 10 Mo)</small>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <a href="../marches/details.php?id=<?= $marche_id ?>" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Téléverser</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>