<?php 
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include("../includes/header.php");

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$teacher_id = 0;

if ($role === 'teacher') {
    include("../includes/teacher_sidebar.php");
    $stmt = $conn->prepare("SELECT t.id FROM teachers t JOIN users u ON t.email = u.email WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res        = $stmt->get_result()->fetch_assoc();
    $teacher_id = $res ? $res['id'] : 0;
} else {
    include("../includes/sidebar.php");
}

// Fetch students
if ($role === 'admin') {
    $students_res = $conn->query("SELECT id, first_name, last_name FROM students ORDER BY first_name ASC");
} else {
    $stmt = $conn->prepare("SELECT DISTINCT s.id, s.first_name, s.last_name FROM students s JOIN teacher_assignments ta ON s.class_id = ta.class_id WHERE ta.teacher_id = ? ORDER BY s.first_name ASC");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $students_res = $stmt->get_result();
}
$students_data = $students_res->fetch_all(MYSQLI_ASSOC);

$exams_res  = $conn->query("SELECT * FROM exams ORDER BY year DESC, term ASC");
$exams_data = $exams_res->fetch_all(MYSQLI_ASSOC);

$student_id = $_GET['student_id'] ?? '';
$exam_id    = $_GET['exam_id']    ?? '';

$student     = null;
$exam        = null;
$class_name  = 'N/A';
$report_rows = [];
$total = 0; $count = 0; $average = 0;

if ($student_id && $exam_id) {
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();

    $stmt = $conn->prepare("SELECT * FROM exams WHERE id = ?");
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $exam = $stmt->get_result()->fetch_assoc();

    $stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = ?");
    $stmt->bind_param("i", $student['class_id']);
    $stmt->execute();
    $class_name = $stmt->get_result()->fetch_assoc()['class_name'] ?? 'N/A';

    $subjects_res = $conn->query("SELECT * FROM subjects ORDER BY subject_name ASC");
    while ($sub = $subjects_res->fetch_assoc()) {
        $stmt2 = $conn->prepare("SELECT score FROM results WHERE student_id = ? AND subject_id = ? AND exam_id = ?");
        $stmt2->bind_param("iii", $student_id, $sub['id'], $exam_id);
        $stmt2->execute();
        $score_res = $stmt2->get_result()->fetch_assoc();
        if (!$score_res) continue;
        $score = (float)$score_res['score'];
        $total += $score; $count++;
        $grade = match(true) {
            $score >= 90 => 'A+', $score >= 80 => 'A',
            $score >= 70 => 'B+', $score >= 60 => 'B',
            $score >= 50 => 'C',  default => 'F',
        };
        $report_rows[] = ['subject' => $sub['subject_name'], 'score' => $score, 'grade' => $grade];
    }
    $average = $count > 0 ? round($total / $count, 1) : 0;
}

// Updated Semantic Colors for Moms Prep
function grade_color(string $g): string {
    return match($g) { 'A+','A' => '#16a34a', 'B+','B' => '#0284c7', 'C' => '#d97706', default => '#dc2626' };
}
function grade_bg(string $g): string {
    return match($g) { 'A+','A' => '#dcfce7', 'B+','B' => '#e0f2fe', 'C' => '#fef3c7', default => '#fee2e2' };
}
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

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
    animation: fadeSlideDown .55s ease both;
}
.page-title {
    font-family: var(--font-head);
    font-size: 28px;
    font-weight: 700;
    color: var(--primary);
    margin: 0;
    letter-spacing: -0.02em;
}
.page-subtitle {
    font-size: 13.5px;
    color: var(--text-light);
    margin-top: 4px;
}
.role-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--accent-faint);
    color: var(--accent-dark);
    border: 1px solid rgba(222, 51, 51, 0.2);
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    font-family: var(--font-main);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.role-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); animation: pulse 2s ease infinite; }

