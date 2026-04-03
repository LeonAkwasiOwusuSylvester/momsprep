<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once("../config/db.php");

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$teacher_id = 0;

// Resolve teacher ID
if ($role === 'teacher') {
    $stmt = $conn->prepare("SELECT t.id FROM teachers t JOIN users u ON t.email = u.email WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res        = $stmt->get_result()->fetch_assoc();
    $teacher_id = $res ? $res['id'] : 0;
}

include("../includes/header.php");
include($role === 'teacher' ? "../includes/teacher_sidebar.php" : "../includes/sidebar.php");

$class_id = $_GET['class_id'] ?? '';
$exam_id  = $_GET['exam_id']  ?? '';

// Fetch exams & classes
$exams_res    = $conn->query("SELECT * FROM exams ORDER BY year DESC, term ASC");
$exams_data   = $exams_res->fetch_all(MYSQLI_ASSOC);

if ($role === 'admin') {
    $classes_res  = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
    $classes_data = $classes_res->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT DISTINCT c.* FROM classes c JOIN teacher_assignments ta ON c.id = ta.class_id WHERE ta.teacher_id = ? ORDER BY c.class_name ASC");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $classes_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Resolve labels for context display
$selected_class_name = '';
$selected_exam_name  = '';
foreach ($classes_data as $c) { if ($c['id'] == $class_id) { $selected_class_name = $c['class_name']; break; } }
foreach ($exams_data   as $e) { if ($e['id'] == $exam_id)  { $selected_exam_name  = $e['exam_name'] . ' (' . $e['year'] . ')'; break; } }

// Gradebook data
$students         = [];
$display_subjects = [];
$exam_status      = 'Upcoming';
$can_edit         = false;

if ($class_id && $exam_id) {
    // Exam status + permission
    $status_stmt = $conn->prepare("SELECT status FROM exams WHERE id = ?");
    $status_stmt->bind_param("i", $exam_id);
    $status_stmt->execute();
    $exam_data   = $status_stmt->get_result()->fetch_assoc();
    $exam_status = $exam_data['status'] ?? 'Upcoming';
    $can_edit    = ($role === 'admin' || $exam_status === 'Active');

    // Students (Now fetching profile_pic as well)
    $s_stmt = $conn->prepare("SELECT id, first_name, last_name, student_id, profile_pic FROM students WHERE class_id = ? ORDER BY first_name ASC");
    $s_stmt->bind_param("i", $class_id);
    $s_stmt->execute();
    $students = $s_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Subjects
    if ($role === 'admin') {
        $subj_stmt = $conn->prepare("SELECT * FROM subjects ORDER BY subject_name ASC");
    } else {
        $subj_stmt = $conn->prepare("SELECT DISTINCT s.* FROM subjects s JOIN teacher_assignments ta ON s.id = ta.subject_id WHERE ta.teacher_id = ? AND ta.class_id = ? ORDER BY s.subject_name ASC");
        $subj_stmt->bind_param("ii", $teacher_id, $class_id);
    }
    $subj_stmt->execute();
    $display_subjects = $subj_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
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
}

/* ── Page heading ──────────────────────────────────────── */
.page-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    margin-bottom: 28px; padding-bottom: 22px;
    border-bottom: 1px solid var(--border);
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

.role-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--accent-faint); border-radius: 8px; padding: 8px 16px;
    border: 1px solid rgba(222, 51, 51, 0.2);
    font-size: 12.5px; font-weight: 600; text-transform: uppercase;
    color: var(--accent-dark); letter-spacing: 0.05em;
}
.role-dot { width:6px; height:6px; border-radius:50%; background:var(--accent); animation:pulse 2s ease infinite; }

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 12px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 16px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Alerts ────────────────────────────────────────────── */
.sms-alert {
    display: flex; align-items: flex-start; gap: 13px;
    padding: 16px 20px; border-radius: 8px; margin-bottom: 24px;
    font-size: 14px; animation: fadeSlideUp 0.4s ease both;
}
.sms-alert i { font-size: 20px; flex-shrink: 0; }
.sms-alert strong { font-weight: 600; }
.alert-lock { background:#fffbeb; border:1px solid #fde68a; color:#b45309; }
.alert-lock i { color: #d97706; }
.alert-info-sms { background:#f1f5f9; border:1px solid var(--border); color:var(--primary); }
.alert-info-sms i { color: var(--primary-light); }

/* ── Filter card ───────────────────────────────────────── */
.filter-card {
    background: var(--white); border-radius: 12px; padding: 24px 28px;
    border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    margin-bottom: 28px;
    animation: fadeSlideUp 0.5s ease both;
}
.filter-row { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; }
.filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px; }
.filter-group label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: var(--text-light);
}
.filter-select {
    padding: 10px 32px 10px 14px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    color: var(--primary); background: var(--off-white);
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238a96a8' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 12px center;
    transition: border-color 0.2s, box-shadow 0.2s; width: 100%;
}
.filter-select:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background-color: var(--white);
}
.filter-btn {
    display: flex; align-items: center; gap: 8px;
    padding: 11px 24px; border-radius: 8px;
    background: var(--primary); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 14px; font-weight: 600;
    cursor: pointer; white-space: nowrap; flex-shrink: 0;
    transition: background 0.2s, transform 0.15s;
}
.filter-btn:hover { background: var(--primary-light); transform: translateY(-1px); }
.filter-btn:active { transform: translateY(0); }

