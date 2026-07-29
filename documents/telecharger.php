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

if (!$document) {
    die("Document introuvable.");
}

$cheminComplet = __DIR__ . '/../' . $document['chemin_fichier'];

if (!file_exists($cheminComplet)) {
    die("Le fichier n'existe plus sur le serveur.");
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($document['nom_fichier']) . '"');
header('Content-Length: ' . filesize($cheminComplet));
header('Cache-Control: no-cache, must-revalidate');
readfile($cheminComplet);
exit;