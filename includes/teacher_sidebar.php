<?php
// Prevent declaring the function twice if files are included together
if (!function_exists('is_active')) {
    function is_active($page) {
        return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
    }
}

$teacher_name = isset($_SESSION['teacher_name']) ? htmlspecialchars($_SESSION['teacher_name']) : 'Teacher';
// Fetch profile pic from session if it exists
$profile_pic = isset($_SESSION['profile_pic']) ? $_SESSION['profile_pic'] : 'default_avatar.png';
?>

<style>
/* ════════════════════════════════════════════════════════
    SIDEBAR — Moms Preparatory SMS (Teacher Version)
   ════════════════════════════════════════════════════════ */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap');

:root {
    --primary:       #0f172a; /* Slate Navy */
    --accent:        #de3333; /* Crimson Red */
    --accent-dark:   #b91c1c;
    --sidebar-bg:    #0f172a;
    --sidebar-text:  rgba(255, 255, 255, 0.6);
    --sidebar-active: #fff;
}

.sidebar {
    width: var(--sidebar-width, 248px);
    height: 100vh;
    background: var(--sidebar-bg);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0;
    z-index: 100;
    overflow: hidden;
    font-family: 'Inter', sans-serif;
    border-right: 1px solid rgba(255, 255, 255, 0.05);
}

/* Rebranded watermark (Book/Education icon) */
.sidebar::before {
    content: '\F192'; /* Bootstrap book icon */
    font-family: "bootstrap-icons";
    position: absolute;
    font-size: 260px; line-height: 1;
    color: rgba(255, 255, 255, 0.02);
    bottom: -30px; right: -20px;
    pointer-events: none;
    z-index: 0;
}

/* Crimson accent stripe — right edge */
.sidebar::after {
    content: '';
    position: absolute;
    top: 0; right: 0; width: 3px; height: 100%;
    background: linear-gradient(180deg, transparent 0%, var(--accent) 50%, transparent 100%);
    opacity: 0.6; z-index: 1;
}

.sidebar > * { position: relative; z-index: 2; }

/* ── Brand ──────────────────────────────────────────── */
.sidebar-header {
    padding: 24px 20px;
    flex-shrink: 0;
}

.sidebar-logo {
    display: flex; align-items: center; gap: 12px; text-decoration: none;
}

.logo-crest {
    width: 42px; height: 42px; border-radius: 10px;
    background: var(--accent);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: #fff; font-size: 20px;
    box-shadow: 0 4px 10px rgba(222, 51, 51, 0.3);
    transition: transform 0.2s;
}
.sidebar-logo:hover .logo-crest { transform: scale(1.05); }

.logo-text { display: flex; flex-direction: column; line-height: 1.2; }
.logo-title { font-family: 'Poppins', sans-serif; font-size: 16px; font-weight: 700; color: #fff; letter-spacing: -0.01em; }
.logo-sub   { font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--accent); }

/* ── Section Labels ─────────────────────────────────── */
.nav-section-label {
    padding: 20px 20px 8px;
    font-size: 10px; font-weight: 700;
    letter-spacing: 0.14em; text-transform: uppercase;
    color: rgba(255, 255, 255, 0.25);
    flex-shrink: 0;
}

/* ── Scrollable nav ─────────────────────────────────── */
.nav-links {
    flex: 1;
    padding: 0 12px 20px;
    overflow-y: auto;
    scrollbar-width: none;
}
.nav-links::-webkit-scrollbar { display: none; }

