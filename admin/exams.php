<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$role = $_SESSION['role'];

// Handle form submission (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $exam_name = $_POST['exam_name'];
    $term      = $_POST['term'];
    $year      = $_POST['year'];
    $status    = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO exams (exam_name, term, year, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $exam_name, $term, $year, $status);
    $stmt->execute();

    header("Location: exams.php?success=1");
    exit();
}

// Fetch exams
$result = $conn->query("
    SELECT * FROM exams
    ORDER BY year DESC,
        CASE WHEN status = 'Active'    THEN 1
             WHEN status = 'Upcoming'  THEN 2
             ELSE 3 END ASC
");
$exams       = $result->fetch_all(MYSQLI_ASSOC);
$total_exams = count($exams);

// Summary counts
$active_count    = count(array_filter($exams, fn($e) => $e['status'] === 'Active'));
$upcoming_count  = count(array_filter($exams, fn($e) => $e['status'] === 'Upcoming'));
$completed_count = count(array_filter($exams, fn($e) => $e['status'] === 'Completed'));

include("../includes/header.php");
include($role === 'teacher' ? "../includes/teacher_sidebar.php" : "../includes/sidebar.php");
?>

<style>
/* Moms Prep Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap');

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

    /* Status Colors */
    --status-active: #16a34a; /* Green */
    --status-upcoming: #d97706; /* Amber */
    --status-completed: #64748b; /* Slate Gray */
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
.page-header-right { display: flex; align-items: center; gap: 10px; }

.year-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--primary); border-radius: 8px; padding: 8px 16px;
    font-size: 12.5px; letter-spacing: 0.07em; text-transform: uppercase;
    color: var(--white); font-weight: 600;
}
.year-dot { width:6px; height:6px; border-radius:50%; background:var(--accent); animation: pulse 2s ease infinite; }

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 14px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Alert banners ─────────────────────────────────────── */
.sms-alert {
    display: flex; align-items: center; gap: 13px;
    padding: 16px 20px; border-radius: 8px; margin-bottom: 24px;
    font-size: 14px; animation: fadeSlideUp 0.4s ease both;
}
.sms-alert i { font-size: 20px; flex-shrink: 0; }
.sms-alert strong { font-weight: 600; }
.alert-success-sms { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
.alert-info-sms    { background:#f1f5f9; border:1px solid var(--border); color:var(--primary); }
.alert-info-sms i  { color: var(--primary-light); }

/* ── Summary pills ─────────────────────────────────────── */
.summary-row {
    display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap;
    animation: fadeSlideUp 0.5s ease both;
}
.summary-pill {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 20px; border-radius: 10px;
    background: var(--white); border: 1px solid var(--border);
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    flex: 1; min-width: 200px;
}
.spi-icon {
    width: 44px; height: 44px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
.spi-total     { background:#f1f5f9; color:var(--primary); }
.spi-active    { background:#dcfce7; color:var(--status-active); }
.spi-upcoming  { background:#fef3c7; color:var(--status-upcoming); }
.spi-completed { background:#f1f5f9; color:var(--status-completed); }

.spi-value { font-family:var(--font-head); font-size:24px; font-weight:700; color:var(--primary); line-height:1; margin-bottom:4px; }
.spi-label { font-size:12px; color:var(--text-light); font-weight:600; text-transform: uppercase; letter-spacing: 0.05em; }

/* ══════════════════════════════════════════════════════════
   MAIN LAYOUT — side form + table (admin) or full-width (teacher)
   ══════════════════════════════════════════════════════════ */
.exams-layout {
    display: grid;
    gap: 24px;
    grid-template-columns: <?php echo $role === 'admin' ? '340px 1fr' : '1fr'; ?>;
    align-items: start;
}

/* ── Add Exam Form Card ─────────────────────────────────── */
.form-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: hidden;
    position: sticky; top: calc(var(--topbar-height, 62px) + 16px);
    animation: fadeSlideUp 0.55s ease both;
}

.form-card-header {
    padding: 24px 24px 0;
}
.form-card-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600; color: var(--primary); margin-bottom: 4px;
}
.form-card-sub { font-size: 13px; color: var(--text-light); margin-bottom: 24px; }

.form-card-body { padding: 0 24px 24px; }

.form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 20px; }

.form-group label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: var(--text-light);
}

.sms-input, .sms-select {
    padding: 10px 14px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    color: var(--primary); background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s; width: 100%;
}
.sms-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238a96a8' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 12px center;
    padding-right: 36px;
}
.sms-input:focus, .sms-select:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: var(--white);
}

.create-btn {
    display: flex; align-items: center; justify-content: center; gap: 9px;
    width: 100%; padding: 14px; border-radius: 8px;
    background: var(--accent); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 14.5px; font-weight: 700;
    cursor: pointer; margin-top: 8px;
    transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
}
.create-btn:hover { background: var(--accent-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35); }
.create-btn:active { transform: translateY(0); }

/* ── Exam Table Card ────────────────────────────────────── */
.table-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--primary-light);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
    animation: fadeSlideUp 0.55s 0.08s ease both;
}

