<?php
// Prevent function redeclaration if included multiple times
if (!function_exists('is_active')) {
    function is_active($page) {
        return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
    }
}
$admin_name = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Administrator';

// Fetch profile pic directly from database for real-time update
require_once("../config/db.php");
$sidebar_user_id = $_SESSION['user_id'] ?? 0;
$profile_pic = 'default_avatar.png';

if ($sidebar_user_id > 0) {
    $pic_query = $conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
    if ($pic_query) {
        $pic_query->bind_param("i", $sidebar_user_id);
        $pic_query->execute();
        $pic_res = $pic_query->get_result()->fetch_assoc();
        if ($pic_res && !empty($pic_res['profile_pic'])) {
            $profile_pic = $pic_res['profile_pic'];
        }
        $pic_query->close();
    }
}
?>

<style>
/* Import Moms Prep professional fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap');

:root {
    --sidebar-width: 260px;
    --primary: #0f172a; /* Slate Navy */
    --accent: #de3333;  /* Crimson Red */
    --accent-light: #ef4444;
    --font-main: 'Inter', sans-serif;
    --font-head: 'Poppins', sans-serif;
}

/* ════════════════════════════════════════════════════════
    SIDEBAR — Moms Preparatory SMS
    ════════════════════════════════════════════════════════ */
.sidebar {
    width: var(--sidebar-width);
    height: 100vh;
    background: var(--primary);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0;
    z-index: 100;
    overflow: hidden;
    font-family: var(--font-main);
    border-right: 1px solid rgba(255,255,255,0.05);
}

/* Decorative background icon (Stars) */
.sidebar::before {
    content: '\F431'; /* bi-stars */
    font-family: "bootstrap-icons";
    position: absolute;
    font-size: 280px; line-height: 1;
    color: rgba(255,255,255,0.015);
    bottom: -20px; right: -24px;
    pointer-events: none; user-select: none; z-index: 0;
}

/* Crimson accent stripe — right edge */
.sidebar::after {
    content: '';
    position: absolute;
    top: 0; right: 0; width: 2px; height: 100%;
    background: linear-gradient(180deg, transparent 0%, var(--accent) 30%, var(--accent-light) 60%, transparent 100%);
    opacity: 0.8; z-index: 1;
}

.sidebar > * { position: relative; z-index: 2; }

/* ── Brand ──────────────────────────────────────────── */
.sidebar-header {
    padding: 24px 20px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.07);
    flex-shrink: 0;
}

.sidebar-logo {
    display: flex; align-items: center; gap: 12px; text-decoration: none;
}

