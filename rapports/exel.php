<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$type = $_GET['type'] ?? 'actives';

if ($type === 'expires') {
    $sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_debut, g.date_fin,
                   DATEDIFF(CURDATE(), g.date_fin) AS jours
            FROM garanties g
            JOIN marches m ON g.marche_id = m.id
            JOIN societes s ON m.societe_id = s.id
            WHERE g.date_fin < CURDATE()
            ORDER BY g.date_fin DESC";
    $titreColonneJours = "Jours dépassés";
    $nomFichier = "garanties_expirees_" . date('Ymd') . ".xls";
} else {
    $sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_debut, g.date_fin,
                   DATEDIFF(g.date_fin, CURDATE()) AS jours
            FROM garanties g
            JOIN marches m ON g.marche_id = m.id
            JOIN societes s ON m.societe_id = s.id
            WHERE g.date_fin >= CURDATE()
            ORDER BY g.date_fin ASC";
    $titreColonneJours = "Jours restants";
    $nomFichier = "garanties_actives_" . date('Ymd') . ".xls";
}

$result = mysqli_query($conn, $sql);

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF"; // BOM UTF-8 pour Excel
?>
<table border="1">
    <thead>
        <tr style="background-color:#2563eb; color:white; font-weight:bold;">
            <th>N° Marché</th>
            <th>Objet</th>
            <th>Société</th>
            <th>Date début</th>
            <th>Date fin</th>
            <th><?= $titreColonneJours ?></th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?= htmlspecialchars($row['numero']) ?></td>
            <td><?= htmlspecialchars($row['objet']) ?></td>
            <td><?= htmlspecialchars($row['societe']) ?></td>
            <td><?= date('d/m/Y', strtotime($row['date_debut'])) ?></td>
            <td><?= date('d/m/Y', strtotime($row['date_fin'])) ?></td>
            <td><?= $row['jours'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>