.table-card-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 24px 24px 20px;
    border-bottom: 1px solid var(--border);
}
.table-card-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600; color: var(--primary);
}
.table-card-sub { font-size: 13px; color: var(--text-light); margin-top: 4px; }
.exam-count-badge {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 14px; border-radius: 20px;
    background: var(--off-white);
    border: 1px solid var(--border);
    font-size: 12px; font-weight: 600; color: var(--primary);
}
.exam-count-badge i { color: var(--accent); }

.sms-table { width: 100%; border-collapse: collapse; }
.sms-table thead tr { background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.sms-table thead th {
    padding: 14px 20px; font-size: 11px; font-weight: 700;
    letter-spacing: 0.1em; text-transform: uppercase; color: var(--text-light); text-align: left;
}
.sms-table thead th.th-center { text-align: center; }
.sms-table thead th.th-right  { text-align: right; }

.sms-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.sms-table tbody tr:last-child { border-bottom: none; }
.sms-table tbody tr:hover { background: var(--off-white); }
.sms-table tbody td { padding: 16px 20px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

/* Exam name cell */
.td-num {
    font-family: var(--font-head); font-size:15px; font-weight:600;
    color:var(--text-light); width:44px; text-align:center;
}
.exam-name { font-size:14.5px; font-weight:600; color:var(--primary); }
.exam-icon {
    display:inline-flex; align-items:center; justify-content:center;
    width:32px; height:32px; border-radius:8px;
    background: rgba(15, 23, 42, 0.05); color:var(--primary-light);
    font-size:14px; margin-right:12px; vertical-align:middle; flex-shrink:0;
}

/* Term/year cell */
.term-badge {
    display:inline-flex; align-items:center; gap:6px;
    padding:5px 12px; border-radius:6px;
    background:var(--off-white); border:1px solid var(--border);
    font-size:12.5px; font-weight:600; color:var(--text-mid);
    font-family: monospace;
}

/* Status badge */
.status-pill {
    display:inline-flex; align-items:center; gap:6px;
    padding:6px 14px; border-radius:20px;
    font-size:12px; font-weight:600; letter-spacing:0.04em;
}
.status-dot { width:6px; height:6px; border-radius:50%; }

.pill-active    { background:#f0fdf4; border:1px solid #bbf7d0;  color:var(--status-active); }
.pill-active    .status-dot { background:var(--status-active); animation: pulse 2s ease infinite; }
.pill-upcoming  { background:#fffbeb; border:1px solid #fde68a; color:var(--status-upcoming); }
.pill-upcoming  .status-dot { background:var(--status-upcoming); }
.pill-completed { background:#f1f5f9; border:1px solid var(--border); color:var(--status-completed); }
.pill-completed .status-dot { background:var(--status-completed); }

/* Action buttons */
.td-actions { text-align:right; white-space:nowrap; }

.action-dropdown { position:relative; display:inline-block; }

.action-trigger {
    display:inline-flex; align-items:center; gap:8px;
    padding:8px 14px; border-radius:8px;
    background:var(--off-white); border:1.5px solid var(--border);
    font-family:var(--font-main); font-size:13px; font-weight:600;
    color:var(--primary); cursor:pointer;
    transition:background 0.2s, border-color 0.2s;
}
.action-trigger:hover { background:var(--white); border-color: var(--primary-light); }
.action-trigger i { font-size:14px; }

.action-menu {
    display:none; position:absolute; right:0; top:calc(100% + 8px);
    min-width:180px; background:var(--white);
    border:1px solid var(--border); border-radius:10px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
    overflow:hidden; z-index:200;
    animation: dropFade 0.16s ease;
}
.action-menu.show { display:block; }

.action-menu-item {
    display:flex; align-items:center; gap:10px;
    padding:12px 16px; font-family:var(--font-main);
    font-size:13.5px; font-weight:500;
    color:var(--text-mid); text-decoration:none;
    transition:background 0.15s, color 0.15s;
}
.action-menu-item i { font-size:14px; width:18px; text-align:center; color:var(--text-light); }
.action-menu-item:hover { background:var(--off-white); color:var(--primary); }
.action-menu-item:hover i { color:var(--primary); }
.action-menu-item.item-active  { color:var(--status-active); } .action-menu-item.item-active i  { color:var(--status-active); }
.action-menu-item.item-upcoming{ color:var(--status-upcoming); } .action-menu-item.item-upcoming i{ color:var(--status-upcoming); }
.action-menu-item.item-done    { color:var(--status-completed); } .action-menu-item.item-done i    { color:var(--status-completed); }
.action-menu-divider { height:1px; background:var(--border); margin:4px 0; }
.action-menu-item.item-delete  { color:#ef4444; } .action-menu-item.item-delete i  { color:#ef4444; }
.action-menu-item.item-delete:hover { background:#fef2f2; color: #b91c1c;}
.action-menu-item.item-delete:hover i { color: #b91c1c; }

/* ── Empty state ───────────────────────────────────────── */
.empty-state {
    display:flex; flex-direction:column; align-items:center;
    justify-content:center; padding:64px 24px; text-align:center; gap:12px;
}
.empty-icon {
    width:70px; height:70px; border-radius:50%;
    background:var(--off-white); border:1.5px solid var(--border);
    display:flex; align-items:center; justify-content:center;
    color:var(--text-light); font-size:32px; margin-bottom:8px;
}
.empty-title { font-family:var(--font-head); font-size:22px; font-weight:700; color:var(--primary); }
.empty-sub   { font-size:14px; color:var(--text-light); max-width:340px; line-height:1.6; }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }
@keyframes dropFade      { from{opacity:0;transform:translateY(-6px)}  to{opacity:1;transform:translateY(0)} }
@keyframes pulse         { 0%,100%{opacity:1} 50%{opacity:0.35} }

/* ── Responsive ────────────────────────────────────────── */
@media(max-width:1100px) {
    .exams-layout { grid-template-columns: 1fr; }
    .form-card    { position: static; }
}
@media(max-width:900px)  { .page-header { flex-direction:column; align-items:flex-start; gap:12px; } }
@media(max-width:580px)  {
    .summary-row { flex-direction: column; }
    .summary-pill { width: 100%; }
}
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <?php if ($role === 'teacher'): ?>
                    <a href="../teacher/dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a href="../dashboard/dashboard.php">Dashboard</a>
                <?php endif; ?>
                <span class="sep">/</span>
                <span class="crumb-current">Exams</span>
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
                    <div class="tb-user-name">
                        <?php
                        $display = $role === 'teacher'
                            ? ($_SESSION['teacher_name'] ?? 'Teacher')
                            : ($_SESSION['admin_name']   ?? 'Administrator');
                        echo htmlspecialchars($display);
                        ?>
                    </div>
                    <div class="tb-user-role"><?php echo ucfirst($role); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="page-header">
            <div class="page-header-left">
                <h1>School Exams</h1>
                <p>
                    <?php echo $role === 'admin'
                        ? 'Manage the official academic exam schedule and statuses.'
                        : 'View current and upcoming examination periods.';
                    ?>
                </p>
            </div>
            <div class="page-header-right">
                <div class="year-badge">
                    <div class="year-dot"></div>
                    Academic Year <?php echo date('Y') . '/' . (date('Y') + 1); ?>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="sms-alert alert-success-sms">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Exam Created</strong> — The new exam has been added to the schedule.</div>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
        <div class="sms-alert alert-info-sms">
            <i class="bi bi-info-circle-fill"></i>
            <div><strong>Status Updated</strong> — The exam status has been changed successfully.</div>
        </div>
        <?php endif; ?>

        <div class="summary-row">
            <div class="summary-pill">
                <div class="spi-icon spi-total"><i class="bi bi-file-earmark-ruled"></i></div>
                <div><div class="spi-value"><?php echo $total_exams; ?></div><div class="spi-label">Total Exams</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-active"><i class="bi bi-play-circle-fill"></i></div>
                <div><div class="spi-value"><?php echo $active_count; ?></div><div class="spi-label">Active</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-upcoming"><i class="bi bi-clock-history"></i></div>
                <div><div class="spi-value"><?php echo $upcoming_count; ?></div><div class="spi-label">Upcoming</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-completed"><i class="bi bi-check2-all"></i></div>
                <div><div class="spi-value"><?php echo $completed_count; ?></div><div class="spi-label">Completed</div></div>
            </div>
        </div>

        <div class="section-label">Exam Schedule</div>

        <div class="exams-layout">

            <?php if ($role === 'admin'): ?>
            <div class="form-card">
                <div class="form-card-header">
                    <div class="form-card-title">Add New Exam</div>
                    <div class="form-card-sub">Create a new examination entry</div>
                </div>
                <div class="form-card-body">
                    <form method="POST">

                        <div class="form-group">
                            <label for="exam_name">Exam Name</label>
                            <input type="text" id="exam_name" name="exam_name"
                                   class="sms-input" placeholder="e.g. Mid-Term Examination" required>
                        </div>

                        <div class="form-group">
                            <label for="term">Term</label>
                            <select id="term" name="term" class="sms-select" required>
                                <option value="1st Term">1st Term</option>
                                <option value="2nd Term">2nd Term</option>
                                <option value="3rd Term">3rd Term</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="year">Academic Year</label>
                            <input type="number" id="year" name="year"
                                   class="sms-input" value="<?php echo date('Y'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="status">Initial Status</label>
                            <select id="status" name="status" class="sms-select" required>
                                <option value="Upcoming">Upcoming</option>
                                <option value="Active">Active</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>

                        <button type="submit" class="create-btn">
                            <i class="bi bi-plus-circle-fill"></i>
                            Create Exam
                        </button>

                    </form>
                </div>
            </div>
            <?php endif; ?>

            <div class="table-card">
                <div class="table-card-header">
                    <div>
                        <div class="table-card-title">Examination Schedule</div>
                        <div class="table-card-sub">Ordered by status — Active first</div>
                    </div>
                    <div class="exam-count-badge">
                        <i class="bi bi-list-check"></i>
                        <?php echo $total_exams; ?> exam<?php echo $total_exams !== 1 ? 's' : ''; ?>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="sms-table">
                        <thead>
                            <tr>
                                <th style="width:44px; text-align:center;">#</th>
                                <th>Exam Name</th>
                                <th>Term &amp; Year</th>
                                <th class="th-center">Status</th>
                                <?php if ($role === 'admin'): ?>
                                <th class="th-right" style="padding-right:24px;">Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>

                        <?php if ($total_exams > 0):
                            foreach ($exams as $i => $row):
                                $status_lower = strtolower($row['status']);
                                $pill_class   = match($status_lower) {
                                    'active'    => 'pill-active',
                                    'upcoming'  => 'pill-upcoming',
                                    default     => 'pill-completed',
                                };
                        ?>
                        <tr>
                            <td class="td-num"><?php echo $i + 1; ?></td>

                            <td>
                                <span class="exam-icon"><i class="bi bi-file-earmark-ruled"></i></span>
                                <span class="exam-name"><?php echo htmlspecialchars($row['exam_name']); ?></span>
                            </td>

                            <td>
                                <span class="term-badge">
                                    <?php echo htmlspecialchars($row['term']); ?>
                                    &nbsp;·&nbsp;
                                    <?php echo htmlspecialchars($row['year']); ?>
                                </span>
                            </td>

                            <td class="th-center">
                                <span class="status-pill <?php echo $pill_class; ?>">
                                    <span class="status-dot"></span>
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                            </td>

                            <?php if ($role === 'admin'): ?>
                            <td class="td-actions" style="padding-right:20px;">
                                <div class="action-dropdown" id="drop-<?php echo $row['id']; ?>">
                                    <button class="action-trigger"
                                            onclick="toggleActionMenu(<?php echo $row['id']; ?>, event)">
                                        <i class="bi bi-pencil-square"></i>
                                        Update Status
                                        <i class="bi bi-chevron-down" style="font-size:11px;"></i>
                                    </button>
                                    <div class="action-menu" id="menu-<?php echo $row['id']; ?>">
                                        <a href="update_exam_status.php?id=<?php echo $row['id']; ?>&status=Upcoming"
                                           class="action-menu-item item-upcoming">
                                            <i class="bi bi-clock-history"></i> Set Upcoming
                                        </a>
                                        <a href="update_exam_status.php?id=<?php echo $row['id']; ?>&status=Active"
                                           class="action-menu-item item-active">
                                            <i class="bi bi-play-circle-fill"></i> Set Active
                                        </a>
                                        <a href="update_exam_status.php?id=<?php echo $row['id']; ?>&status=Completed"
                                           class="action-menu-item item-done">
                                            <i class="bi bi-check2-all"></i> Set Completed
                                        </a>
                                        <div class="action-menu-divider"></div>
                                        <a href="delete_exam.php?id=<?php echo $row['id']; ?>"
                                           class="action-menu-item item-delete"
                                           onclick="return confirm('Permanently delete this exam record? All associated results will be lost.')">
                                            <i class="bi bi-trash3"></i> Delete Exam
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php
                            endforeach;
                        else: ?>
                        <tr>
                            <td colspan="<?php echo $role === 'admin' ? 5 : 4; ?>">
                                <div class="empty-state">
                                    <div class="empty-icon"><i class="bi bi-file-earmark-ruled"></i></div>
                                    <div class="empty-title">No exams scheduled</div>
                                    <div class="empty-sub">
                                        <?php echo $role === 'admin'
                                            ? 'Use the form on the left to create the first examination entry.'
                                            : 'No examinations have been scheduled yet. Check back later.';
                                        ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div></div></div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── Custom action dropdown ───────────────────────────── */
function toggleActionMenu(id, e) {
    e.stopPropagation();
    const menu   = document.getElementById('menu-' + id);
    const isOpen = menu.classList.contains('show');

    // Close all open menus first
    document.querySelectorAll('.action-menu.show').forEach(m => m.classList.remove('show'));

    if (!isOpen) menu.classList.add('show');
}

// Close on outside click
document.addEventListener('click', function () {
    document.querySelectorAll('.action-menu.show').forEach(m => m.classList.remove('show'));
});

// Close on Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape')
        document.querySelectorAll('.action-menu.show').forEach(m => m.classList.remove('show'));
});
</script>