/* ── Gradebook context bar ─────────────────────────────── */
.context-bar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 24px; border-radius: 12px;
    background: var(--primary); margin-bottom: 20px;
    animation: fadeSlideUp 0.5s 0.08s ease both;
    flex-wrap: wrap; gap: 12px;
}
.context-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.context-chip {
    display: flex; align-items: center; gap: 8px;
    padding: 6px 14px; border-radius: 8px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    font-size: 13px; color: rgba(255,255,255,0.9); font-weight: 500;
}
.context-chip i { color: var(--accent); font-size: 14px; }
.context-chip.chip-locked { border-color: rgba(217,119,6,0.4); background: rgba(217,119,6,0.1); color: #fcd34d; }
.context-chip.chip-active { border-color: rgba(22,163,74,0.4); background: rgba(22,163,74,0.1); color: #86efac; }
.context-chip.chip-ro     { border-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.5); }

/* ── Gradebook card ────────────────────────────────────── */
.gradebook-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
    animation: fadeSlideUp 0.55s 0.1s ease both;
}

/* Sticky table wrapper */
.gb-table-wrap { overflow-x: auto; }

.gb-table { width: 100%; border-collapse: collapse; min-width: 600px; }

/* Sticky student column */
.gb-table thead th:first-child,
.gb-table tbody td:first-child {
    position: sticky; left: 0; z-index: 2;
    background: var(--white);
}
.gb-table thead th:first-child { background: var(--off-white); z-index: 3; }

.gb-table thead tr {
    background: var(--off-white); border-bottom: 2px solid var(--border);
}
.gb-table thead th {
    padding: 14px 16px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--text-light);
    text-align: left; white-space: nowrap;
}
.gb-table thead th.th-subject { text-align: center; min-width: 120px; }

.gb-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.gb-table tbody tr:last-child { border-bottom: none; }
.gb-table tbody tr:hover td { background: #f8fafd; }
.gb-table tbody tr:hover td:first-child { background: #f2f5fb; }

.gb-table tbody td { padding: 14px 16px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

/* Student cell */
.student-cell { display: flex; align-items: center; gap: 12px; }
.student-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: rgba(15, 23, 42, 0.05); border: 1.5px solid rgba(15, 23, 42, 0.1);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700; color: var(--primary); flex-shrink: 0;
    overflow: hidden;
}
.student-avatar img { width: 100%; height: 100%; object-fit: cover; }
.student-name-txt { font-size: 14px; font-weight: 600; color: var(--primary); line-height: 1.3; }
.student-id-txt   { font-size: 12px; color: var(--text-light); font-family: monospace; }

/* Score input */
.score-input {
    width: 80px; padding: 8px 10px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    text-align: center; color: var(--primary); font-weight: 600;
    background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    display: block; margin: 0 auto;
}
.score-input:focus {
    outline: none; border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(222, 51, 51, 0.1);
    background: var(--white);
}
.score-input:read-only {
    background: var(--off-white); color: var(--text-light);
    cursor: not-allowed; border-color: var(--border);
}

/* Score colour coding */
.score-input:not([readonly]):not(:focus) {
    border-color: var(--border);
}

/* ── Gradebook footer ──────────────────────────────────── */
.gb-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 20px 24px; background: rgba(15, 23, 42, 0.02);
    border-top: 1px solid var(--border); flex-wrap: wrap; gap: 16px;
}
.gb-footer-info { font-size: 13px; color: var(--text-light); }
.gb-footer-info strong { color: var(--primary); font-weight: 600; }
.gb-footer-ro { font-size: 13px; color: var(--text-light); display: flex; align-items: center; gap: 8px; font-weight: 500; }

.save-btn {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 12px 32px; border-radius: 8px;
    background: var(--accent); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 14.5px; font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
    transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
}
.save-btn:hover { background: var(--accent-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35); }
.save-btn:active { transform: translateY(0); }
.save-btn i { font-size: 16px; }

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
.empty-title { font-family: var(--font-head); font-size:22px; font-weight:700; color:var(--primary); }
.empty-sub   { font-size:14px; color:var(--text-light); max-width:380px; line-height:1.6; }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }
@keyframes pulse         { 0%,100%{opacity:1} 50%{opacity:0.35} }

