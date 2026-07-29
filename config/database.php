<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion2_garanties');
define('DB_USER', 'root');
define('DB_PASS', '');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Erreur de connexion à la base de données : " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

define('APP_NAME', 'Gestion des Garanties');
define('APP_URL', 'http://localhost/gestion-garanties');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

define('SEUIL_ALERTE', 7);
define('SEUIL_BIENTOT', 15);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}