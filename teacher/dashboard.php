<?php
session_start();

// Security check: Only allow teachers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once("../config/db.php");
include("../includes/header.php");
include("../includes/teacher_sidebar.php");

$user_id      = $_SESSION['user_id'];
$today        = date('Y-m-d');
$display_name = $_SESSION['teacher_name'] ?? 'Teacher';

// ── Resolve teacher record ─────────────────────────────
$teacher_id = 0;
$t_stmt = $conn->prepare("SELECT id, name FROM teachers WHERE email = (SELECT email FROM users WHERE id = ?)");
$t_stmt->bind_param("i", $user_id);
$t_stmt->execute();
$t_res = $t_stmt->get_result()->fetch_assoc();

if ($t_res) {
    $teacher_id = $t_res['id'];
    if (!isset($_SESSION['teacher_name'])) {
        $_SESSION['teacher_name'] = $t_res['name'];
        $display_name = $t_res['name'];
    }
}

// ── Attendance: students present today across teacher's classes ──
$present_today = 0;
$total_in_classes = 0;

if ($teacher_id > 0) {
    $att_query = $conn->prepare("
        SELECT COUNT(*) as count FROM student_attendance
        WHERE date = ? AND status = 'Present'
        AND class_id IN (SELECT class_id FROM teacher_assignments WHERE teacher_id = ?)
    ");
    $att_query->bind_param("si", $today, $teacher_id);
    $att_query->execute();
    $present_today = $att_query->get_result()->fetch_assoc()['count'] ?? 0;

    $total_query = $conn->prepare("
        SELECT COUNT(*) as count FROM students
        WHERE class_id IN (SELECT class_id FROM teacher_assignments WHERE teacher_id = ?)
    ");
    $total_query->bind_param("i", $teacher_id);
    $total_query->execute();
    $total_in_classes = $total_query->get_result()->fetch_assoc()['count'] ?? 0;
}

// ── General stats ──────────────────────────────────────
$students = $conn->query("SELECT COUNT(*) as total FROM students")->fetch_assoc()['total'] ?? 0;
$classes  = $conn->query("SELECT COUNT(*) as total FROM classes")->fetch_assoc()['total'] ?? 0;
$subjects = $conn->query("SELECT COUNT(*) as total FROM subjects")->fetch_assoc()['total'] ?? 0;

$attendance_pct = $total_in_classes > 0
    ? round(($present_today / $total_in_classes) * 100)
    : 0;
?>

<style>
/* Moms Prep Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap');

:root {
    --primary:       #0f172a; /* Slate Navy */
    --primary-dark:  #020617;
    --primary-light: #334155; 
    --accent:        #de3333; /* Crimson Red */
    --accent-dark:   #b91c1c; 
    --accent-faint:  rgba(222, 51, 51, 0.08);
    --off-white:     #f8fafc;
    --border:        #e2e8f0;
    --text-mid:      #475569;
    --text-light:    #94a3b8;
    --font-head:     'Poppins', sans-serif;
    --font-main:     'Inter', sans-serif;

    /* Per-card accent colours */
    --c-students: #0284c7; /* Sky Blue */
    --c-classes:  #16a34a; /* Emerald */
    --c-subjects: #d97706; /* Amber */
}

/* ── Page heading ──────────────────────────────────────── */
.dash-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 28px;
    padding-bottom: 22px;
    border-bottom: 1.5px solid var(--border);
    animation: fadeSlideDown 0.55s ease both;
}

.dash-header-left h1 {
    font-family: var(--font-head);
    font-size: 28px; font-weight: 700;
    color: var(--primary); line-height: 1.1; margin-bottom: 6px;
    letter-spacing: -0.02em;
}

.dash-header-left p { font-size: 13.5px; color: var(--text-light); }
.dash-header-left p strong { color: var(--primary); font-weight: 700; }

.dash-header-right { display: flex; align-items: center; gap: 10px; }

.date-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--white); border: 1px solid var(--border);
    border-radius: 8px; padding: 8px 14px;
    font-size: 13px; color: var(--text-mid); font-weight: 600;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}
.date-badge i { color: var(--accent); flex-shrink: 0; }

.session-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--primary); border-radius: 8px; padding: 8px 16px;
    font-size: 12px; letter-spacing: 0.05em; text-transform: uppercase;
    color: var(--white); font-weight: 600;
}
.session-dot {
    width: 6px; height: 6px; border-radius: 50%;
    background: var(--accent); animation: pulse 2s ease infinite;
}

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--accent);
    margin-bottom: 16px;
}
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