/* Filter Section */
.filter-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    padding: 24px;
    margin-bottom: 28px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    animation: fadeSlideUp .5s ease both;
}
.filter-form {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 16px;
    align-items: end;
}
.custom-label {
    font-family: var(--font-main);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--text-light);
    margin-bottom: 8px;
    display: block;
}
.custom-select {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s;
}
.custom-select:focus {
    outline: none;
    border-color: var(--primary-light);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
}
.btn-primary {
    background: var(--primary);
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
    height: 44px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.btn-primary:hover { background: var(--primary-light); transform: translateY(-1px); }

/* Report Card Styling */
.section-label {
    display: flex; align-items: center; gap: 12px;
    font-family: var(--font-main); font-size: 12px;
    font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase;
    color: var(--accent); margin-bottom: 20px;
}
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

.report-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    animation: fadeSlideUp .55s .08s ease both;
}
.report-header {
    background: var(--primary);
    padding: 28px 32px;
    position: relative;
    overflow: hidden;
}
.report-header::before {
    content: '\F4D7'; /* Bootstrap icons mortarboard */
    font-family: "bootstrap-icons";
    position: absolute; font-size: 240px; line-height: 1;
    color: rgba(255,255,255,.02); right: -20px; bottom: -40px; pointer-events: none;
}
.report-header::after {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--accent), var(--accent-dark), var(--accent));
}
.report-header-inner { display: flex; align-items: flex-start; justify-content: space-between; position: relative; z-index: 1; flex-wrap: wrap; gap: 16px; }
.report-student-name { font-family: var(--font-head); font-size: 28px; font-weight: 700; color: #fff; margin-bottom: 6px; letter-spacing: -0.02em; }
.report-exam-label { font-size: 13.5px; color: rgba(255,255,255,.6); letter-spacing: 0.02em; }
.report-meta-chips { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.report-chip {
    display: flex; align-items: center; gap: 7px; padding: 6px 14px; border-radius: 8px;
    background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.1);
    font-size: 12.5px; color: rgba(255,255,255,.9); font-weight: 500;
}
.report-chip i { color: var(--accent); }

/* Performance Strip */
.perf-strip { display: grid; grid-template-columns: repeat(4, 1fr); border-bottom: 1px solid var(--border); }
.perf-cell { padding: 20px; border-right: 1px solid var(--border); text-align: center; }
.perf-cell:last-child { border-right: none; }
.perf-label { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-light); margin-bottom: 8px; }
.perf-value { font-family: var(--font-head); font-size: 32px; font-weight: 700; color: var(--primary); line-height: 1; }
.outcome-badge { display: inline-flex; align-items: center; gap: 6px; padding: 8px 20px; border-radius: 8px; font-size: 13px; font-weight: 700; letter-spacing: .05em; }
.outcome-pass { background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; }
.outcome-fail { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }

/* Custom Table for Scores */
.custom-table { width: 100%; border-collapse: collapse; font-family: var(--font-main); }
.custom-table th { padding: 14px 24px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-light); background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.custom-table th.th-center { text-align: center; }
.custom-table td { padding: 16px 24px; font-size: 14px; color: var(--text-mid); border-bottom: 1px solid var(--border); vertical-align: middle; }
.custom-table tbody tr:hover { background: var(--off-white); }
.custom-table tbody tr:last-child td { border-bottom: none; }

.subject-name { font-weight: 600; color: var(--primary); font-size: 14.5px; }
.score-bar-wrap { display: flex; align-items: center; gap: 12px; }
.score-bar-bg { flex: 1; height: 6px; border-radius: 3px; background: var(--border); overflow: hidden; min-width: 100px; }
.score-bar-fill { height: 100%; border-radius: 3px; transition: width .8s ease; }
.score-text { font-family: var(--font-head); font-size: 20px; font-weight: 700; }
.grade-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 700; }

/* Report Footer */
.report-footer { display: flex; align-items: center; justify-content: space-between; padding: 24px; background: var(--off-white); border-top: 1px solid var(--border); flex-wrap: wrap; gap: 12px; }
.footer-note { font-size: 12.5px; color: var(--text-light); display: flex; align-items: center; gap: 8px; font-weight: 500; }
.pdf-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 8px; background: var(--primary); color: #fff; font-weight: 600; font-size: 14px; text-decoration: none; transition: all .2s; }
.pdf-btn:hover { background: var(--primary-light); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(15, 23, 42, .18); color: #fff; }
.pdf-btn i { color: var(--accent); font-size: 16px; }

/* Empty States */
.empty-state { text-align: center; padding: 64px 24px; color: var(--text-light); animation: fadeSlideUp .5s ease both; }
.empty-state i { font-size: 48px; color: var(--border); margin-bottom: 16px; display: block; }
.empty-state h3 { font-family: var(--font-head); font-size: 22px; font-weight: 700; color: var(--primary); margin-bottom: 8px; }
.empty-state p { font-size: 14px; max-width: 400px; margin: 0 auto; line-height: 1.6; }

/* Animations & Responsiveness */
@keyframes fadeSlideDown{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:translateY(0)}}
@keyframes fadeSlideUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.35}}

@media(max-width: 900px){
    .page-header { flex-direction: column; align-items: flex-start; gap: 12px; }
    .filter-form { grid-template-columns: 1fr; }
    .btn-primary { width: 100%; justify-content: center; }
}
@media(max-width: 720px){
    .perf-strip { grid-template-columns: 1fr 1fr; }
    .perf-cell:nth-child(2) { border-right: none; }
}
@media(max-width: 480px){
    .perf-strip { grid-template-columns: 1fr; }
    .perf-cell { border-right: none; }
    .score-bar-bg { display: none; }
}
</style>

