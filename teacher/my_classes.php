<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$today   = date('Y-m-d');

// 1. Get Teacher ID
$t_stmt = $conn->prepare("SELECT id FROM teachers WHERE email = (SELECT email FROM users WHERE id = ?)");
$t_stmt->bind_param("i", $user_id);
$t_stmt->execute();
$teacher_id = $t_stmt->get_result()->fetch_assoc()['id'] ?? 0;

// 2. Fetch assignments
$stmt = $conn->prepare("
    SELECT c.class_name, s.subject_name, c.id AS class_id, s.id AS subject_id
    FROM teacher_assignments ta
    JOIN classes c ON ta.class_id = c.id
    JOIN subjects s ON ta.subject_id = s.id
    WHERE ta.teacher_id = ?
    ORDER BY c.class_name ASC, s.subject_name ASC
");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$assignments     = $stmt->get_result();
$assignments_data = $assignments->fetch_all(MYSQLI_ASSOC);
$total_assigned  = count($assignments_data);

// Collect unique class count
$unique_classes   = count(array_unique(array_column($assignments_data, 'class_id')));
$unique_subjects  = count(array_unique(array_column($assignments_data, 'subject_id')));

include("../includes/header.php");
include("../includes/teacher_sidebar.php");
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
}

/* ── Page heading ──────────────────────────────────────── */
.page-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    margin-bottom: 28px; padding-bottom: 22px;
    border-bottom: 1.5px solid var(--border);
    animation: fadeSlideDown 0.55s ease both;
}
.page-header-left h1 {
    font-family: var(--font-head);
    font-size: 28px; font-weight: 700;
    color: var(--primary); line-height: 1.1; margin-bottom: 6px;
    letter-spacing: -0.02em;
}
.page-header-left p { font-size: 13.5px; color: var(--text-light); }
.page-header-right  { display: flex; align-items: center; gap: 10px; }

.date-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--white); border: 1px solid var(--border);
    border-radius: 8px; padding: 8px 16px;
    font-size: 13px; color: var(--text-mid); font-weight: 600;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}
.date-badge i { color: var(--accent); flex-shrink: 0; }

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 16px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Summary pills ─────────────────────────────────────── */
.summary-row {
    display: flex; gap: 16px; margin-bottom: 24px;
    animation: fadeSlideUp 0.5s ease both;
}

.summary-pill {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 20px; border-radius: 12px;
    background: var(--white); border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); flex: 1; min-width: 180px;
}

.summary-pill-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: 18px;
}