/* ════════════════════════════════════════════════════════
   ATTENDANCE HERO CARD
   ════════════════════════════════════════════════════════ */
.hero-card {
    background: var(--primary);
    border-radius: 12px;
    padding: 0;
    overflow: hidden;
    position: relative;
    margin-bottom: 32px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.15);
    animation: fadeSlideUp 0.55s ease both;
}

/* Subtle data watermark */
.hero-card::before {
    content: '\F3D6'; /* Bootstrap graph-up-arrow icon */
    font-family: "bootstrap-icons";
    position: absolute;
    font-size: 200px; line-height: 1;
    color: rgba(255,255,255,0.02);
    right: -10px; bottom: -30px;
    pointer-events: none;
}

/* Crimson top accent stripe */
.hero-card::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--accent), var(--accent-dark), var(--accent));
}

.hero-body {
    padding: 32px 36px 28px;
    position: relative; z-index: 1;
}

.hero-top-row {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 24px;
}

.hero-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600;
    color: #fff;
    display: flex; align-items: center; gap: 10px;
}

.hero-title i { color: var(--accent); font-size: 18px; }

.hero-date {
    font-size: 12px; color: rgba(255,255,255,0.4);
    font-weight: 500; letter-spacing: 0.04em; text-transform: uppercase;
}

/* Main metric row */
.hero-metric-row {
    display: flex; align-items: center; justify-content: space-between;
    gap: 24px;
}

.hero-metric-left { display: flex; align-items: center; gap: 20px; }

.hero-icon-wrap {
    width: 60px; height: 60px; border-radius: 12px;
    background: rgba(222, 51, 51, 0.15);
    border: 1.5px solid rgba(222, 51, 51, 0.25);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    color: var(--accent); font-size: 26px;
}

.hero-metric-label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: rgba(255,255,255,0.45);
    margin-bottom: 6px;
}

.hero-metric-value {
    font-family: var(--font-head);
    font-size: 40px; font-weight: 700; line-height: 1;
    color: var(--white);
}

.hero-metric-sub {
    font-size: 13.5px; font-weight: 400;
    color: rgba(255,255,255,0.4);
    margin-top: 4px;
}

/* Attendance percentage ring */
.hero-ring-wrap {
    display: flex; align-items: center; gap: 14px; flex-shrink: 0;
}

.ring-label {
    text-align: right;
}

.ring-label-pct {
    font-family: var(--font-head);
    font-size: 26px; font-weight: 700; color: #fff;
    line-height: 1;
}

.ring-label-sub {
    font-size: 10px; color: rgba(255,255,255,0.35);
    letter-spacing: 0.08em; text-transform: uppercase; font-weight: 700;
}

/* SVG ring */
.ring-svg { transform: rotate(-90deg); }

.ring-track { fill: none; stroke: rgba(255,255,255,0.08); stroke-width: 5; }
.ring-fill  {
    fill: none; stroke: var(--accent); stroke-width: 5;
    stroke-linecap: round;
    stroke-dasharray: 163; /* 2π × 26 */
    stroke-dashoffset: <?php echo 163 - (163 * $attendance_pct / 100); ?>;
    transition: stroke-dashoffset 1s ease;
}

/* Take Register button */
.hero-action {
    display: flex; flex-direction: column; align-items: flex-end; gap: 8px;
}

.register-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px; border-radius: 8px;
    background: var(--accent); color: var(--white);
    font-family: var(--font-main);
    font-size: 14px; font-weight: 700;
    text-decoration: none; border: none; cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.3);
    white-space: nowrap;
}
.register-btn:hover {
    background: var(--accent-dark); color: var(--white);
    transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.4);
}
.register-btn:active { transform: translateY(0); }
.register-btn i { font-size: 16px; }

/* Progress bar at bottom of hero */
.hero-bar {
    height: 4px;
    background: rgba(255,255,255,0.05);
    position: relative; z-index: 1;
}

.hero-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--accent), var(--accent-dark));
    width: <?php echo $attendance_pct; ?>%;
    transition: width 1.2s cubic-bezier(0.4,0,0.2,1);
}

/* ════════════════════════════════════════════════════════
   STAT CARDS
   ════════════════════════════════════════════════════════ */
.stats-grid {
    display: grid; grid-template-columns: repeat(3, 1fr);
    gap: 18px; margin-bottom: 28px;
}

.stat-card {
    background: var(--white); border-radius: 12px; padding: 26px 24px;
    border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    position: relative; overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    animation: fadeSlideUp 0.55s ease both;
}

