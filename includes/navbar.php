<?php
/**
 * includes/navbar.php
 * Barre supérieure : titre de page, notifications, profil
 */
$user_nom  = $_SESSION['user_nom']  ?? 'Utilisateur';
$user_role = $_SESSION['user_role'] ?? 'utilisateur';
?>
<style>
    .topbar {
        height:64px; background:#fff; border-bottom:1px solid #e2e8f0;
        display:flex; align-items:center; justify-content:space-between;
        padding:0 28px; position:sticky; top:0; z-index:10;
    }
    .topbar-left { display:flex; align-items:center; gap:16px; }
    .burger { font-size:20px; cursor:pointer; color:#334155; background:none; border:none; }

    .topbar-right { display:flex; align-items:center; gap:20px; }
    .notif-bell { position:relative; font-size:18px; cursor:pointer; }
    .notif-bell .dot {
        position:absolute; top:-6px; right:-8px; background:#dc2626; color:#fff;
        font-size:10px; padding:1px 5px; border-radius:20px;
    }
    .profile { display:flex; align-items:center; gap:10px; cursor:pointer; }
    .avatar { width:36px; height:36px; border-radius:50%; background:#2563eb; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; }
    .profile-info span { display:block; font-size:13px; font-weight:600; color:#0f1f3d; }
    .profile-info small { font-size:11px; color:#64748b; }
</style>

<div class="topbar">
    <div class="topbar-left">
        <button class="burger">☰</button>
    </div>
    <div class="topbar-right">
        <div class="notif-bell">
            🔔
            <span class="dot">5</span>
        </div>
        <div class="profile">
            <div class="avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
            <div class="profile-info">
                <span><?= htmlspecialchars($user_nom) ?></span>
                <small><?= htmlspecialchars(ucfirst($user_role)) ?></small>
            </div>
        </div>
    </div>
</div>