.spi-assignments { background: #f1f5f9; color: var(--primary); }
.spi-classes     { background: #f0fdf4; color: #16a34a; }
.spi-subjects    { background: #fffbeb; color: #d97706; }

.summary-pill-value {
    font-family: var(--font-head);
    font-size: 22px; font-weight: 700; color: var(--primary); line-height: 1;
}
.summary-pill-label {
    font-size: 11px; color: var(--text-light); font-weight: 700;
    letter-spacing: 0.05em; text-transform: uppercase; margin-top: 4px;
}

/* ── Main table card ───────────────────────────────────── */
.table-card {
    background: var(--white);
    border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: hidden;
    animation: fadeSlideUp 0.55s 0.1s ease both;
}

.sms-table { width: 100%; border-collapse: collapse; }
.sms-table thead tr { background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.sms-table thead th {
    padding: 14px 20px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--text-light);
    text-align: left; white-space: nowrap;
}
.sms-table thead th.th-actions { text-align: right; }

.sms-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.sms-table tbody tr:last-child { border-bottom: none; }
.sms-table tbody tr:hover { background: var(--off-white); }
.sms-table tbody td { padding: 14px 20px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

.td-num { font-family: monospace; font-size: 14px; color: var(--text-light); width: 48px; text-align: center; }

/* Class badge */
.class-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 6px;
    background: #f1f5f9; border: 1px solid var(--border);
    font-size: 13px; font-weight: 600; color: var(--primary-light);
}
.class-badge i { font-size: 13px; color: var(--accent); }

/* Subject name */
.td-subject { font-weight: 600; color: var(--primary); font-size: 14.5px; }
.td-subject-icon {
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px; border-radius: 8px;
    background: rgba(15, 23, 42, 0.05); color: var(--primary-light); font-size: 14px;
    margin-right: 10px; vertical-align: middle; flex-shrink: 0;
}

/* Actions cell */
.td-actions { text-align: right; white-space: nowrap; }

.action-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 9px 16px; border-radius: 8px;
    font-family: var(--font-main); font-size: 13px; font-weight: 600;
    text-decoration: none; transition: all 0.2s;
}

.btn-outline { background: #fff; border: 1.5px solid var(--border); color: var(--primary); margin-right: 8px; }
.btn-outline:hover { border-color: var(--primary); background: var(--off-white); transform: translateY(-1px); }

.btn-primary-sms { background: var(--accent); border: 1.5px solid var(--accent); color: #fff; }
.btn-primary-sms:hover { background: var(--accent-dark); border-color: var(--accent-dark); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(222, 51, 51, 0.2); }

/* ── Empty state ───────────────────────────────────────── */
.empty-state {
    display: flex; flex-direction: column; align-items: center;
    justify-content: center; padding: 64px 24px; text-align: center; gap: 12px;
}
.empty-icon {
    width: 70px; height: 70px; border-radius: 50%;
    background: var(--off-white); border: 1.5px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    color: var(--text-light); font-size: 32px; margin-bottom: 8px;
}
.empty-title { font-family: var(--font-head); font-size: 22px; font-weight: 700; color: var(--primary); }
.empty-sub   { font-size: 14px; color: var(--text-light); max-width: 380px; line-height: 1.6; }

@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }

@media (max-width: 900px) { .page-header { flex-direction: column; align-items: flex-start; gap: 12px; } .summary-row { flex-direction: column; } }
@media (max-width: 680px) { .td-actions .action-btn span { display: none; } .action-btn { padding: 8px 10px; } }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="../teacher/dashboard.php">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">My Classes</span>
            </div>
        </div>
        <div class="topbar-right">
            <a href="#" class="tb-icon-btn" title="Notifications"><i class="bi bi-bell"></i><span class="tb-badge"></span></a>
            <div class="tb-sep"></div>
            <div class="tb-user">
                <div class="tb-user-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="tb-user-info">
                    <div class="tb-user-name"><?php echo htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?></div>
                    <div class="tb-user-role">Teacher</div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="page-header">
            <div class="page-header-left">
                <h1>My Academic Load</h1>
                <p>Overview of classes and subjects assigned to your teaching profile</p>
            </div>
            <div class="page-header-right">
                <div class="date-badge">
                    <i class="bi bi-calendar3"></i>
                    <?php echo date('l, d F Y'); ?>
                </div>
            </div>
        </div>

        <?php if ($total_assigned > 0): ?>
        <div class="summary-row">
            <div class="summary-pill">
                <div class="summary-pill-icon spi-assignments"><i class="bi bi-journal-text"></i></div>
                <div><div class="summary-pill-value"><?php echo $total_assigned; ?></div><div class="summary-pill-label">Total Load</div></div>
            </div>
            <div class="summary-pill">
                <div class="summary-pill-icon spi-classes"><i class="bi bi-easel"></i></div>
                <div><div class="summary-pill-value"><?php echo $unique_classes; ?></div><div class="summary-pill-label">Unique Classes</div></div>
            </div>
            <div class="summary-pill">
                <div class="summary-pill-icon spi-subjects"><i class="bi bi-book"></i></div>
                <div><div class="summary-pill-value"><?php echo $unique_subjects; ?></div><div class="summary-pill-label">Subjects Taught</div></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="section-label">Assigned Classes</div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th style="width:48px; text-align:center;">#</th>
                            <th>Class Level</th>
                            <th>Subject Name</th>
                            <th class="th-actions">Manage</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($total_assigned > 0):
                        foreach ($assignments_data as $i => $row):
                    ?>
                        <tr>
                            <td class="td-num"><?php echo $i + 1; ?></td>
                            <td>
                                <span class="class-badge">
                                    <i class="bi bi-mortarboard-fill"></i>
                                    <?php echo htmlspecialchars($row['class_name']); ?>
                                </span>
                            </td>
                            <td class="td-subject">
                                <span class="td-subject-icon"><i class="bi bi-book-half"></i></span>
                                <?php echo htmlspecialchars($row['subject_name']); ?>
                            </td>
                            <td class="td-actions">
                                <a href="students.php?class_id=<?php echo $row['class_id']; ?>" class="action-btn btn-outline">
                                    <i class="bi bi-people"></i> <span>View Students</span>
                                </a>
                                <a href="../admin/results.php?class_id=<?php echo $row['class_id']; ?>&exam_id=1" class="action-btn btn-primary-sms">
                                    <i class="bi bi-pencil-square"></i> <span>Gradebook</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-icon"><i class="bi bi-easel"></i></div>
                                    <div class="empty-title">No assignments found</div>
                                    <div class="empty-sub">Your academic schedule hasn't been set yet. Please contact the administrator.</div>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>