<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$class_id = $_GET['class_id'] ?? '';
$date     = $_GET['date'] ?? date('Y-m-d');
$month    = date('m', strtotime($date));
$year     = date('Y', strtotime($date));
$success  = false;

// Stats
$stats         = ['Present' => 0, 'Absent' => 0, 'Late' => 0];
$total_records = 0;
$attendance_rate = 0;

// Resolve teacher ID
$t_stmt = $conn->prepare("SELECT id FROM teachers WHERE email = (SELECT email FROM users WHERE id = ?)");
$t_stmt->bind_param("i", $user_id);
$t_stmt->execute();
$t_res      = $t_stmt->get_result()->fetch_assoc();
$teacher_id = $t_res['id'] ?? 0;

// ── Save logic ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_register'])) {
    $post_class_id = $_POST['class_id'];
    $post_date     = $_POST['date'];
    $statuses      = $_POST['status']  ?? [];
    $remarks       = $_POST['remarks'] ?? [];

    foreach ($statuses as $student_id => $status) {
        $remark_text = $remarks[$student_id] ?? '';

        $check = $conn->prepare("SELECT id FROM student_attendance WHERE student_id = ? AND date = ?");
        $check->bind_param("is", $student_id, $post_date);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE student_attendance SET status = ?, remarks = ? WHERE student_id = ? AND date = ?");
            $stmt->bind_param("ssis", $status, $remark_text, $student_id, $post_date);
        } else {
            $stmt = $conn->prepare("INSERT INTO student_attendance (student_id, class_id, status, remarks, date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $student_id, $post_class_id, $status, $remark_text, $post_date);
        }
        $stmt->execute();
    }
    $success = true;
}

// ── Monthly stats for selected class ─────────────────
if ($class_id) {
    $stats_query = $conn->prepare("
        SELECT status, COUNT(*) as count
        FROM student_attendance
        WHERE class_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
        GROUP BY status
    ");
    $stats_query->bind_param("iss", $class_id, $month, $year);
    $stats_query->execute();
    $stats_res = $stats_query->get_result();

    while ($row = $stats_res->fetch_assoc()) {
        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = $row['count'];
            $total_records += $row['count'];
        }
    }
    $attendance_rate = $total_records > 0
        ? round(($stats['Present'] / $total_records) * 100)
        : 0;
}

// ── Assigned classes ──────────────────────────────────
$classes_query = $conn->prepare("
    SELECT c.* FROM classes c
    JOIN teacher_assignments ta ON c.id = ta.class_id
    WHERE ta.teacher_id = ?
    GROUP BY c.id
    ORDER BY c.class_name ASC
");
$classes_query->bind_param("i", $teacher_id);
$classes_query->execute();
$classes      = $classes_query->get_result();
$classes_data = $classes->fetch_all(MYSQLI_ASSOC);

// Resolve selected class name
$selected_class_name = '';
foreach ($classes_data as $c) {
    if ($c['id'] == $class_id) { $selected_class_name = $c['class_name']; break; }
}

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

    /* Semantic Status Colors */
    --status-present: #16a34a; 
    --status-absent:  #dc2626; 
    --status-late:    #d97706; 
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

.month-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--primary); border-radius: 8px; padding: 8px 16px;
    font-size: 12.5px; letter-spacing: 0.07em; text-transform: uppercase;
    color: var(--white); font-weight: 600;
}
.month-dot { width:6px; height:6px; border-radius:50%; background:var(--accent); animation: pulse 2s ease infinite; }

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 12px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 16px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Stat cards ────────────────────────────────────────── */
.stats-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 16px; margin-bottom: 24px;
}

.stat-card {
    background: var(--white); border-radius: 12px; padding: 24px 20px;
    border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    position: relative; overflow: hidden;
    animation: fadeSlideUp 0.5s ease both;
}
.stat-card:nth-child(1) { border-top: 3px solid var(--primary); }
.stat-card:nth-child(2) { border-top: 3px solid var(--status-present); }
.stat-card:nth-child(3) { border-top: 3px solid var(--status-absent); }
.stat-card:nth-child(4) { border-top: 3px solid var(--status-late); }

