<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM documents WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$document = mysqli_fetch_assoc($result);

if ($document) {
    $marche_id = $document['marche_id'];

    // Supprimer le fichier physique
    $cheminComplet = __DIR__ . '/../' . $document['chemin_fichier'];
    if (file_exists($cheminComplet)) {
        unlink($cheminComplet);
    }

    // Supprimer l'enregistrement en base
    $stmt = mysqli_prepare($conn, "DELETE FROM documents WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    header('Location: ../marches/details.php?id=' . $marche_id);
    exit;
} else {
    header('Location: ../marches/index.php');
    exit;
}