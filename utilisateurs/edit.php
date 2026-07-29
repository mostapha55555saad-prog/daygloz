<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM garanties WHERE date_fin <= DATE_ADD(CURDATE(), INTERVAL " . SEUIL_BIENTOT . " DAY)");
$nb_notifications = mysqli_fetch_assoc($result)['total'];

$id = (int)($_GET['id'] ?? 0);
$erreur = '';

$stmt = mysqli_prepare($conn, "SELECT * FROM utilisateurs WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$utilisateur = mysqli_fetch_assoc($result);

if (!$utilisateur) {
    header('Location: index.php');
    exit;
}

$nom = $utilisateur['nom'];
$email = $utilisateur['email'];
$role = $utilisateur['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'utilisateur';
    $nouveau_mdp = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if ($nom === '' || $email === '') {
        $erreur = "Veuillez remplir tous les champs obligatoires.";
    } elseif ($nouveau_mdp !== '' && $nouveau_mdp !== $confirmation) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif ($nouveau_mdp !== '' && strlen($nouveau_mdp) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $email, $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($result)) {
            $erreur = "Cet email est déjà utilisé par un autre utilisateur.";
        } else {
            if ($nouveau_mdp !== '') {
                $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE utilisateurs SET nom = ?, email = ?, role = ?, mot_de_passe = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssssi", $nom, $email, $role, $hash, $id);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE utilisateurs SET nom = ?, email = ?, role = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $nom, $email, $role, $id);
            }

            if (mysqli_stmt_execute($stmt)) {
                header('Location: index.php');
                exit;
            } else {
                $erreur = "Erreur lors de la mise à jour.";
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
    <title>Modifier un utilisateur - <?= APP_NAME ?></title>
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
        .hint-text { font-size: 0.78rem; color: var(--text-muted); margin-top: 4px; }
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
            <li><a class="nav-link active" href="index.php"><i class="bi bi-people"></i>Utilisateurs</a></li>
            <li class="mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <p class="breadcrumb-muted mb-0">Utilisateurs &gt; Modifier</p>
        <h3 class="page-title mb-4">Modifier un utilisateur</h3>

        <div class="card" style="max-width: 600px;">
            <div class="card-body">
                <?php if ($erreur): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($nom) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rôle *</label>
                        <select name="role" class="form-select" required>
                            <option value="utilisateur" <?= $role === 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
                            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouveau mot de passe</label>
                        <input type="password" name="mot_de_passe" class="form-control">
                        <p class="hint-text">Laisser vide pour conserver le mot de passe actuel.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirmer le nouveau mot de passe</label>
                        <input type="password" name="confirmation" class="form-control">
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <a href="index.php" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>