<?php
// Safely start the session without throwing errors
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Holy Trinity Academy · SMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">

    <style>
    /* ══════════════════════════════════════════════════════════
       HOLY TRINITY ACADEMY — SMS Design System
       Shared base styles (header, topbar, layout, utilities)
       ══════════════════════════════════════════════════════════ */

    /* ── CSS Variables ──────────────────────────────────────── */
    :root {
        --navy:          #0f1f3d;
        --navy-mid:      #162848;
        --navy-light:    #1e3a6e;
        --gold:          #c9a257;
        --gold-light:    #e0bc7a;
        --gold-faint:    rgba(201, 162, 87, 0.10);
        --white:         #ffffff;
        --off-white:     #f7f5f0;
        --surface:       #ffffff;
        --border:        #e4e9f0;
        --text-dark:     #0f1f3d;
        --text-mid:      #4a5568;
        --text-light:    #8a96a8;
        --sidebar-width: 260px;
        --topbar-height: 62px;
        --shadow-sm:     0 2px 8px rgba(15, 31, 61, 0.06);
        --shadow-md:     0 4px 18px rgba(15, 31, 61, 0.10);
        --font-admin:    'Inter', sans-serif;
    }

    /* ── Reset & Base ───────────────────────────────────────── */
    *, *::before, *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    /* -- Global Scroll Fix -- */
    html, body {
        overflow-y: auto !important;
        overflow-x: hidden;
        height: auto !important;
        min-height: 100vh;
    }

    body {
        font-family: var(--font-admin);
        background-color: var(--off-white);
        color: var(--text-dark);
        display: flex;
        -webkit-font-smoothing: antialiased;
    }

    /* ── Layout Shell ───────────────────────────────────────── */
    .content, .main-content {
        flex: 1;
        margin-left: var(--sidebar-width);
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        overflow-y: visible !important;
    }

    /* ── Top Bar ────────────────────────────────────────────── */
    .topbar {
        height: var(--topbar-height);
        background: var(--white);
        border-bottom: 1px solid var(--border);
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 28px 0 32px;
        position: sticky;
        top: 0;
        z-index: 90;
        flex-shrink: 0;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .topbar-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        color: var(--text-light);
    }

    .topbar-breadcrumb .sep {
        color: var(--border);
        font-size: 15px;
    }

    .topbar-breadcrumb .current {
        font-weight: 600;
        color: var(--navy);
    }

    /* Right controls */
    .topbar-right {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .tb-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: 1px solid var(--border);
        background: var(--off-white);
        color: var(--text-mid);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.18s, color 0.18s, border-color 0.18s;
        position: relative;
    }

    .tb-icon-btn:hover {
        background: var(--navy);
        color: var(--gold-light);
        border-color: var(--navy);
    }

    .tb-badge {
        position: absolute;
        top: 4px;
        right: 4px;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--gold);
        border: 1.5px solid var(--white);
    }

    .tb-sep {
        width: 1px;
        height: 24px;
        background: var(--border);
        margin: 0 6px;
    }

    .tb-user {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 6px 12px 6px 8px;
        border-radius: 8px;
        border: 1px solid var(--border);
        background: var(--off-white);
        cursor: pointer;
        text-decoration: none;
        transition: background 0.18s, border-color 0.18s;
    }

    .tb-user:hover {
        background: var(--white);
        border-color: rgba(201, 162, 87, 0.45);
    }

    .tb-user-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: rgba(201, 162, 87, 0.15);
        border: 1.5px solid rgba(201, 162, 87, 0.45);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gold);
        font-size: 14px;
        flex-shrink: 0;
    }

    .tb-user-info { line-height: 1.25; }

    .tb-user-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--navy);
        white-space: nowrap;
    }

    .tb-user-role {
        font-size: 10.5px;
        font-weight: 400;
        color: var(--text-light);
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    /* ── Page Content Wrapper ───────────────────────────────── */
    .page-wrapper {
        flex: 1;
        padding: 32px 36px 48px;
        overflow-y: visible !important;
    }

    .page-heading { margin-bottom: 28px; }

    .page-heading h1 {
        font-family: 'Cormorant Garamond', serif;
        font-size: 32px;
        font-weight: 700;
        color: var(--navy);
        line-height: 1.1;
        margin-bottom: 4px;
    }

    .page-heading p {
        font-size: 13.5px;
        color: var(--text-light);
    }

    .sms-card {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 10px;
        box-shadow: var(--shadow-sm);
        padding: 28px;
    }

    .accent-top {
        border-top: 3px solid var(--gold);
        border-radius: 10px;
    }

    @media (max-width: 900px) {
        .content, .main-content { margin-left: 0; }
        .topbar { padding-left: 64px; }
        .page-wrapper { padding: 24px 18px 40px; }
    }

    @media (max-width: 480px) {
        .tb-user-info { display: none; }
        .topbar-breadcrumb .sep,
        .topbar-breadcrumb span:not(.current) { display: none; }
    }
    </style>
</head>
<body>