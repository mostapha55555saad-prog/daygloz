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
    $titre = "Rapport des garanties expirées";
    $titreColonneJours = "Jours dépassés";
} else {
    $sql = "SELECT m.numero, m.objet, s.nom AS societe, g.date_debut, g.date_fin,
                   DATEDIFF(g.date_fin, CURDATE()) AS jours
            FROM garanties g
            JOIN marches m ON g.marche_id = m.id
            JOIN societes s ON m.societe_id = s.id
            WHERE g.date_fin >= CURDATE()
            ORDER BY g.date_fin ASC";
    $titre = "Rapport des garanties actives";
    $titreColonneJours = "Jours restants";
}

$result = mysqli_query($conn, $sql);
$lignes = [];
while ($row = mysqli_fetch_assoc($result)) {
    $lignes[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= $titre ?> - <?= APP_NAME ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; padding: 30px; color: #1e293b; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #2563eb; padding-bottom: 16px; margin-bottom: 24px; }
        .header h1 { font-size: 1.4rem; margin: 0; color: #0f172a; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #2563eb; color: #fff; padding: 10px; text-align: left; font-size: 0.8rem; text-transform: uppercase; }
        td { padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem; }
        tr:nth-child(even) { background: #f8fafc; }
        .no-print { margin-top: 24px; text-align: center; }
        .btn-print {
            background: #2563eb; color: #fff; border: none; padding: 10px 24px;
            border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 0.9rem;
        }
        .footer { margin-top: 30px; font-size: 0.75rem; color: #94a3b8; text-align: right; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1><?= $titre ?></h1>
            <p><?= APP_NAME ?> — Marchés Publics</p>
        </div>
        <p>Généré le <?= date('d/m/Y à H:i') ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>N° Marché</th>
                <th>Objet</th>
                <th>Société</th>
                <th>Date début</th>
                <th>Date fin</th>
                <th><?= $titreColonneJours ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= htmlspecialchars($l['numero']) ?></td>
                <td><?= htmlspecialchars($l['objet']) ?></td>
                <td><?= htmlspecialchars($l['societe']) ?></td>
                <td><?= date('d/m/Y', strtotime($l['date_debut'])) ?></td>
                <td><?= date('d/m/Y', strtotime($l['date_fin'])) ?></td>
                <td><?= $l['jours'] ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($lignes)): ?>
            <tr><td colspan="6" style="text-align:center; color:#94a3b8;">Aucune donnée.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">Total : <?= count($lignes) ?> garantie(s)</div>

    <div class="no-print">
        <button class="btn-print" onclick="window.print()"><i class="bi bi-printer"></i> Imprimer / Enregistrer en PDF</button>
    </div>
</body>
</html>