/* ── Responsive ────────────────────────────────────────── */
@media(max-width:900px)  { .page-header { flex-direction:column; align-items:flex-start; gap:12px; } .filter-row { flex-direction:column; } .filter-btn { width:100%; justify-content:center; } }
@media(max-width:580px)  { .context-bar { flex-direction:column; align-items:flex-start; } }
</style>

<div class="content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="<?php echo $role === 'teacher' ? '../teacher/dashboard.php' : '../dashboard/dashboard.php'; ?>">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">Results</span>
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
                        <?php echo htmlspecialchars($role === 'teacher'
                            ? ($_SESSION['teacher_name'] ?? 'Teacher')
                            : ($_SESSION['admin_name']   ?? 'Administrator'));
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
                <h1>Manage Results</h1>
                <p>Select a class and examination to enter or review academic grades</p>
            </div>
            <div class="page-header-right">
                <div class="role-badge">
                    <div class="role-dot"></div>
                    <?php echo ucfirst($role); ?> View
                </div>
            </div>
        </div>

        <div class="section-label">Select Gradebook</div>

        <div class="filter-card">
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label for="class_sel">Class</label>
                    <select name="class_id" id="class_sel" class="filter-select" required>
                        <option value="" disabled <?php echo !$class_id ? 'selected' : ''; ?>>— Choose a Class —</option>
                        <?php foreach ($classes_data as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == $class_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="exam_sel">Examination</label>
                    <select name="exam_id" id="exam_sel" class="filter-select" required>
                        <option value="" disabled <?php echo !$exam_id ? 'selected' : ''; ?>>— Choose an Exam —</option>
                        <?php foreach ($exams_data as $e): ?>
                            <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $exam_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e['exam_name'] . ' (' . $e['year'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="filter-btn">
                    <i class="bi bi-funnel-fill"></i>
                    Load Gradebook
                </button>
            </form>
        </div>

        <?php if ($class_id && $exam_id): ?>

        <?php if (!$can_edit): ?>
        <div class="sms-alert alert-lock">
            <i class="bi bi-lock-fill"></i>
            <div>
                <strong>Gradebook Locked</strong> — This exam is currently
                <strong><?php echo htmlspecialchars($exam_status); ?></strong>.
                Teachers may only enter grades when the exam status is set to <strong>Active</strong>.
            </div>
        </div>
        <?php endif; ?>

        <?php if (count($students) > 0 && count($display_subjects) > 0): ?>

        <div class="context-bar">
            <div class="context-left">
                <div class="context-chip">
                    <i class="bi bi-easel-fill"></i>
                    <?php echo htmlspecialchars($selected_class_name); ?>
                </div>
                <div class="context-chip">
                    <i class="bi bi-file-earmark-ruled"></i>
                    <?php echo htmlspecialchars($selected_exam_name); ?>
                </div>
                <div class="context-chip">
                    <i class="bi bi-people-fill"></i>
                    <?php echo count($students); ?> Student<?php echo count($students) !== 1 ? 's' : ''; ?>
                </div>
                <div class="context-chip">
                    <i class="bi bi-book-half"></i>
                    <?php echo count($display_subjects); ?> Subject<?php echo count($display_subjects) !== 1 ? 's' : ''; ?>
                </div>
            </div>
            <?php if ($can_edit): ?>
            <div class="context-chip chip-active">
                <i class="bi bi-pencil-square"></i> Editing Enabled
            </div>
            <?php else: ?>
            <div class="context-chip chip-locked">
                <i class="bi bi-lock-fill"></i> Read-Only
            </div>
            <?php endif; ?>
        </div>

        <div class="section-label">Gradebook — <?php echo htmlspecialchars($selected_class_name); ?></div>

        <div class="gradebook-card">
            <form method="POST" action="insert_results.php">
                <input type="hidden" name="exam_id"  value="<?php echo htmlspecialchars($exam_id); ?>">
                <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_id); ?>">

                <div class="gb-table-wrap">
                    <table class="gb-table">
                        <thead>
                            <tr>
                                <th style="min-width:240px; padding-left:24px;">Student</th>
                                <?php foreach ($display_subjects as $sub): ?>
                                    <th class="th-subject"><?php echo htmlspecialchars($sub['subject_name']); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student):
                            $pic = !empty($student['profile_pic']) ? $student['profile_pic'] : 'default_student.png';
                            $picPath = "../uploads/student_pics/" . $pic;
                            $initials = strtoupper(substr($student['first_name'],0,1) . substr($student['last_name'],0,1));
                        ?>
                            <tr>
                                <td style="padding-left:24px;">
                                    <div class="student-cell">
                                        <div class="student-avatar">
                                            <?php if(file_exists($picPath) && $pic !== 'default_student.png'): ?>
                                                <img src="<?php echo $picPath; ?>" alt="Profile">
                                            <?php else: ?>
                                                <?php echo $initials; ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="student-name-txt">
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                            </div>
                                            <div class="student-id-txt">
                                                ID: <?php echo htmlspecialchars($student['student_id']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <?php foreach ($display_subjects as $sub):
                                    $stmt2 = $conn->prepare("SELECT score FROM results WHERE student_id = ? AND subject_id = ? AND exam_id = ?");
                                    $stmt2->bind_param("iii", $student['id'], $sub['id'], $exam_id);
                                    $stmt2->execute();
                                    $score_res = $stmt2->get_result()->fetch_assoc();
                                    $score_val = $score_res['score'] ?? '';
                                ?>
                                <td>
                                    <input type="number" step="0.1" min="0" max="100"
                                           name="score[<?php echo $student['id']; ?>][<?php echo $sub['id']; ?>]"
                                           value="<?php echo htmlspecialchars((string)$score_val); ?>"
                                           class="score-input"
                                           placeholder="—"
                                           <?php echo !$can_edit ? 'readonly' : ''; ?>>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="gb-footer">
                    <div class="gb-footer-info">
                        <strong><?php echo count($students); ?></strong> students &nbsp;·&nbsp;
                        <strong><?php echo count($display_subjects); ?></strong> subjects &nbsp;·&nbsp;
                        <?php echo htmlspecialchars($selected_exam_name); ?>
                    </div>
                    <?php if ($can_edit): ?>
                        <button type="submit" class="save-btn">
                            <i class="bi bi-save2-fill"></i>
                            Save All Grades
                        </button>
                    <?php else: ?>
                        <div class="gb-footer-ro">
                            <i class="bi bi-shield-lock-fill"></i>
                            Grades are read-only for this exam period
                        </div>
                    <?php endif; ?>
                </div>

            </form>
        </div>

        <?php else: ?>
        <div class="gradebook-card">
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                <div class="empty-title">No data found</div>
                <div class="empty-sub">
                    No students or subjects were found for this class and exam combination.
                    Ensure students are enrolled and subjects are assigned.
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>

    </div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Semantic colour-code score inputs as you type */
document.querySelectorAll('.score-input:not([readonly])').forEach(input => {
    function colour() {
        const v = parseFloat(input.value);
        if (input.value === '') { input.style.borderColor = ''; input.style.color = ''; return; }
        if (v >= 75)      { input.style.borderColor = '#16a34a'; input.style.color = '#16a34a'; } // Green
        else if (v >= 50) { input.style.borderColor = '#d97706'; input.style.color = '#d97706'; } // Amber
        else              { input.style.borderColor = '#dc2626'; input.style.color = '#dc2626'; } // Red
    }
    input.addEventListener('input', colour);
    colour(); // run on load for pre-filled values
});
</script>