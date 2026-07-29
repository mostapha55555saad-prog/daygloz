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

$extension = strtolower(pathinfo($cheminComplet, PATHINFO_EXTENSION));

$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];

$mime = $mimeTypes[$extension] ?? 'application/octet-stream';

// Pour PDF et images, on affiche directement dans le navigateur
if (in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'])) {
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . basename($document['nom_fichier']) . '"');
    header('Content-Length: ' . filesize($cheminComplet));
    readfile($cheminComplet);
    exit;
} else {
    // Pour Word et autres, on redirige vers le téléchargement
    header('Location: telecharger.php?id=' . $id);
    exit;
}