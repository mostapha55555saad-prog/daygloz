<?php
session_start();
define('APP_START', true);
require_once __DIR__ . '/../config/database.php'; // Hna jaya $conn direct

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard/index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Session invalide, veuillez réessayer.";
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = "Veuillez renseigner l'email et le mot de passe.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }

    if (empty($errors)) {
        // Hna hiyyadna $conn = getDB() hit $conn jaya direct m database.php
        $stmt = mysqli_prepare($conn, "SELECT id, nom, email, mot_de_passe, role FROM utilisateurs WHERE email = ? LIMIT 1");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user && password_verify($password, $user['mot_de_passe'])) {
                // Sécurisation de la session
                session_regenerate_id(true);
                
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_nom']  = $user['nom'];
                $_SESSION['user_role'] = $user['role'];
                
                // Nouveau token pour la nouvelle session
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: ../dashboard/index.php');
                exit;
            } else {
                $errors[] = "Email ou mot de passe incorrect.";
            }
            mysqli_stmt_close($stmt);
        } else {
            // Log dial l-khata f arrière-plan bla ma t-aficha l-user
            error_log("Erreur SQL lors de la connexion: " . mysqli_error($conn));
            $errors[] = "Une erreur serveur est survenue. Veuillez réessayer plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion - Gestion des Garanties</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
        font-family: 'Georgia', 'Times New Roman', serif;
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
        background: linear-gradient(160deg, #0b2e1f 0%, #123a28 50%, #0b2e1f 100%);
        padding:20px;
    }

    .auth-card {
        background:#fdfcf7;
        width:100%;
        max-width:420px;
        border-radius:16px;
        box-shadow:0 25px 60px rgba(0,0,0,0.4);
        padding:40px 36px;
        border-top:5px solid #c9a227;
        text-align:center;
    }

    .logo-box {
        width:90px; height:90px;
        border-radius:50%;
        margin:0 auto 16px;
        display:flex; align-items:center; justify-content:center;
        background:#fff;
        border:3px solid #c9a227;
        overflow:hidden;
    }
    .logo-box img { width:100%; height:100%; object-fit:cover; }

    h1.brand-title {
        font-size:20px; color:#0b2e1f; font-weight:700;
        margin-bottom:2px;
    }
    p.brand-sub {
        font-size:12px; letter-spacing:1.5px; text-transform:uppercase;
        color:#c9a227; font-weight:600; margin-bottom:24px;
    }

    h2.form-title {
        font-size:22px; color:#0b2e1f; margin-bottom:6px; font-weight:700;
    }
    p.subtitle { font-size:13px; color:#6b7280; margin-bottom:24px; font-family: 'Segoe UI', Arial, sans-serif; }

    .form-group { margin-bottom:18px; text-align:left; }
    label {
        display:block; font-size:12px; font-weight:700; color:#0b2e1f;
        margin-bottom:6px; text-transform:uppercase; letter-spacing:.5px;
        font-family: 'Segoe UI', Arial, sans-serif;
    }
    input[type=email], input[type=password] {
        width:100%; padding:12px 14px; border:1px solid #d4d0c4; border-radius:10px;
        font-size:14px; outline:none; transition:border-color .2s, box-shadow .2s;
        font-family: 'Segoe UI', Arial, sans-serif;
        background:#fff;
    }
    input:focus { border-color:#c9a227; box-shadow:0 0 0 3px rgba(201,162,39,0.15); }

    .btn-primary {
        width:100%; padding:13px; background:#0b2e1f; color:#fdfcf7;
        border:none; border-radius:10px; font-size:14px; font-weight:700;
        cursor:pointer; margin-top:6px; transition:background .2s;
        font-family: 'Segoe UI', Arial, sans-serif;
        letter-spacing:.5px;
    }
    .btn-primary:hover { background:#123a28; }

    .errors {
        background:#fdecea; color:#b91c1c; border-left:4px solid #dc2626;
        padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:18px;
        text-align:left; font-family: 'Segoe UI', Arial, sans-serif;
    }

    .link-row {
        text-align:center; margin-top:22px; font-size:13px; color:#6b7280;
        font-family: 'Segoe UI', Arial, sans-serif;
        padding-top:18px; border-top:1px solid #eee;
    }
    .link-row a { color:#0b2e1f; text-decoration:none; font-weight:700; }
    .link-row a:hover { color:#c9a227; }
</style>
</head>
<body>
    <div class="auth-card">
        <div class="logo-box">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/c/cc/Flag_of_Safi_province.svg/langfr-250px-Flag_of_Safi_province.svg.png" alt="Logo">
        </div>
        <h1 class="brand-title">Gestion des Garanties</h1>
        <p class="brand-sub">Province de Safi</p>

        <h2 class="form-title">Connexion</h2>
        <p class="subtitle">Connectez-vous pour accéder à votre tableau de bord</p>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="email">Adresse email</label>
                <input type="email" id="email" name="email" required autofocus
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-primary">Se connecter</button>
        </form>

        <div class="link-row">
            Pas encore de compte ? <a href="register.php">Créer un compte</a>
        </div>
    </div>
</body>
</html>