<?php
/**
 * includes/header.php
 * En-tête HTML commun à toutes les pages protégées
 */
if (!defined('APP_START')) {
    define('APP_START', true);
}
session_start();

// Protection : redirige vers login si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = $page_title ?? 'Tableau de bord';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> - Gestion des Garanties</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Arial, sans-serif; }
    body { background:#f4f6fa; color:#1e293b; }

    .app-layout { display:flex; min-height:100vh; }

    /* ---- Contenu principal ---- */
    .main-content { flex:1; margin-left:250px; display:flex; flex-direction:column; min-height:100vh; }
    .page-body { padding:28px; }

    /* ---- Cartes stat ---- */
    .stats-grid {
        display:grid;
        grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));
        gap:20px;
        margin-bottom:24px;
    }
    .stat-card {
        background:#fff; border-radius:12px; padding:20px;
        border-left:4px solid #2563eb;
        box-shadow:0 1px 3px rgba(0,0,0,0.06);
    }
    .stat-card.green  { border-left-color:#16a34a; }
    .stat-card.orange { border-left-color:#f59e0b; }
    .stat-card.red    { border-left-color:#dc2626; }

    .stat-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
    .stat-top span.label { font-size:13px; color:#64748b; font-weight:600; }
    .stat-icon {
        width:34px; height:34px; border-radius:8px;
        display:flex; align-items:center; justify-content:center;
        background:#dbeafe; font-size:16px;
    }
    .stat-card.green .stat-icon  { background:#dcfce7; }
    .stat-card.orange .stat-icon { background:#fef3c7; }
    .stat-card.red .stat-icon    { background:#fee2e2; }

    .stat-value { font-size:28px; font-weight:700; color:#0f1f3d; margin-bottom:6px; }
    .stat-link { font-size:13px; color:#2563eb; text-decoration:none; font-weight:600; }

    /* ---- Grille contenu (tableau + donut) ---- */
    .content-grid {
        display:grid;
        grid-template-columns:2fr 1fr;
        gap:20px;
    }
    @media (max-width:1100px) { .content-grid { grid-template-columns:1fr; } }

    .card {
        background:#fff; border-radius:12px; padding:20px;
        box-shadow:0 1px 3px rgba(0,0,0,0.06);
        margin-bottom:20px;
    }
    .card h3 { font-size:15px; color:#0f1f3d; margin-bottom:16px; }

    table { width:100%; border-collapse:collapse; font-size:13px; }
    thead th {
        text-align:left; color:#64748b; font-weight:600;
        padding:8px 10px; border-bottom:1px solid #e2e8f0;
    }
    tbody td { padding:10px; border-bottom:1px solid #f1f5f9; }
    tbody tr:hover { background:#f8fafc; }

    .badge {
        display:inline-block; padding:3px 10px; border-radius:20px;
        font-size:12px; font-weight:600;
    }
    .badge.ok      { background:#dcfce7; color:#15803d; }
    .badge.bientot { background:#fef3c7; color:#b45309; }
    .badge.alerte  { background:#fee2e2; color:#b91c1c; }
    .badge.expiree { background:#fecaca; color:#7f1d1d; }

    .see-all { display:inline-block; margin-top:14px; font-size:13px; color:#2563eb; text-decoration:none; font-weight:600; }

    /* Notifications */
    .notif-item { display:flex; gap:10px; padding:10px 0; border-bottom:1px solid #f1f5f9; }
    .notif-item:last-child { border-bottom:none; }
    .notif-dot { width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
    .notif-dot.red { background:#fee2e2; }
    .notif-dot.orange { background:#fef3c7; }
    .notif-dot.green { background:#dcfce7; }
    .notif-text p { font-size:13px; color:#334155; }
    .notif-text span { font-size:11px; color:#94a3b8; }
</style>
</head>
<body>
<div class="app-layout"></div>