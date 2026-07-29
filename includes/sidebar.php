<?php
/**
 * includes/sidebar.php
 * Menu latéral de navigation
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    .sidebar {
        width:250px; background:#0f1f3d; color:#cbd5e1;
        position:fixed; top:0; left:0; bottom:0;
        display:flex; flex-direction:column; padding:20px 0;
        overflow-y:auto;
    }
    .sidebar-logo { display:flex; align-items:center; gap:10px; padding:0 20px 20px; border-bottom:1px solid #1e2f52; margin-bottom:16px; }
    .sidebar-logo .icon { width:36px; height:36px; background:#2563eb; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:18px; }
    .sidebar-logo h1 { font-size:14px; color:#fff; }
    .sidebar-logo span { font-size:11px; color:#94a3b8; }

    .nav-section-title { font-size:11px; text-transform:uppercase; color:#64748b; padding:14px 20px 6px; letter-spacing:.5px; }

    .nav-link {
        display:flex; align-items:center; gap:10px;
        padding:10px 20px; color:#cbd5e1; text-decoration:none;
        font-size:14px; position:relative; transition:background .15s;
    }
    .nav-link:hover { background:#16305c; color:#fff; }
    .nav-link.active { background:#2563eb; color:#fff; border-radius:0 8px 8px 0; margin-right:10px; }
    .nav-link .badge-count {
        margin-left:auto; background:#dc2626; color:#fff;
        font-size:11px; padding:1px 7px; border-radius:20px;
    }
    .sidebar-footer { margin-top:auto; padding-top:16px; border-top:1px solid #1e2f52; }
</style>

<div class="sidebar">
    <div class="sidebar-logo">
        <div class="icon">🛡️</div>
        <div>
            <h1>Gestion des Garanties</h1>
            <span>Marchés Publics</span>
        </div>
    </div>

    <a href="../dashboard/index.php" class="nav-link <?= $current_page === 'index.php' && strpos($_SERVER['PHP_SELF'],'dashboard') ? 'active' : '' ?>">🏠 Tableau de bord</a>

    <div class="nav-section-title">Gestion</div>
    <a href="../garanties/index.php" class="nav-link">🛡️ Garanties</a>
    <a href="../garanties/create.php" class="nav-link">➕ Ajouter une garantie</a>
    <a href="../garanties/calendrier.php" class="nav-link">📅 Calendrier</a>
    <a href="../notifications/index.php" class="nav-link">
        🔔 Notifications
        <span class="badge-count">5</span>
    </a>

    <div class="nav-section-title">Rapports</div>
    <a href="../rapports/garanties_actives.php" class="nav-link">📊 Rapports</a>
    <a href="../rapports/export_excel.php" class="nav-link">⬇️ Exporter (Excel / PDF)</a>

    <div class="nav-section-title">Paramètres</div>
    <a href="../utilisateurs/index.php" class="nav-link">👥 Utilisateurs</a>
    <a href="../parametres/index.php" class="nav-link">⚙️ Paramètres</a>

    <div class="sidebar-footer">
        <a href="../auth/logout.php" class="nav-link">🚪 Déconnexion</a>
    </div>
</div>