/* ── Nav items ──────────────────────────────────────── */
.nav-item {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    text-decoration: none;
    color: var(--sidebar-text);
    font-size: 14px; font-weight: 500;
    position: relative;
    transition: all 0.2s ease;
    margin-bottom: 4px;
}
.nav-item i { font-size: 18px; flex-shrink: 0; width: 22px; text-align: center; }
.nav-item:hover { background: rgba(255, 255, 255, 0.05); color: #fff; }

.nav-item.active { 
    background: rgba(222, 51, 51, 0.1); 
    color: #fff; 
    font-weight: 600; 
}
.nav-item.active i { color: var(--accent); }
.nav-item.active::after {
    content: '';
    position: absolute; right: -12px; top: 50%; transform: translateY(-50%);
    width: 4px; height: 20px; background: var(--accent); border-radius: 4px 0 0 4px;
}

.nav-divider { height: 1px; background: rgba(255, 255, 255, 0.05); margin: 12px 14px; }

/* ── Footer ── */
.sidebar-footer {
    padding: 16px;
    background: rgba(0, 0, 0, 0.2);
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.user-card {
    display: flex; align-items: center; gap: 10px;
    padding: 10px; border-radius: 10px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.05);
    cursor: pointer;
    transition: all 0.2s;
}
.user-card:hover { background: rgba(255, 255, 255, 0.06); border-color: var(--accent); }

.user-avatar {
    width: 36px; height: 36px; border-radius: 8px;
    background: var(--accent);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 16px; flex-shrink: 0; overflow: hidden;
}
.user-avatar img { width: 100%; height: 100%; object-fit: cover; }

.user-info { flex: 1; min-width: 0; }
.user-name { font-size: 13px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-role { font-size: 10px; color: var(--sidebar-text); text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; }

.user-popup {
    position: absolute; bottom: 80px; left: 16px; right: 16px;
    background: #1e293b; border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; overflow: hidden;
    box-shadow: 0 10px 25px rgba(0,0,0,0.4);
    opacity: 0; transform: translateY(10px);
    pointer-events: none; transition: 0.2s ease;
}
.user-popup.show { opacity: 1; transform: translateY(0); pointer-events: auto; }

.popup-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; color: #cbd5e1; font-size: 13.5px; transition: 0.2s; }
.popup-item:hover { background: rgba(255, 255, 255, 0.05); color: #fff; }
.popup-item i { color: var(--accent); }
.popup-item.signout:hover { background: #fee2e2; color: #b91c1c; }

/* ── Mobile toggle ── */
.sidebar-toggle {
    display: none; position: fixed; top: 15px; left: 15px; z-index: 600;
    width: 40px; height: 40px; border-radius: 10px; background: var(--primary);
    border: 1px solid rgba(255,255,255,0.1); color: #fff; align-items: center; justify-content: center;
}

@media (max-width: 900px) {
    .sidebar { transform: translateX(-100%); transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .sidebar.open { transform: translateX(0); }
    .sidebar-toggle { display: flex; }
    .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99; backdrop-filter: blur(4px); }
    .sidebar-overlay.visible { display: block; }
}
</style>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>

<div class="sidebar" id="mainSidebar">
    <div class="sidebar-header">
        <a href="../teacher/dashboard.php" class="sidebar-logo">
            <div class="logo-crest"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="logo-text">
                <span class="logo-title">MAMMS PREP</span>
                <span class="logo-sub">Teacher Portal</span>
            </div>
        </a>
    </div>

    <div class="nav-links">
        <div class="nav-section-label">General</div>
        <a href="../teacher/dashboard.php" class="nav-item <?= is_active('dashboard.php') ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
        <a href="../teacher/my_classes.php" class="nav-item <?= is_active('my_classes.php') ?>"><i class="bi bi-easel2-fill"></i> My Classes</a>
        <a href="../teacher/students.php" class="nav-item <?= is_active('students.php') ?>"><i class="bi bi-people-fill"></i> Students</a>

        <div class="nav-divider"></div>
        <div class="nav-section-label">Academic</div>
        <a href="../teacher/attendance.php" class="nav-item <?= is_active('attendance.php') ?>"><i class="bi bi-calendar-check-fill"></i> Attendance</a>
        <a href="../admin/exams.php" class="nav-item <?= is_active('exams.php') ?>"><i class="bi bi-file-earmark-ruled-fill"></i> Exams</a>
        <a href="../admin/results.php" class="nav-item <?= is_active('results.php') ?>"><i class="bi bi-file-earmark-bar-graph-fill"></i> Gradebook</a>
        <a href="../admin/report_card.php" class="nav-item <?= is_active('report_card.php') ?>"><i class="bi bi-card-checklist"></i> Report Cards</a>

        <div class="nav-divider"></div>
        <div class="nav-section-label">Finance</div>
        <a href="../teacher/extra_classes.php" class="nav-item <?= is_active('extra_classes.php') ?>"><i class="bi bi-cash-stack"></i> Extra Classes</a>
    </div>

    <div class="sidebar-footer">
        <div class="user-popup" id="userPopup">
            <a href="../auth/profile.php" class="popup-item"><i class="bi bi-person-circle"></i> My Profile</a>
            <a href="../auth/change_password.php" class="popup-item"><i class="bi bi-shield-lock-fill"></i> Password</a>
            <div class="nav-divider"></div>
            <a href="../auth/logout.php" class="popup-item signout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
        </div>

        <div class="user-card" id="userCard" onclick="toggleUserMenu()">
            <div class="user-avatar">
                <?php if($profile_pic !== 'default_avatar.png'): ?>
                    <img src="../uploads/profile_pics/<?php echo $profile_pic; ?>" alt="Profile">
                <?php else: ?>
                    <i class="bi bi-person-fill"></i>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo $teacher_name; ?></div>
                <div class="user-role">Teacher</div>
            </div>
            <i class="bi bi-chevron-expand" style="color: rgba(255,255,255,0.3); font-size: 14px;"></i>
        </div>
    </div>
</div>

<script>
function toggleUserMenu() {
    document.getElementById('userPopup').classList.toggle('show');
}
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
// Close popup on outside click
window.addEventListener('click', function(e) {
    if (!document.getElementById('userCard').contains(e.target)) {
        document.getElementById('userPopup').classList.remove('show');
    }
});
</script>