<div class="content main-content">

    <div class="page-header">
        <div>
            <h2 class="page-title">Student Report Card</h2>
            <div class="page-subtitle">Generate and view individual academic performance records.</div>
        </div>
        <div class="role-badge">
            <div class="role-dot"></div><?php echo htmlspecialchars($role); ?> View
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" class="filter-form">
            <div>
                <label class="custom-label" for="student_sel">Select Student</label>
                <select name="student_id" id="student_sel" class="custom-select" required>
                    <option value="" disabled selected>— Choose a Student —</option>
                    <?php foreach($students_data as $s): ?>
                        <option value="<?php echo $s['id'];?>" <?php echo $s['id']==$student_id?'selected':'';?>>
                            <?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']);?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="custom-label" for="exam_sel">Select Examination</label>
                <select name="exam_id" id="exam_sel" class="custom-select" required>
                    <option value="" disabled selected>— Choose an Exam —</option>
                    <?php foreach($exams_data as $e): ?>
                        <option value="<?php echo $e['id'];?>" <?php echo $e['id']==$exam_id?'selected':'';?>>
                            <?php echo htmlspecialchars($e['exam_name']);?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-primary"><i class="bi bi-eye"></i> View Report</button>
        </form>
    </div>

    <?php if($student && $exam && count($report_rows) > 0): ?>

    <div class="section-title">Academic Report — <?php echo htmlspecialchars($exam['exam_name']);?></div>

    <div class="report-card">

        <div class="report-header">
            <div class="report-header-inner">
                <div>
                    <div class="report-student-name"><?php echo htmlspecialchars($student['first_name'].' '.$student['last_name']);?></div>
                    <div class="report-exam-label"><?php echo htmlspecialchars($exam['exam_name']);?> Report Card</div>
                </div>
                <div class="report-meta-chips">
                    <div class="report-chip"><i class="bi bi-easel-fill"></i> <?php echo htmlspecialchars($class_name);?></div>
                    <div class="report-chip"><i class="bi bi-calendar3"></i> <?php echo date('d M Y');?></div>
                    <div class="report-chip"><i class="bi bi-hash"></i> ID: <?php echo htmlspecialchars($student['student_id'] ?? 'N/A');?></div>
                </div>
            </div>
        </div>

        <div class="perf-strip">
            <div class="perf-cell"><div class="perf-label">Subjects Taken</div><div class="perf-value"><?php echo $count;?></div></div>
            <div class="perf-cell"><div class="perf-label">Total Score</div><div class="perf-value"><?php echo $total;?></div></div>
            <div class="perf-cell"><div class="perf-label">Average</div><div class="perf-value"><?php echo $average;?>%</div></div>
            <div class="perf-cell" style="display:flex;align-items:center;justify-content:center;">
                <?php if($average >= 50): ?>
                    <span class="outcome-badge outcome-pass"><i class="bi bi-check-circle-fill"></i> PASS</span>
                <?php else: ?>
                    <span class="outcome-badge outcome-fail"><i class="bi bi-x-circle-fill"></i> FAIL</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th style="width:44px;text-align:center;">#</th>
                        <th>Subject</th>
                        <th>Score Distribution</th>
                        <th class="th-center" style="width:80px;">Score</th>
                        <th class="th-center" style="width:80px;">Grade</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($report_rows as $i => $row):
                    $gc  = grade_color($row['grade']);
                    $gbg = grade_bg($row['grade']);
                    $bar_pct = min(100, $row['score']);
                    $bar_color = $row['score'] >= 75 ? '#16a34a' : ($row['score'] >= 50 ? '#d97706' : '#dc2626');
                ?>
                    <tr>
                        <td style="text-align:center; font-family:var(--font-head); font-size:15px; font-weight:600; color:var(--text-light);"><?php echo $i+1;?></td>
                        <td>
                            <span class="subject-name"><?php echo htmlspecialchars($row['subject']);?></span>
                        </td>
                        <td>
                            <div class="score-bar-wrap">
                                <div class="score-bar-bg">
                                    <div class="score-bar-fill" style="width:<?php echo $bar_pct;?>%; background:<?php echo $bar_color;?>;"></div>
                                </div>
                                <span style="font-size:12.5px; color:var(--text-light); font-weight:500; white-space:nowrap; font-family:monospace;"><?php echo $bar_pct;?> / 100</span>
                            </div>
                        </td>
                        <td class="th-center"><span class="score-text" style="color:<?php echo $bar_color;?>;"><?php echo $row['score'];?></span></td>
                        <td class="th-center"><span class="grade-pill" style="background:<?php echo $gbg;?>; color:<?php echo $gc;?>; border:1px solid <?php echo $gc;?>40;"><?php echo $row['grade'];?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="report-footer">
            <div class="footer-note">
                <i class="bi bi-shield-check"></i> Generated on <?php echo date('d M Y, g:i A');?> &nbsp;·&nbsp; Moms Preparatory SMS
            </div>
            <a href="report_card_pdf.php?student_id=<?php echo urlencode($student_id);?>&exam_id=<?php echo urlencode($exam_id);?>" class="pdf-btn" target="_blank">
                <i class="bi bi-file-earmark-pdf-fill"></i> Download PDF Report
            </a>
        </div>

    </div>

    <?php elseif($student_id && $exam_id): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h3>No results found</h3>
            <p>No recorded scores were found for this student and exam. Ensure grades have been entered in the Results module before generating a report card.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-file-earmark-person"></i>
            <h3>Select a student and exam</h3>
            <p>Use the filter above to choose a student and an examination period, then click <strong>View Report</strong> to generate the report card.</p>
        </div>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</div>