.logo-crest {
    width: 42px; height: 42px; border-radius: 10px;
    border: 1.5px solid rgba(222, 51, 51, 0.4);
    background: rgba(222, 51, 51, 0.1);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: var(--accent); font-size: 20px;
    transition: all 0.2s;
}
.sidebar-logo:hover .logo-crest { background: var(--accent); color: #fff; }

.logo-text { display: flex; flex-direction: column; line-height: 1.2; }
.logo-title { font-family: var(--font-head); font-size: 17px; font-weight: 700; color: #fff; letter-spacing: 0.5px; }
.logo-sub   { font-size: 10px; font-weight: 600; letter-spacing: 0.12em; text-transform: uppercase; color: var(--accent); opacity: 0.9; }

/* ── Section Labels ─────────────────────────────────── */
.nav-section-label {
    padding: 18px 20px 8px;
    font-size: 10px; font-weight: 700;
    letter-spacing: 0.12em; text-transform: uppercase;
    color: rgba(255,255,255,0.25);
    flex-shrink: 0;
}

/* ── Scrollable nav ─────────────────────────────────── */
.nav-links {
    flex: 1;
    padding: 8px 12px;
    overflow-y: auto; overflow-x: hidden;
}
.nav-links::-webkit-scrollbar { width: 4px; }
.nav-links::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

/* ── Nav items ──────────────────────────────────────── */
.nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 14px;
    border-radius: 8px;
    text-decoration: none;
    color: rgba(255,255,255,0.6);
    font-size: 13.5px; font-weight: 500;
    position: relative;
    transition: all 0.18s;
    margin-bottom: 4px; white-space: nowrap;
}
.nav-item i { font-size: 17px; flex-shrink: 0; width: 22px; text-align: center; }
.nav-item:hover { background: rgba(255,255,255,0.05); color: #fff; padding-left: 18px; }
.nav-item.active { background: rgba(222, 51, 51, 0.12); color: #fff; font-weight: 600; }
.nav-item.active i { color: var(--accent); }
.nav-item.active::before {
    content: '';
    position: absolute; left: 0; top: 50%; transform: translateY(-50%);
    width: 4px; height: 60%; background: var(--accent); border-radius: 0 4px 4px 0;
}

/* ── Divider ────────────────────────────────────────── */
.nav-divider { height: 1px; background: rgba(255,255,255,0.06); margin: 10px 14px; }

/* ════════════════════════════════════════════════════════
    FOOTER — admin card
    ════════════════════════════════════════════════════════ */
.sidebar-footer {
    flex-shrink: 0;
    padding: 16px 14px;
    border-top: 1px solid rgba(255,255,255,0.06);
    background: rgba(0,0,0,0.2);
    position: relative;
}

.admin-card {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 12px; border-radius: 8px;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.05);
    cursor: pointer;
    transition: all 0.2s;
}

.admin-card:hover, .admin-card.open { background: rgba(255,255,255,0.08); border-color: rgba(222, 51, 51, 0.4); }

.admin-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: rgba(222, 51, 51, 0.1);
    border: 1.5px solid rgba(222, 51, 51, 0.3);
    display: flex; align-items: center; justify-content: center;
    color: var(--accent); font-size: 16px; flex-shrink: 0;
    overflow: hidden;
}

.admin-avatar img { width: 100%; height: 100%; object-fit: cover; }

.admin-info { flex: 1; min-width: 0; }
.admin-name { font-size: 13.5px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.admin-role { font-size: 10px; color: rgba(255,255,255,0.4); text-transform: uppercase; margin-top: 1px; }

.admin-chevron { font-size: 12px; color: rgba(255,255,255,0.3); transition: transform 0.2s; }
.admin-card.open .admin-chevron { transform: rotate(180deg); color: var(--accent); }

.admin-popup {
    position: absolute;
    bottom: calc(100% + 10px);
    left: 14px; right: 14px;
    background: #1e293b;
    border: 1px solid rgba(222, 51, 51, 0.3);
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 -8px 32px rgba(0,0,0,0.5);
    opacity: 0; transform: translateY(10px);
    pointer-events: none; transition: 0.2s ease;
}
.admin-popup.show { opacity: 1; transform: translateY(0); pointer-events: auto; }

.popup-header { padding: 14px; border-bottom: 1px solid rgba(255,255,255,0.05); background: rgba(0,0,0,0.1); }
.popup-header-name { font-size: 13px; font-weight: 600; color: #fff; }
.popup-header-role { font-size: 10px; color: var(--accent); text-transform: uppercase; margin-top: 2px; }

.popup-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; text-decoration: none; color: rgba(255,255,255,0.7); font-size: 13px; transition: 0.15s; }
.popup-item i { font-size: 15px; width: 20px; text-align: center; color: rgba(255,255,255,0.3); }
.popup-item:hover { background: rgba(255,255,255,0.05); color: #fff; padding-left: 18px; }
.popup-item:hover i { color: var(--accent); }

.popup-divider { height: 1px; background: rgba(255,255,255,0.05); margin: 4px 0; }
.popup-item.signout:hover { background: rgba(220,53,69,0.15); color: #ff9999; }

/* ── Mobile toggle ──────────────────────────────────── */
.sidebar-toggle {
    display: none; position: fixed; top: 16px; left: 16px; z-index: 600;
    width: 42px; height: 42px; border-radius: 10px; background: var(--primary);
    border: 1px solid rgba(222, 51, 51, 0.4); color: var(--accent); align-items: center; justify-content: center;
}

@media (max-width: 900px) {
    .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
    .sidebar.open { transform: translateX(0); }
    .sidebar-toggle { display: flex; }
    .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 99; backdrop-filter: blur(3px); }
    .sidebar-overlay.visible { display: block; }
}
</style>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>

<div class="sidebar" id="mainSidebar">
    <div class="sidebar-header">
        <a href="../dashboard/dashboard.php" class="sidebar-logo">
            <div class="logo-crest"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="logo-text"><span class="logo-title">MAMMS Prep</span><span class="logo-sub">Staff Portal</span></div>
        </a>
    </div>

    <div class="nav-links">
        <div class="nav-section-label">Main Menu</div>
        <a href="../dashboard/dashboard.php" class="nav-item <?= is_active('dashboard.php') ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="../admin/students.php" class="nav-item <?= is_active('students.php') ?>"><i class="bi bi-people-fill"></i> Students</a>
        <a href="../admin/teachers.php" class="nav-item <?= is_active('teachers.php') ?>"><i class="bi bi-person-badge-fill"></i> Teachers</a>
        <a href="../admin/assign_teacher.php" class="nav-item <?= is_active('assign_teacher.php') ?>"><i class="bi bi-person-plus-fill"></i> Assign Teacher</a>
        <a href="../admin/classes.php" class="nav-item <?= is_active('classes.php') ?>"><i class="bi bi-easel-fill"></i> Classes</a>
        <a href="../admin/subjects.php" class="nav-item <?= is_active('subjects.php') ?>"><i class="bi bi-book-half"></i> Subjects</a>

        <div class="nav-divider"></div>
        <div class="nav-section-label">Academic Records</div>
        <a href="../admin/attendance.php" class="nav-item <?= is_active('attendance.php') ?>"><i class="bi bi-calendar-check-fill"></i> Staff Attendance</a>
        <a href="../admin/student_attendance.php" class="nav-item <?= is_active('student_attendance.php') ?>"><i class="bi bi-calendar-week-fill"></i> Student Attendance</a>
        <a href="../admin/exams.php" class="nav-item <?= is_active('exams.php') ?>"><i class="bi bi-file-earmark-ruled-fill"></i> Exams</a>
        <a href="../admin/report_card.php" class="nav-item <?= is_active('report_card.php') ?>"><i class="bi bi-file-earmark-bar-graph-fill"></i> Report Cards</a>
        <a href="../admin/results.php" class="nav-item <?= is_active('results.php') ?>"><i class="bi bi-award-fill"></i> Results</a>

        <div class="nav-divider"></div>
        <div class="nav-section-label">Finance</div>
        <a href="../admin/fees.php" class="nav-item <?= is_active('fees.php') ?>"><i class="bi bi-cash-stack"></i> School Fees</a>
        <a href="../admin/canteen.php" class="nav-item <?= is_active('canteen.php') ?>"><i class="bi bi-egg-fried"></i> Canteen Fees</a>
        <a href="../admin/extra_classes.php" class="nav-item <?= is_active('extra_classes.php') ?>"><i class="bi bi-journal-plus"></i> Extra Class Fees</a>
    </div>

    <div class="sidebar-footer">
        <div class="admin-popup" id="adminPopup">
            <div class="popup-header">
                <div class="popup-header-name"><?php echo $admin_name; ?></div>
                <div class="popup-header-role">System Admin</div>
            </div>
            <a href="../auth/profile.php" class="popup-item"><i class="bi bi-person-circle"></i> My Profile</a>
            <a href="../auth/change_password.php" class="popup-item"><i class="bi bi-shield-lock"></i> Password</a>
            <div class="popup-divider"></div>
            <a href="../auth/logout.php" class="popup-item signout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
        </div>

        <div class="admin-card" id="adminCard" onclick="toggleAdminMenu()" role="button">
            <div class="admin-avatar">
                <?php if($profile_pic !== 'default_avatar.png' && file_exists("../uploads/profile_pics/" . $profile_pic)): ?>
                    <img src="../uploads/profile_pics/<?php echo $profile_pic; ?>" alt="Profile">
                <?php else: ?>
                    <i class="bi bi-person-fill"></i>
                <?php endif; ?>
            </div>
            <div class="admin-info">
                <div class="admin-name"><?php echo $admin_name; ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <i class="bi bi-chevron-up admin-chevron"></i>
        </div>
    </div>
</div>

<script>
function toggleAdminMenu() {
    const card = document.getElementById('adminCard');
    const popup = document.getElementById('adminPopup');
    const isOpen = popup.classList.toggle('show');
    card.classList.toggle('open', isOpen);
}

document.addEventListener('click', function (e) {
    const card = document.getElementById('adminCard');
    const popup = document.getElementById('adminPopup');
    if (card && popup && !card.contains(e.target) && !popup.contains(e.target)) {
        popup.classList.remove('show');
        card.classList.remove('open');
    }
});

function toggleSidebar() {
    const s = document.getElementById('mainSidebar');
    const ov = document.getElementById('sidebarOverlay');
    const open = s.classList.toggle('open');
    ov.classList.toggle('visible', open);
}

function closeSidebar() {
    document.getElementById('mainSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('visible');
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE FIT SCRIPT (Adapts pages to all devices)
   ════════════════════════════════════════════════════════ */
(function() {
    if (!document.querySelector('meta[name="viewport"]')) {
        let meta = document.createElement('meta');
        meta.name = "viewport";
        meta.content = "width=device-width, initial-scale=1.0";
        document.head.appendChild(meta);
    }

    function adjustPageLayout() {
        const sidebarWidth = 260;
        const contents = document.querySelectorAll('.content, .main-content');
        
        contents.forEach(content => {
            content.style.transition = "margin-left 0.3s ease, width 0.3s ease";
            if (window.innerWidth > 900) {
                content.style.marginLeft = sidebarWidth + "px";
                content.style.width = "calc(100% - " + sidebarWidth + "px)";
            } else {
                content.style.marginLeft = "0px";
                content.style.width = "100%";
            }
        });
    }

    window.addEventListener('resize', adjustPageLayout);
    document.addEventListener('DOMContentLoaded', adjustPageLayout);
    adjustPageLayout();
})();
</script>