.stat-card:nth-child(1) { animation-delay: 0.08s; }
.stat-card:nth-child(2) { animation-delay: 0.16s; }
.stat-card:nth-child(3) { animation-delay: 0.24s; }

.stat-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0;
    height: 4px;
}
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06); }

.card-students::before { background: var(--c-students); }
.card-classes::before  { background: var(--c-classes); }
.card-subjects::before { background: var(--c-subjects); }

.stat-card .wm-icon {
    position: absolute; bottom: -12px; right: -8px;
    opacity: 0.03; pointer-events: none;
}

.card-top {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 14px;
}

.card-label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--text-light);
}

.card-icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}

.icon-students { background: #f0f9ff; color: var(--c-students); }
.icon-classes  { background: #f0fdf4; color: var(--c-classes); }
.icon-subjects { background: #fffbeb; color: var(--c-subjects); }

.card-number {
    font-family: var(--font-head);
    font-size: 38px; font-weight: 700; line-height: 1;
    color: var(--primary); margin-bottom: 12px;
}

.card-footer-row {
    display: flex; align-items: center; justify-content: space-between;
    padding-top: 12px; border-top: 1px solid var(--border);
}

.card-meta { font-size: 12.5px; color: var(--text-light); font-weight: 500; }

/* ════════════════════════════════════════════════════════
   QUICK LINKS PANEL
   ════════════════════════════════════════════════════════ */
.quick-panel {
    background: var(--white); border-radius: 12px; padding: 28px;
    border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    animation: fadeSlideUp 0.55s 0.3s ease both;
}

.quick-panel-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600; color: var(--primary); margin-bottom: 4px;
}
.quick-panel-sub { font-size: 13px; color: var(--text-light); margin-bottom: 24px; }

.quick-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }

.quick-btn {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px; border-radius: 8px;
    border: 1.5px solid var(--border); background: var(--off-white);
    text-decoration: none; color: var(--primary);
    font-family: var(--font-main);
    font-size: 13.5px; font-weight: 600;
    transition: all 0.2s ease;
}
.quick-btn:hover {
    background: var(--primary); border-color: var(--primary); color: var(--white);
    transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15, 23, 42, 0.1);
}
.quick-btn:hover .qb-icon { background: rgba(255,255,255,0.1); border-color: transparent; color: #fff; }

.qb-icon {
    width: 34px; height: 34px; border-radius: 8px;
    background: var(--white); border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: var(--primary-light); font-size: 15px;
    transition: all 0.2s;
}

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from { opacity:0; transform:translateY(-14px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeSlideUp   { from { opacity:0; transform:translateY(16px); }  to { opacity:1; transform:translateY(0); } }
@keyframes pulse         { 0%,100% { opacity:1; } 50% { opacity:0.35; } }

/* ── Responsive ────────────────────────────────────────── */
@media (max-width: 1100px) { .quick-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 900px)  {
    .hero-metric-row { flex-direction: column; align-items: flex-start; gap: 16px; }
    .hero-action { align-items: flex-start; }
    .hero-ring-wrap { display: none; }
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .dash-header { flex-direction: column; align-items: flex-start; gap: 12px; }
}
@media (max-width: 580px) {
    .stats-grid { grid-template-columns: 1fr; }
    .quick-grid { grid-template-columns: 1fr 1fr; }
    .hero-body { padding: 24px 20px; }
}
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <span class="crumb-current">Teacher Dashboard</span>
            </div>
        </div>
        <div class="topbar-right">
            <a href="#" class="tb-icon-btn" title="Notifications">
                <i class="bi bi-bell"></i>
                <span class="tb-badge"></span>
            </a>
            <div class="tb-sep"></div>
            <div class="tb-user">
                <div class="tb-user-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="tb-user-info">
                    <div class="tb-user-name"><?php echo htmlspecialchars($display_name); ?></div>
                    <div class="tb-user-role">Class Teacher</div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="dash-header">
            <div class="dash-header-left">
                <h1>Teacher Dashboard</h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($display_name); ?></strong> — here's your overview for today.</p>
            </div>
            <div class="dash-header-right">
                <div class="date-badge">
                    <i class="bi bi-calendar3"></i>
                    <?php echo date('l, d F Y'); ?>
                </div>
                <div class="session-badge">
                    <div class="session-dot"></div>
                    Academic Year <?php echo date('Y') . '/' . (date('Y') + 1); ?>
                </div>
            </div>
        </div>

        <div class="section-label">Today's Attendance</div>

        <div class="hero-card">
            <div class="hero-body">

                <div class="hero-top-row">
                    <div class="hero-title">
                        <i class="bi bi-person-check-fill"></i>
                        My Classes — Present Today
                    </div>
                    <div class="hero-date"><?php echo date('M d, Y'); ?></div>
                </div>

                <div class="hero-metric-row">

                    <div class="hero-metric-left">
                        <div class="hero-icon-wrap">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <div class="hero-metric-label">Students Present</div>
                            <div class="hero-metric-value"><?php echo $present_today; ?></div>
                            <div class="hero-metric-sub">
                                of <?php echo $total_in_classes; ?> total enrolled
                            </div>
                        </div>
                    </div>

                    <div class="hero-ring-wrap">
                        <div class="ring-label">
                            <div class="ring-label-pct"><?php echo $attendance_pct; ?>%</div>
                            <div class="ring-label-sub">Marked Present</div>
                        </div>
                        <svg class="ring-svg" width="64" height="64" viewBox="0 0 64 64">
                            <circle class="ring-track" cx="32" cy="32" r="26"/>
                            <circle class="ring-fill"  cx="32" cy="32" r="26"/>
                        </svg>
                    </div>

                    <div class="hero-action">
                        <a href="../teacher/attendance.php" class="register-btn">
                            <i class="bi bi-pencil-square"></i>
                            Take Register
                        </a>
                    </div>

                </div>
            </div>

            <div class="hero-bar">
                <div class="hero-bar-fill"></div>
            </div>
        </div>

        <div class="section-label">School Overview</div>

        <div class="stats-grid">

            <div class="stat-card card-students">
                <div class="card-top">
                    <span class="card-label">Students</span>
                    <div class="card-icon icon-students">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <div class="card-number" data-target="<?php echo $students; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Total enrolled</span>
                </div>
                <i class="bi bi-people wm-icon" style="font-size: 80px;"></i>
            </div>

            <div class="stat-card card-classes">
                <div class="card-top">
                    <span class="card-label">Active Classes</span>
                    <div class="card-icon icon-classes">
                        <i class="bi bi-easel"></i>
                    </div>
                </div>
                <div class="card-number" data-target="<?php echo $classes; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Campus-wide</span>
                </div>
                <i class="bi bi-easel wm-icon" style="font-size: 80px;"></i>
            </div>

            <div class="stat-card card-subjects">
                <div class="card-top">
                    <span class="card-label">Total Subjects</span>
                    <div class="card-icon icon-subjects">
                        <i class="bi bi-book"></i>
                    </div>
                </div>
                <div class="card-number" data-target="<?php echo $subjects; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Active curriculum</span>
                </div>
                <i class="bi bi-book wm-icon" style="font-size: 80px;"></i>
            </div>

        </div>

        <div class="section-label">Quick Access</div>

        <div class="quick-panel">
            <div class="quick-panel-title">Management Tools</div>
            <p class="quick-panel-sub">Access your essential daily tasks</p>
            <div class="quick-grid">

                <a href="../teacher/attendance.php" class="quick-btn">
                    <div class="qb-icon"><i class="bi bi-calendar-check"></i></div>
                    Mark Attendance
                </a>

                <a href="../teacher/results.php" class="quick-btn">
                    <div class="qb-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
                    Enter Results
                </a>

                <a href="../teacher/exams.php" class="quick-btn">
                    <div class="qb-icon"><i class="bi bi-file-earmark-ruled"></i></div>
                    View Exams
                </a>

                <a href="../teacher/students.php" class="quick-btn">
                    <div class="qb-icon"><i class="bi bi-people"></i></div>
                    My Students
                </a>

                <a href="../profile/profile.php" class="quick-btn">
                    <div class="qb-icon"><i class="bi bi-person-circle"></i></div>
                    My Profile
                </a>

                <a href="../logout.php" class="quick-btn" style="color: var(--accent);">
                    <div class="qb-icon" style="color: var(--accent);"><i class="bi bi-box-arrow-right"></i></div>
                    Logout
                </a>

            </div>
        </div>

    </div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* Count-up animation */
document.addEventListener('DOMContentLoaded', function () {
    const easeOut = t => 1 - Math.pow(1 - t, 3);
    document.querySelectorAll('.card-number[data-target]').forEach((el, i) => {
        const target = parseInt(el.dataset.target, 10) || 0;
        setTimeout(() => {
            let start = null;
            (function tick(ts) {
                if (!start) start = ts;
                const p = Math.min((ts - start) / 900, 1);
                el.textContent = Math.floor(easeOut(p) * target);
                if (p < 1) requestAnimationFrame(tick);
                else el.textContent = target;
            })(performance.now());
        }, 300 + i * 80);
    });
});
</script>