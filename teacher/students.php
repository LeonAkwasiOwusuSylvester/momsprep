<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

include("../includes/header.php");
include("../includes/teacher_sidebar.php");
require_once("../config/db.php");

$user_id = $_SESSION['user_id'];

// 1. Get the teacher's ID
$teacher_query = $conn->prepare("
    SELECT t.id FROM teachers t
    JOIN users u ON t.email = u.email
    WHERE u.id = ?
");
$teacher_query->bind_param("i", $user_id);
$teacher_query->execute();
$teacher_result = $teacher_query->get_result()->fetch_assoc();
$teacher_id     = $teacher_result ? $teacher_result['id'] : 0;

// 2. Fetch assigned classes for filter dropdown
$classes_query = $conn->prepare("
    SELECT DISTINCT c.id, c.class_name
    FROM teacher_assignments ta
    JOIN classes c ON ta.class_id = c.id
    WHERE ta.teacher_id = ?
    ORDER BY c.class_name ASC
");
$classes_query->bind_param("i", $teacher_id);
$classes_query->execute();
$assigned_classes      = $classes_query->get_result();
$assigned_classes_data = $assigned_classes->fetch_all(MYSQLI_ASSOC);

// 3. Determine filter
$selected_class_id   = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$selected_class_name = 'All My Classes';
foreach ($assigned_classes_data as $c) {
    if ($c['id'] === $selected_class_id) {
        $selected_class_name = $c['class_name'];
        break;
    }
}

// 4. Fetch students (Now including profile_pic)
if ($selected_class_id > 0) {
    $students_query = $conn->prepare("
        SELECT s.student_id, s.first_name, s.last_name, s.gender, s.parent_phone, s.profile_pic, c.class_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        WHERE s.class_id = ?
          AND c.id IN (SELECT class_id FROM teacher_assignments WHERE teacher_id = ?)
        ORDER BY s.first_name ASC
    ");
    $students_query->bind_param("ii", $selected_class_id, $teacher_id);
} else {
    $students_query = $conn->prepare("
        SELECT s.student_id, s.first_name, s.last_name, s.gender, s.parent_phone, s.profile_pic, c.class_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        WHERE s.class_id IN (SELECT class_id FROM teacher_assignments WHERE teacher_id = ?)
        ORDER BY c.class_name ASC, s.first_name ASC
    ");
    $students_query->bind_param("i", $teacher_id);
}
$students_query->execute();
$students      = $students_query->get_result();
$students_data = $students->fetch_all(MYSQLI_ASSOC);
$total_students = count($students_data);

// Gender breakdown
$male_count   = count(array_filter($students_data, fn($s) => strtolower($s['gender'] ?? '') === 'male'));
$female_count = count(array_filter($students_data, fn($s) => strtolower($s['gender'] ?? '') === 'female'));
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
    text-transform: uppercase; color: var(--accent);
    margin-bottom: 16px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Toolbar (filter + stats) ──────────────────────────── */
.toolbar {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; margin-bottom: 20px; flex-wrap: wrap;
    animation: fadeSlideUp 0.5s ease both;
}

/* Summary pills */
.summary-row { display: flex; gap: 12px; flex-wrap: wrap; }

.summary-pill {
    display: flex; align-items: center; gap: 14px;
    padding: 12px 20px; border-radius: 12px;
    background: var(--white); border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
}
.spi-icon {
    width: 38px; height: 38px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; flex-shrink: 0;
}
.spi-total   { background: #f1f5f9; color: var(--primary); }
.spi-male    { background: #f0fdf4; color: #16a34a; }
.spi-female  { background: #fff1f2; color: #e11d48; }

.spi-value {
    font-family: var(--font-head);
    font-size: 20px; font-weight: 700; color: var(--primary); line-height: 1;
}
.spi-label { font-size: 11px; color: var(--text-light); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }

/* Filter form */
.filter-form { display: flex; align-items: center; gap: 12px; }

.filter-label {
    font-size: 11.5px; font-weight: 700; letter-spacing: 0.06em;
    text-transform: uppercase; color: var(--text-light); white-space: nowrap;
}

.filter-select {
    padding: 10px 32px 10px 12px; border-radius: 8px;
    border: 1.5px solid var(--border); font-family: var(--font-main);
    font-size: 14px; color: var(--primary);
    background: var(--white); min-width: 200px;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238a96a8' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 12px center;
    cursor: pointer; transition: border-color 0.2s, box-shadow 0.2s;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}
.filter-select:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
}

/* ── Table card ────────────────────────────────────────── */
.table-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
    animation: fadeSlideUp 0.55s 0.08s ease both;
}

.sms-table { width: 100%; border-collapse: collapse; }

.sms-table thead tr { background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.sms-table thead th {
    padding: 14px 18px;
    font-size: 11px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--text-light);
    text-align: left; white-space: nowrap;
}
.sms-table thead th.th-center { text-align: center; }

.sms-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.sms-table tbody tr:last-child { border-bottom: none; }
.sms-table tbody tr:hover { background: var(--off-white); }
.sms-table tbody td { padding: 14px 18px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

.td-num { font-family: monospace; font-size: 14px; color: var(--text-light); width: 48px; text-align: center; }
.td-sid { font-size: 12px; color: var(--text-light); font-weight: 600; font-family: monospace; }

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
.student-name { font-size: 14.5px; font-weight: 600; color: var(--primary); line-height: 1.3; }

/* Gender badge */
.gender-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 20px;
    font-size: 12px; font-weight: 600; letter-spacing: 0.02em;
}
.gender-male   { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
.gender-female { background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; }
.gender-other  { background: #f1f5f9; color: var(--primary-light); border: 1px solid var(--border); }

/* Class badge */
.class-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 6px;
    background: #f1f5f9; border: 1px solid var(--border);
    font-size: 12.5px; font-weight: 600; color: var(--primary-light);
}
.class-badge i { font-size: 11px; color: var(--accent); }

/* Phone link */
.phone-link {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 13px; color: var(--primary-light); text-decoration: none;
    font-weight: 600; transition: color 0.15s;
}
.phone-link:hover { color: var(--accent); }
.td-na { font-size: 12.5px; color: var(--text-light); font-style: italic; }

/* Table footer */
.table-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 20px; border-top: 1px solid var(--border);
    background: rgba(15, 23, 42, 0.02); font-size: 13px; color: var(--text-light);
}
.table-footer strong { color: var(--primary); font-weight: 600; }

/* ── Empty state ───────────────────────────────────────── */
.empty-state { text-align: center; padding: 60px 24px; color: var(--text-light); }
.empty-state i { font-size: 42px; color: var(--border); margin-bottom: 12px; display: block; }
.empty-title { font-family: var(--font-head); font-size: 22px; font-weight: 700; color: var(--primary); }

@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }

@media (max-width: 900px) { .page-header{flex-direction:column;align-items:flex-start;gap:12px;} .toolbar{flex-direction:column;align-items:flex-start;} }
@media (max-width: 640px) { .student-avatar { display: none; } .sms-table thead th:nth-child(1), .sms-table tbody td:nth-child(1) { display: none; } }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="../teacher/dashboard.php">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">My Students</span>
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
                <h1>Class Rosters</h1>
                <p>Manage and view students across your assigned classes
                    <?php if ($selected_class_id > 0): ?>
                        — <strong style="color:var(--primary);"><?php echo htmlspecialchars($selected_class_name); ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="page-header-right">
                <div class="date-badge">
                    <i class="bi bi-calendar3"></i>
                    <?php echo date('l, d F Y'); ?>
                </div>
            </div>
        </div>

        <div class="toolbar">
            <div class="summary-row">
                <div class="summary-pill">
                    <div class="spi-icon spi-total"><i class="bi bi-people-fill"></i></div>
                    <div><div class="spi-value"><?php echo $total_students; ?></div><div class="spi-label">Students</div></div>
                </div>
                <div class="summary-pill">
                    <div class="spi-icon spi-male"><i class="bi bi-gender-male"></i></div>
                    <div><div class="spi-value"><?php echo $male_count; ?></div><div class="spi-label">Male</div></div>
                </div>
                <div class="summary-pill">
                    <div class="spi-icon spi-female"><i class="bi bi-gender-female"></i></div>
                    <div><div class="spi-value"><?php echo $female_count; ?></div><div class="spi-label">Female</div></div>
                </div>
            </div>

            <form method="GET" class="filter-form">
                <span class="filter-label">Filter Roster</span>
                <select name="class_id" class="filter-select" onchange="this.form.submit()">
                    <option value="0">All My Classes</option>
                    <?php foreach ($assigned_classes_data as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $selected_class_id === $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="section-label">Student Directory</div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th style="width:48px; text-align:center;">#</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th class="th-center">Gender</th>
                            <th>Current Class</th>
                            <th>Parent Contact</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($total_students > 0):
                        foreach ($students_data as $i => $row):
                            $pic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'default_student.png';
                            $picPath = "../uploads/student_pics/" . $pic;
                            $initials = strtoupper(substr($row['first_name'],0,1) . substr($row['last_name'],0,1));
                            
                            $gender_lower = strtolower($row['gender'] ?? '');
                            $gender_class = ($gender_lower === 'male') ? 'gender-male' : (($gender_lower === 'female') ? 'gender-female' : 'gender-other');
                            $gender_icon = ($gender_lower === 'male') ? 'bi-gender-male' : (($gender_lower === 'female') ? 'bi-gender-female' : 'bi-gender-ambiguous');
                    ?>
                        <tr>
                            <td class="td-num"><?php echo $i + 1; ?></td>
                            <td class="td-sid"><?php echo htmlspecialchars($row['student_id']); ?></td>
                            <td>
                                <div class="student-cell">
                                    <div class="student-avatar">
                                        <?php if(file_exists($picPath) && $pic !== 'default_student.png'): ?>
                                            <img src="<?php echo $picPath; ?>" alt="Profile">
                                        <?php else: ?>
                                            <?php echo $initials; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="student-name"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></div>
                                </div>
                            </td>
                            <td style="text-align:center;">
                                <span class="gender-badge <?php echo $gender_class; ?>">
                                    <i class="bi <?php echo $gender_icon; ?>"></i>
                                    <?php echo ucfirst($row['gender'] ?? 'N/A'); ?>
                                </span>
                            </td>
                            <td><span class="class-badge"><i class="bi bi-mortarboard-fill"></i> <?php echo htmlspecialchars($row['class_name']); ?></span></td>
                            <td>
                                <?php if (!empty($row['parent_phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($row['parent_phone']); ?>" class="phone-link">
                                        <i class="bi bi-telephone-fill"></i> <?php echo htmlspecialchars($row['parent_phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="td-na">Not listed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6" class="empty-state"><i class="bi bi-people"></i><div class="empty-title">No students enrolled</div></td></tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <?php if ($total_students > 0): ?>
            <div class="table-footer">
                <span>Showing <strong><?php echo $total_students; ?></strong> student<?php echo $total_students !== 1 ? 's' : ''; ?> <?php echo $selected_class_id > 0 ? 'in class' : 'across your workload'; ?>.</span>
                <span><?php echo $male_count; ?> Male &nbsp;·&nbsp; <?php echo $female_count; ?> Female</span>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>