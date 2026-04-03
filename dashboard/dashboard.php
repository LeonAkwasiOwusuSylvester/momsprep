<?php
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");

$today = date('Y-m-d');

/* ── Stat counts ─────────────────────────────────────── */
$students = $conn->query("SELECT COUNT(*) as total FROM students")->fetch_assoc()['total'];
$teachers = $conn->query("SELECT COUNT(*) as total FROM teachers")->fetch_assoc()['total'];
$classes  = $conn->query("SELECT COUNT(*) as total FROM classes")->fetch_assoc()['total'];
$subjects = $conn->query("SELECT COUNT(*) as total FROM subjects")->fetch_assoc()['total'];

/* ── Attendance Summaries ───────────────────────────── */
// Staff Presence Today
$staff_present = $conn->query("SELECT COUNT(*) as total FROM teacher_attendance WHERE date = '$today' AND status = 'Present'")->fetch_assoc()['total'] ?? 0;
// Student Presence Today
$students_present = $conn->query("SELECT COUNT(*) as total FROM student_attendance WHERE date = '$today' AND status = 'Present'")->fetch_assoc()['total'] ?? 0;

/* ── Data for Enrollment Chart (Real-time) ─────────── */
$chart_query = $conn->query("
    SELECT c.class_name, COUNT(s.id) as count 
    FROM classes c 
    LEFT JOIN students s ON c.id = s.class_id 
    GROUP BY c.id
");
$chart_labels = [];
$chart_data = [];
while($row = $chart_query->fetch_assoc()){
    $chart_labels[] = $row['class_name'];
    $chart_data[] = $row['count'];
}

/* ── Dropdowns for ranking filter ───────────────────── */
$all_classes = $conn->query("SELECT id, class_name FROM classes ORDER BY class_name ASC")->fetch_all(MYSQLI_ASSOC);
$all_exams   = $conn->query("SELECT id, exam_name FROM exams ORDER BY exam_name ASC")->fetch_all(MYSQLI_ASSOC);

/* ── Ranking query (runs when filter is submitted) ───── */
$ranked_students = [];
$selected_class  = isset($_GET['class_id'])  ? (int)$_GET['class_id']  : 0;
$selected_exam   = isset($_GET['exam_id'])   ? (int)$_GET['exam_id']   : 0;
$selected_class_name = '';
$selected_exam_name  = '';

if ($selected_class && $selected_exam) {
    // Fetch labels for display
    foreach ($all_classes as $c) {
        if ($c['id'] === $selected_class) { $selected_class_name = $c['class_name']; break; }
    }
    foreach ($all_exams as $e) {
        if ($e['id'] === $selected_exam) { $selected_exam_name = $e['exam_name']; break; }
    }

    $stmt = $conn->prepare("
        SELECT students.id,
               students.first_name,
               students.last_name,
               students.profile_pic,
               COALESCE(SUM(results.score), 0) AS total_score
        FROM students
        LEFT JOIN results
               ON students.id = results.student_id
              AND results.exam_id = ?
        WHERE students.class_id = ?
        GROUP BY students.id, students.first_name, students.last_name, students.profile_pic
        ORDER BY total_score DESC
    ");
    $stmt->bind_param("ii", $selected_exam, $selected_class);
    $stmt->execute();
    $ranked_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<style>
/* Moms Prep Theme */
:root {
    --primary:       #0f172a; 
    --primary-light: #334155; 
    --accent:        #de3333; 
    --accent-dark:   #b91c1c; 
    --accent-faint:  rgba(222, 51, 51, 0.08);
    --white:         #ffffff;
    --off-white:     #f8fafc;
    --border:        #e2e8f0;
    --text-dark:     #0f172a;
    --text-mid:      #475569;
    --text-light:    #94a3b8;
    
    /* Stats Colors */
    --c-students: #0284c7;
    --c-teachers: #16a34a;
    --c-classes:  #d97706;
    --c-subjects: #7c3aed;
}

body { font-family: 'Inter', sans-serif; background: var(--off-white); }
h1, h2, h3, h4, h5, .font-heading { font-family: 'Poppins', sans-serif; }

/* ── Page Heading ──────────────────────────────────────── */
.dash-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 28px;
    padding-bottom: 22px;
    border-bottom: 1.5px solid var(--border);
    animation: fadeSlideDown 0.6s ease both;
}

.dash-header-left h1 {
    font-size: 30px; font-weight: 600; letter-spacing: -0.02em;
    color: var(--primary); line-height: 1.1; margin-bottom: 6px;
}

.dash-header-left p { font-size: 13.5px; color: var(--text-light); }
.dash-header-right  { display: flex; align-items: center; gap: 10px; }

.date-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--white); border: 1px solid var(--border);
    border-radius: 6px; padding: 8px 14px;
    font-size: 13px; color: var(--text-mid); font-weight: 500;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.date-badge svg { color: var(--accent); flex-shrink: 0; }

.session-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--primary); border-radius: 6px; padding: 8px 16px;
    font-size: 12px; letter-spacing: 0.07em; text-transform: uppercase;
    color: var(--white); font-weight: 500;
}
.session-dot {
    width: 6px; height: 6px; border-radius: 50%;
    background: var(--accent); animation: pulse 2s ease infinite;
}