.stat-card .wm-icon { position:absolute; bottom:-8px; right:-6px; opacity:0.04; pointer-events:none; color: var(--primary); }

.stat-label { font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-light); margin-bottom:10px; }
.stat-value { font-family:var(--font-head); font-size:36px; font-weight:700; line-height:1; color:var(--primary); }

.rate-wrap { margin-top:12px; }
.rate-bar-bg { height:6px; border-radius:3px; background:var(--border); margin-top:8px; overflow:hidden; }
.rate-bar-fill {
    height:100%; border-radius:3px;
    background: linear-gradient(90deg, var(--status-present), #4ade80);
    width: <?php echo $attendance_rate; ?>%;
    transition: width 1.2s cubic-bezier(0.4,0,0.2,1);
}

/* ── Success alert ─────────────────────────────────────── */
.success-alert {
    display: flex; align-items: center; gap: 14px;
    background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;
    padding: 16px 20px; margin-bottom: 24px; color: #166534;
    animation: fadeSlideUp 0.4s ease both;
}
.success-alert i { font-size: 20px; flex-shrink: 0; }
.success-alert strong { font-weight: 700; }

/* ── Filter card ───────────────────────────────────────── */
.filter-card {
    background: var(--white); border-radius: 12px; padding: 24px 28px;
    border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    margin-bottom: 24px;
    animation: fadeSlideUp 0.5s 0.05s ease both;
}

.filter-row { display: flex; align-items: flex-end; gap: 14px; flex-wrap: wrap; }
.filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px; }
.filter-group label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: var(--text-light);
}

.filter-select, .filter-date {
    padding: 10px 14px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    color: var(--primary); background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s;
}
.filter-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238a96a8' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 12px center;
    padding-right: 36px;
}
.filter-select:focus, .filter-date:focus {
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

/* ── Search bar ────────────────────────────────────────── */
.search-wrap {
    position: relative; margin-bottom: 16px;
    animation: fadeSlideUp 0.5s 0.1s ease both;
}
.search-wrap i {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    color: var(--text-light); font-size: 16px; pointer-events: none;
}
.search-input {
    width: 100%; padding: 12px 14px 12px 44px;
    border-radius: 10px; border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    background: var(--white); color: var(--primary);
    transition: border-color 0.2s, box-shadow 0.2s;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.02);
}
.search-input:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
}

/* ── Register table card ───────────────────────────────── */
.register-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
    animation: fadeSlideUp 0.55s 0.12s ease both;
}

.sms-table { width: 100%; border-collapse: collapse; }
.sms-table thead tr { background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.sms-table thead th {
    padding: 14px 16px; font-size: 11px; font-weight: 700;
    letter-spacing: 0.1em; text-transform: uppercase; color: var(--text-light);
    text-align: left; white-space: nowrap;
}
.sms-table thead th.th-center { text-align: center; }
.sms-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.sms-table tbody tr:last-child { border-bottom: none; }
.sms-table tbody tr:hover { background: var(--off-white); }
.sms-table tbody td { padding: 14px 16px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

/* Student name with avatar */
.student-cell { display: flex; align-items: center; gap: 12px; }
.student-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: rgba(15, 23, 42, 0.05); border: 1.5px solid rgba(15, 23, 42, 0.1);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700; color: var(--primary); flex-shrink: 0;
    overflow: hidden;
}
.student-avatar img { width: 100%; height: 100%; object-fit: cover; }
.student-name-txt { font-size: 14.5px; font-weight: 600; color: var(--primary); }

/* Status radio group */
.status-group { display: flex; align-items: center; justify-content: center; gap: 8px; }

/* Custom styled radio pills */
.status-radio-wrap { position: relative; }
.status-radio-wrap input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; }
.status-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: 20px; cursor: pointer;
    font-size: 12px; font-weight: 700; letter-spacing: 0.02em;
    border: 1.5px solid var(--border); background: var(--off-white);
    color: var(--text-light); transition: all 0.2s ease;
}

