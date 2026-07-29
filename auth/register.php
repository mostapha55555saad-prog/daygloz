<?php
require_once __DIR__ . '/../config/database.php';

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if ($nom === '' || $email === '' || $mot_de_passe === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif ($mot_de_passe !== $confirmation) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($mot_de_passe) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM utilisateurs WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($result)) {
            $erreur = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'utilisateur')");
            mysqli_stmt_bind_param($stmt, "sss", $nom, $email, $hash);
            mysqli_stmt_execute($stmt);
            $succes = "Compte créé avec succès. Vous pouvez vous connecter.";
        }
    }
}

$logo_url = "https://imgs.search.brave.com/Pp3CRqg281_5jOmhY5rRmeMDJCEwHPMPONfPedBnemo/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pMC53/cC5jb20va3NhbG9n/by5jb20vd3AtY29u/dGVudC91cGxvYWRz/LzIwMjUvMDkvTWFy/b2MtUm95YXVtZS0w/MS5wbmc_Zml0PTEw/MDAsMTAwMCZzc2w9/MQ";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --maroc-vert: #006233; --maroc-vert-dark: #004422; --maroc-rouge: #c1272d; --maroc-or: #c8a75e;
            --dark-bg: #0d1f16;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Cairo', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--dark-bg) 0%, #071309 100%);
            margin: 0;
        }
        h4, h5 { font-family: 'Playfair Display', Georgia, serif; }
        .auth-card {
            width: 400px;
            background: #fdfcf7;
            border-radius: 14px;
            padding: 40px 34px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
            border-top: 4px solid var(--maroc-or);
        }
        .auth-logo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            overflow: hidden;
            border: 3px solid var(--maroc-or);
            box-shadow: 0 4px 14px rgba(0,0,0,0.2);
            padding: 6px;
        }
        .auth-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .brand-sub {
            font-size: 0.75rem;
            color: var(--maroc-or);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 700;
        }
        .form-label {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--dark-bg);
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #e5ddc8;
            padding: 10px 14px;
            font-size: 0.9rem;
        }
        .form-control:focus {
            border-color: var(--maroc-vert);
            box-shadow: 0 0 0 3px rgba(0, 98, 51, 0.12);
        }
        .btn-primary {
            background: var(--maroc-vert);
            border-color: var(--maroc-vert);
            border-radius: 8px;
            font-weight: 700;
            padding: 10px 18px;
        }
        .btn-primary:hover {
            background: var(--maroc-vert-dark);
            border-color: var(--maroc-vert-dark);
        }
        a { color: var(--maroc-vert); font-weight: 600; text-decoration: none; }
        a:hover { color: var(--maroc-vert-dark); }
    </style>
</head>
<body>
<div class="auth-card">
    <div class="text-center mb-3">
        <div class="auth-logo">
            <img src="<?= $logo_url ?>" alt="Logo">
        </div>
        <h5 class="fw-bold mb-0">Créer un compte</h5>
        <p class="brand-sub mt-1">Royaume du Maroc</p>
    </div>

    <?php if ($erreur): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>
    <?php if ($succes): ?>
        <div class="alert alert-success py-2"><?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nom complet</label>
            <input type="text" name="nom" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="mot_de_passe" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirmer le mot de passe</label>
            <input type="password" name="confirmation" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
    </form>
    <p class="text-center mt-3 small">
        Déjà un compte ? <a href="login.php">Se connecter</a>
    </p>
</div>
</body>
</html>