/* ── Section Label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 11.5px; font-weight: 600; letter-spacing: 0.12em;
    text-transform: uppercase; color: var(--text-light); margin-bottom: 16px;
}
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

/* ── Stat Cards ────────────────────────────────────────── */
.stats-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 18px; margin-bottom: 32px;
}
.stats-grid-2 {
    display: grid; grid-template-columns: repeat(2, 1fr);
    gap: 18px; margin-bottom: 32px;
}

.stat-card {
    background: var(--white); border-radius: 12px; padding: 24px 22px 20px;
    border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    position: relative; overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    animation: fadeSlideUp 0.55s ease both;
}
.stat-card:nth-child(1) { animation-delay: 0.05s; }
.stat-card:nth-child(2) { animation-delay: 0.12s; }
.stat-card:nth-child(3) { animation-delay: 0.19s; }
.stat-card:nth-child(4) { animation-delay: 0.26s; }

.stat-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0;
    height: 3px; border-radius: 12px 12px 0 0;
}
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08); }
.stat-card .wm-icon { position: absolute; bottom: -10px; right: -6px; opacity: 0.03; pointer-events: none; }

.card-students::before { background: var(--c-students); }
.card-teachers::before { background: var(--c-teachers); }
.card-classes::before  { background: var(--c-classes); }
.card-subjects::before { background: var(--c-subjects); }
.card-staff-att::before { background: #16a34a; }
.card-student-att::before { background: #0284c7; }

.card-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.card-label { font-size: 11px; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; color: var(--text-light); }
.card-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.icon-students { background: #e0f2fe; color: var(--c-students); }
.icon-teachers { background: #dcfce7; color: var(--c-teachers); }
.icon-classes  { background: #fef3c7; color: var(--c-classes); }
.icon-subjects { background: #f3e8ff; color: var(--c-subjects); }
.icon-staff-att { background: #dcfce7; color: #16a34a; }
.icon-student-att { background: #e0f2fe; color: #0284c7; }

.card-number {
    font-family: 'Poppins', sans-serif; font-size: 38px;
    font-weight: 600; line-height: 1; color: var(--primary); margin-bottom: 12px;
    letter-spacing: -0.02em;
}
.card-footer-row {
    display: flex; align-items: center; justify-content: space-between;
    padding-top: 12px; border-top: 1px solid var(--border);
}
.card-meta { font-size: 12px; color: var(--text-light); }
.card-link {
    font-size: 12px; font-weight: 600; color: var(--primary-light);
    text-decoration: none; display: flex; align-items: center; gap: 4px;
    transition: color 0.2s, gap 0.2s;
}
.card-link:hover { color: var(--accent); gap: 8px; }

/* ── Bottom Row ────────────────────────────────────────── */
.bottom-row {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 24px; margin-bottom: 28px;
}

.panel {
    background: var(--white); border-radius: 12px; padding: 28px;
    border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    animation: fadeSlideUp 0.6s 0.32s ease both; margin-bottom: 28px;
}
.panel-title {
    font-family: 'Poppins', sans-serif; font-size: 18px;
    font-weight: 600; color: var(--primary); margin-bottom: 4px;
}
.panel-subtitle { font-size: 13px; color: var(--text-light); margin-bottom: 22px; }

/* Quick Actions */
.quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.qa-btn {
    display: flex; align-items: center; gap: 12px; padding: 14px 16px;
    border: 1px solid var(--border); border-radius: 10px; background: var(--off-white);
    text-decoration: none; color: var(--text-dark); font-family: 'Inter', sans-serif;
    font-size: 13.5px; font-weight: 500; transition: all 0.2s ease; cursor: pointer;
}
.qa-btn:hover {
    background: var(--primary); border-color: var(--primary); color: var(--white);
    transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15, 23, 42, 0.15);
}
.qa-btn:hover .qa-icon { background: rgba(255,255,255,0.1); border-color: transparent; color: var(--accent); }
.qa-icon {
    width: 34px; height: 34px; border-radius: 8px;
    background: var(--white); border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: var(--primary-light); transition: all 0.2s; font-size: 15px;
}

/* Ranking Panel Styles */
.ranking-panel {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    overflow: hidden; animation: fadeSlideUp 0.6s 0.42s ease both;
}
.ranking-panel .rp-header { padding: 24px 28px 0; border-top: 3px solid var(--accent); }
.rp-title-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.rp-title { font-family: 'Poppins', sans-serif; font-size: 20px; font-weight: 600; color: var(--primary); margin-bottom: 4px; }
.rp-subtitle { font-size: 13px; color: var(--text-light); }
.rp-badge { 
    display: flex; align-items: center; gap: 8px; padding: 7px 14px; 
    border-radius: 8px; background: var(--accent-faint); 
    border: 1px solid rgba(222, 51, 51, 0.2); font-size: 11.5px; 
    font-weight: 600; color: var(--accent-dark); letter-spacing: 0.04em; 
}
.rp-filter { display: flex; align-items: flex-end; gap: 14px; padding: 0 28px 24px; flex-wrap: wrap; }
.rp-filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 160px; }
.rp-filter-group label { font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: var(--text-light); }
.rp-select { 
    width: 100%; padding: 10px 32px 10px 14px; border: 1.5px solid var(--border); 
    border-radius: 8px; font-family: 'Inter', sans-serif; font-size: 13.5px; 
    color: var(--text-dark); background: var(--off-white); appearance: none; 
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238a96a8' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E"); 
    background-repeat: no-repeat; background-position: right 12px center; cursor: pointer; 
    transition: border-color 0.2s, box-shadow 0.2s; 
}
.rp-select:focus { outline: none; border-color: var(--primary-light); box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08); background-color: var(--white); }
.rp-filter-btn { 
    display: flex; align-items: center; gap: 8px; padding: 11px 22px; 
    border-radius: 8px; background: var(--primary); color: var(--white); border: none; 
    font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; 
    cursor: pointer; white-space: nowrap; flex-shrink: 0; transition: background 0.2s, transform 0.15s; 
}
.rp-filter-btn:hover { background: var(--primary-light); transform: translateY(-1px); }
.rp-divider { height: 1px; background: var(--border); margin: 0 28px; }
.rp-body { padding: 24px 28px 32px; }

.rp-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 48px 20px; gap: 14px; text-align: center; }
.rp-empty-icon { width: 60px; height: 60px; border-radius: 50%; background: var(--off-white); border: 1.5px solid var(--border); display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: 26px; }
.rp-empty-title { font-size: 15px; font-weight: 600; color: var(--primary); }
.rp-empty-sub   { font-size: 13.5px; color: var(--text-light); max-width: 340px; line-height: 1.6; }

.rp-context { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.rp-context-pill { display: flex; align-items: center; gap: 8px; background: var(--off-white); border: 1px solid var(--border); border-radius: 20px; padding: 6px 16px; font-size: 13px; color: var(--text-mid); font-weight: 500; }
.rp-context-pill i { color: var(--accent); font-size: 14px; }
.rp-count { font-size: 12.5px; color: var(--text-light); }
.rp-count strong { color: var(--primary); font-weight: 600; }

.rank-table { width: 100%; border-collapse: collapse; }
.rank-table thead tr { border-bottom: 2px solid var(--border); }
.rank-table thead th { padding: 12px 14px; font-size: 11px; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; color: var(--text-light); text-align: left; }
.rank-table thead th.th-rank  { width: 64px; text-align: center; }
.rank-table thead th.th-score { text-align: right; width: 110px; }
.rank-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.rank-table tbody tr:last-child { border-bottom: none; }
.rank-table tbody tr:hover { background: var(--off-white); }
.rank-table tbody td { padding: 14px; font-size: 14px; color: var(--text-mid); }
.td-rank { text-align: center; font-size: 15px; font-weight: 600; color: var(--text-light); }
.medal { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; font-size: 16px; font-weight: 700; }
.medal-1 { background: #fef3c7; color: #d97706; border: 1px solid #fcd34d; }
.medal-2 { background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
.medal-3 { background: #ffedd5; color: #b45309; border: 1px solid #fdba74; }

/* Student Avatar Styles */
.student-meta-wrap { display: flex; align-items: center; gap: 12px; }
.student-avatar-img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--border); flex-shrink: 0; }
.student-initials { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: rgba(15, 23, 42, 0.05); color: var(--primary-light); font-size: 11px; font-weight: 600; flex-shrink: 0; }
.td-name { font-weight: 500; color: var(--primary); }

.td-score { text-align: right; font-family: 'Poppins', sans-serif; font-size: 16px; font-weight: 600; color: var(--primary); }

/* Chart Container */
.chart-wrapper { position: relative; height: 280px; width: 100%; }

@keyframes fadeSlideDown { from { opacity:0; transform:translateY(-14px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeSlideUp   { from { opacity:0; transform:translateY(16px); }  to { opacity:1; transform:translateY(0); } }
@keyframes pulse         { 0%,100% { opacity:1; } 50% { opacity:0.35; } }

@media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 900px)  { .dash-header { flex-direction: column; align-items: flex-start; gap: 12px; } .bottom-row { grid-template-columns: 1fr; } .quick-actions { grid-template-columns: 1fr; } }
@media (max-width: 700px)  { .rp-filter { flex-direction: column; } .rp-filter-btn { width: 100%; justify-content: center; } }
@media (max-width: 600px)  { .stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; } }
@media (max-width: 400px)  { .stats-grid { grid-template-columns: 1fr; } }
</style>

<div class="content main-content">
    <div class="page-wrapper">

        <div class="dash-header">
            <div class="dash-header-left">
                <h1>Dashboard Overview</h1>
                <p>MAMMS Preparatory — School Management System</p>
            </div>
            <div class="dash-header-right">
                <div class="date-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <?php echo date('l, d F Y'); ?>
                </div>
                <div class="session-badge">
                    <div class="session-dot"></div>
                    Academic Year <?php echo date('Y') . '/' . (date('Y') + 1); ?>
                </div>
            </div>
        </div>

        <div class="section-label">Attendance Snapshot (Today)</div>
        <div class="stats-grid-2">
            <div class="stat-card card-staff-att">
                <div class="card-top"><span class="card-label">Staff Presence</span><div class="card-icon"><i class="bi bi-person-badge"></i></div></div>
                <div class="card-number" data-target="<?php echo $staff_present; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Members on campus</span>
                    <span class="card-meta">Total: <?php echo $teachers; ?></span>
                </div>
                <i class="bi bi-check2-square wm-icon" style="font-size: 100px; color: #16a34a;"></i>
            </div>
            <div class="stat-card card-student-att">
                <div class="card-top"><span class="card-label">Student Presence</span><div class="card-icon"><i class="bi bi-people"></i></div></div>
                <div class="card-number" data-target="<?php echo $students_present; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Students marked present</span>
                    <span class="card-meta">Total: <?php echo $students; ?></span>
                </div>
                <i class="bi bi-person-check wm-icon" style="font-size: 100px; color: #0284c7;"></i>
            </div>
        </div>

        <div class="section-label">Key Metrics</div>
        <div class="stats-grid">
            <div class="stat-card card-students">
                <div class="card-top"><span class="card-label">Total Students</span>
                    <div class="card-icon icon-students"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
                </div>
                <div class="card-number" data-target="<?php echo $students; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Enrolled active</span>
                    <a href="../admin/students.php" class="card-link">View all <i class="bi bi-arrow-right-short"></i></a>
                </div>
            </div>
            <div class="stat-card card-teachers">
                <div class="card-top"><span class="card-label">Total Teachers</span>
                    <div class="card-icon icon-teachers"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
                </div>
                <div class="card-number" data-target="<?php echo $teachers; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Teaching staff</span>
                    <a href="../admin/teachers.php" class="card-link">View all <i class="bi bi-arrow-right-short"></i></a>
                </div>
            </div>
            <div class="stat-card card-classes">
                <div class="card-top"><span class="card-label">Total Classes</span>
                    <div class="card-icon icon-classes"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></div>
                </div>
                <div class="card-number" data-target="<?php echo $classes; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Active rooms</span>
                    <a href="../admin/classes.php" class="card-link">View all <i class="bi bi-arrow-right-short"></i></a>
                </div>
            </div>
            <div class="stat-card card-subjects">
                <div class="card-top"><span class="card-label">Total Subjects</span>
                    <div class="card-icon icon-subjects"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg></div>
                </div>
                <div class="card-number" data-target="<?php echo $subjects; ?>">0</div>
                <div class="card-footer-row">
                    <span class="card-meta">Curriculum</span>
                    <a href="../admin/subjects.php" class="card-link">View all <i class="bi bi-arrow-right-short"></i></a>
                </div>
            </div>
        </div>

        <div class="section-label">Enrollment Analytics</div>
        <div class="panel">
            <div class="panel-title">Student Distribution</div>
            <p class="panel-subtitle">Visualizing total students across active class sections</p>
            <div class="chart-wrapper">
                <canvas id="studentEnrollmentChart"></canvas>
            </div>
        </div>

        <div class="bottom-row">
            <div class="panel" style="margin-bottom: 0;">
                <div class="panel-title">Quick Actions</div>
                <p class="panel-subtitle">Common administrative tasks</p>
                <div class="quick-actions">
                    <a href="../admin/students.php" class="qa-btn"><div class="qa-icon"><i class="bi bi-people"></i></div>Students</a>
                    <a href="../admin/teachers.php" class="qa-btn"><div class="qa-icon"><i class="bi bi-person-badge"></i></div>Teachers</a>
                    <a href="../admin/classes.php"  class="qa-btn"><div class="qa-icon"><i class="bi bi-easel"></i></div>Classes</a>
                    <a href="../admin/subjects.php" class="qa-btn"><div class="qa-icon"><i class="bi bi-book"></i></div>Subjects</a>
                    <a href="../admin/results.php"  class="qa-btn"><div class="qa-icon"><i class="bi bi-file-earmark-text"></i></div>Results</a>
                    <a href="../admin/fees.php"     class="qa-btn"><div class="qa-icon"><i class="bi bi-cash-coin"></i></div>Fees</a>
                </div>
            </div>

            <div class="ranking-panel">
                <div class="rp-header">
                    <div class="rp-title-row">
                        <div class="rp-title-group">
                            <div class="rp-title">Class Rankings</div>
                            <div class="rp-subtitle">Select a class and exam to view ranked student scores</div>
                        </div>
                        <div class="rp-badge"><i class="bi bi-trophy-fill"></i> Leaderboard</div>
                    </div>
                </div>

                <form method="GET" class="rp-filter">
                    <div class="rp-filter-group">
                        <label>Class</label>
                        <select name="class_id" class="rp-select" required>
                            <option value="">— Select —</option>
                            <?php foreach ($all_classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $selected_class == $c['id'] ? 'selected' : ''; ?>><?php echo $c['class_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="rp-filter-group">
                        <label>Exam</label>
                        <select name="exam_id" class="rp-select" required>
                            <option value="">— Select —</option>
                            <?php foreach ($all_exams as $e): ?>
                                <option value="<?php echo $e['id']; ?>" <?php echo $selected_exam == $e['id'] ? 'selected' : ''; ?>><?php echo $e['exam_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="rp-filter-btn">Generate</button>
                </form>
                <div class="rp-divider"></div>

                <div class="rp-body">
                    <?php if (empty($ranked_students) && !($selected_class && $selected_exam)): ?>
                        <div class="rp-empty">
                            <div class="rp-empty-icon"><i class="bi bi-bar-chart-steps"></i></div>
                            <div class="rp-empty-title">No rankings to display</div>
                            <div class="rp-empty-sub">Choose a class and an examination from the filters above, then click <strong>Generate</strong>.</div>
                        </div>
                    <?php elseif (empty($ranked_students)): ?>
                        <div class="rp-empty">
                            <div class="rp-empty-icon"><i class="bi bi-inbox"></i></div>
                            <div class="rp-empty-title">No results found</div>
                            <div class="rp-empty-sub">There are no recorded scores for this class and exam combination.</div>
                        </div>
                    <?php else: ?>
                        <div class="rp-context">
                            <div class="rp-context-pill">
                                <i class="bi bi-easel"></i> <?php echo htmlspecialchars($selected_class_name); ?>
                                &nbsp;&middot;&nbsp;
                                <i class="bi bi-file-earmark-text"></i> <?php echo htmlspecialchars($selected_exam_name); ?>
                            </div>
                        </div>
                        <table class="rank-table">
                            <thead><tr><th class="th-rank">Rank</th><th>Student</th><th class="th-score">Score</th></tr></thead>
                            <tbody>
                                <?php foreach ($ranked_students as $i => $s): 
                                    $photo = !empty($s['profile_pic']) ? $s['profile_pic'] : 'default_student.png';
                                    $photoPath = "../uploads/student_pics/" . $photo;
                                    $initials = strtoupper(substr($s['first_name'], 0, 1) . substr($s['last_name'], 0, 1));
                                ?>
                                <tr>
                                    <td class="td-rank">
                                        <?php if ($i === 0) echo '<span class="medal medal-1">🥇</span>'; 
                                              elseif ($i === 1) echo '<span class="medal medal-2">🥈</span>';
                                              elseif ($i === 2) echo '<span class="medal medal-3">🥉</span>';
                                              else echo $i + 1; ?>
                                    </td>
                                    <td>
                                        <div class="student-meta-wrap">
                                            <?php if (file_exists($photoPath) && $photo !== 'default_student.png'): ?>
                                                <img src="<?php echo $photoPath; ?>" class="student-avatar-img" alt="Pic">
                                            <?php else: ?>
                                                <div class="student-initials"><?php echo $initials; ?></div>
                                            <?php endif; ?>
                                            <span class="td-name"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="td-score"><?php echo number_format($s['total_score']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ── Count-up Animation ── */
    document.querySelectorAll('.card-number[data-target]').forEach(el => {
        const target = +el.dataset.target;
        let count = 0;
        const inc = target / 50;
        const update = () => {
            count += inc;
            if (count < target) {
                el.innerText = Math.ceil(count);
                setTimeout(update, 20);
            } else el.innerText = target;
        };
        update();
    });

    /* ── Student Distribution Chart (Moms Prep Colors) ── */
    const ctx = document.getElementById('studentEnrollmentChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Number of Students',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: '#0f172a', // Slate Navy
                borderColor: '#020617',
                borderWidth: 1,
                borderRadius: 6,
                barPercentage: 0.5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, font: { family: 'Inter' } } },
                x: { grid: { display: false }, ticks: { font: { family: 'Inter', weight: '500' } } }
            }
        }
    });
});
</script>