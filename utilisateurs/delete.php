<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

// Empêcher un utilisateur de se supprimer lui-même
if ($id > 0 && $id != $_SESSION['user_id']) {
    $stmt = mysqli_prepare($conn, "DELETE FROM utilisateurs WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

header('Location: index.php');
exit;