.status-radio-wrap input[value="Present"]:checked ~ .status-pill { background: #f0fdf4; border-color: var(--status-present); color: var(--status-present); }
.status-radio-wrap input[value="Absent"]:checked ~ .status-pill { background: #fef2f2; border-color: var(--status-absent); color: var(--status-absent); }
.status-radio-wrap input[value="Late"]:checked ~ .status-pill { background: #fffbeb; border-color: var(--status-late); color: var(--status-late); }

/* Remarks input */
.remarks-input {
    width: 100%; padding: 10px 14px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 13px;
    color: var(--primary); background: var(--off-white);
    transition: all 0.2s;
}
.remarks-input:focus { outline: none; border-color: var(--primary-light); background: var(--white); }

/* Save footer */
.register-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 20px 28px; background: rgba(15, 23, 42, 0.02);
    border-top: 1px solid var(--border); flex-wrap: wrap; gap: 16px;
}
.footer-info { font-size: 13px; color: var(--text-light); }
.footer-info strong { color: var(--primary); font-weight: 600; }

.save-btn {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 12px 32px; border-radius: 8px;
    background: var(--accent); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 15px; font-weight: 700;
    cursor: pointer; box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
    transition: all 0.2s;
}
.save-btn:hover { background: var(--accent-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35); }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }
@keyframes pulse         { 0%,100%{opacity:1} 50%{opacity:0.35} }

@media(max-width:1100px) { .stats-grid { grid-template-columns: repeat(2,1fr); } }
@media(max-width:900px)  { .page-header { flex-direction:column; align-items:flex-start; gap:12px; } .filter-row { flex-direction:column; } .filter-btn { width:100%; justify-content:center; } }
@media(max-width:640px)  { .stats-grid { grid-template-columns: 1fr 1fr; } .student-avatar { display: none; } }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="../teacher/dashboard.php">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">Attendance</span>
            </div>
        </div>
        <div class="topbar-right">
            <a href="#" class="tb-icon-btn" title="Notifications"><i class="bi bi-bell"></i><span class="tb-badge"></span></a>
            <div class="tb-sep"></div>
            <div class="tb-user">
                <div class="tb-user-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="tb-user-info">
                    <div class="tb-user-name"><?php echo htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?></div>
                    <div class="tb-user-role">Class Teacher</div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="page-header">
            <div class="page-header-left">
                <h1>Student Attendance</h1>
                <p>Daily register tracking<?php echo $selected_class_name ? ' — <strong style="color:var(--primary);">' . htmlspecialchars($selected_class_name) . '</strong>' : ''; ?></p>
            </div>
            <div class="page-header-right">
                <div class="month-badge">
                    <div class="month-dot"></div>
                    <?php echo date('F Y', strtotime($date)); ?>
                </div>
            </div>
        </div>

        <div class="section-label">Monthly Overview</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Attendance Rate</div>
                <div class="stat-value"><?php echo $attendance_rate; ?>%</div>
                <div class="rate-wrap">
                    <div class="rate-bar-bg"><div class="rate-bar-fill"></div></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Present</div>
                <div class="stat-value" style="color:var(--status-present);"><?php echo $stats['Present']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Absent</div>
                <div class="stat-value" style="color:var(--status-absent);"><?php echo $stats['Absent']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Late</div>
                <div class="stat-value" style="color:var(--status-late);"><?php echo $stats['Late']; ?></div>
            </div>
        </div>

        <?php if ($success): ?>
        <div class="success-alert">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Register Saved</strong> — Attendance for <strong><?php echo date('l, d F Y', strtotime($date)); ?></strong> recorded.</div>
        </div>
        <?php endif; ?>

        <div class="filter-card">
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label for="class_sel">Select Class</label>
                    <select name="class_id" id="class_sel" class="filter-select" required>
                        <option value="">— Choose a Class —</option>
                        <?php foreach ($classes_data as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == $class_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="date_sel">Select Date</label>
                    <input type="date" name="date" id="date_sel" class="filter-date" value="<?php echo htmlspecialchars($date); ?>">
                </div>
                <button type="submit" class="filter-btn"><i class="bi bi-search"></i> View Register</button>
            </form>
        </div>

        <?php if ($class_id): 
            $s_stmt = $conn->prepare("SELECT id, first_name, last_name, profile_pic FROM students WHERE class_id = ? ORDER BY first_name ASC");
            $s_stmt->bind_param("i", $class_id);
            $s_stmt->execute();
            $students_data = $s_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        ?>

        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" id="tSearch" class="search-input" placeholder="Quick-find a student by name…">
        </div>

        <form method="POST">
            <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_id); ?>">
            <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
            <input type="hidden" name="save_register" value="1">

            <div class="register-card">
                <div class="table-responsive">
                    <table class="sms-table">
                        <thead>
                            <tr>
                                <th style="width:44px; text-align:center;">#</th>
                                <th>Student Name</th>
                                <th class="th-center">Attendance Status</th>
                                <th>Remarks / Reason</th>
                            </tr>
                        </thead>
                        <tbody id="studentTableBody">
                        <?php foreach ($students_data as $i => $s):
                            $a_stmt = $conn->prepare("SELECT status, remarks FROM student_attendance WHERE student_id = ? AND date = ?");
                            $a_stmt->bind_param("is", $s['id'], $date);
                            $a_stmt->execute();
                            $att_res = $a_stmt->get_result()->fetch_assoc();
                            $status = $att_res['status'] ?? '';
                            $remark_val = $att_res['remarks'] ?? '';
                            
                            $pic = !empty($s['profile_pic']) ? $s['profile_pic'] : 'default_student.png';
                            $picPath = "../uploads/student_pics/" . $pic;
                            $initials = strtoupper(substr($s['first_name'],0,1) . substr($s['last_name'],0,1));
                        ?>
                        <tr class="student-row">
                            <td class="td-num"><?php echo $i + 1; ?></td>
                            <td>
                                <div class="student-cell">
                                    <div class="student-avatar">
                                        <?php if(file_exists($picPath) && $pic !== 'default_student.png'): ?>
                                            <img src="<?php echo $picPath; ?>" alt="Profile">
                                        <?php else: ?>
                                            <?php echo $initials; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="student-name-txt"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></div>
                                </div>
                            </td>
                            <td>
                                <div class="status-group">
                                    <label class="status-radio-wrap">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="Present" <?php echo $status === 'Present' ? 'checked' : ''; ?> required>
                                        <span class="status-pill"><i class="bi bi-check-circle-fill"></i> Present</span>
                                    </label>
                                    <label class="status-radio-wrap">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="Absent" <?php echo $status === 'Absent' ? 'checked' : ''; ?>>
                                        <span class="status-pill"><i class="bi bi-x-circle-fill"></i> Absent</span>
                                    </label>
                                    <label class="status-radio-wrap">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="Late" <?php echo $status === 'Late' ? 'checked' : ''; ?>>
                                        <span class="status-pill"><i class="bi bi-clock-fill"></i> Late</span>
                                    </label>
                                </div>
                            </td>
                            <td><input type="text" name="remarks[<?php echo $s['id']; ?>]" class="remarks-input" placeholder="Add note..." value="<?php echo htmlspecialchars($remark_val); ?>"></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="register-footer">
                    <div class="footer-info"><strong><?php echo count($students_data); ?></strong> students in <strong><?php echo htmlspecialchars($selected_class_name); ?></strong></div>
                    <button type="submit" class="save-btn"><i class="bi bi-save2-fill"></i> Save Register</button>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('tSearch')?.addEventListener('keyup', function () {
    const filter = this.value.toLowerCase();
    document.querySelectorAll('.student-row').forEach(row => {
        const name = row.querySelector('.student-name-txt')?.textContent.toLowerCase() || '';
        row.style.display = name.includes(filter) ? '' : 'none';
    });
});
</script>