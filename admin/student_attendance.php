<?php 
session_start();
require_once("../config/db.php");

// Security: Only Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

$class_id = $_GET['class_id'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d');

// Fetch all classes for the filter dropdown
$classes_list = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");

include("../includes/header.php");
include("../includes/sidebar.php");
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

    /* Semantic Status Colors */
    --status-present: #16a34a; /* Green */
    --status-absent:  #dc2626; /* Red */
    --status-late:    #d97706; /* Amber */
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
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
.month-badge {
    background: var(--accent-faint);
    color: var(--accent-dark);
    border: 1px solid rgba(222, 51, 51, 0.2);
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    font-family: var(--font-main);
    display: flex;
    align-items: center;
}

/* Filter Bar */
.filter-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
}
.filter-form {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 16px;
    align-items: end;
}
.custom-label {
    font-family: var(--font-main);
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 8px;
    display: block;
}
.custom-input, .custom-select {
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
.custom-input:focus, .custom-select:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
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
    transition: background 0.2s;
    height: 44px;
}
.btn-primary:hover { background: var(--primary-light); }

/* Search Box */
.search-wrapper {
    margin-bottom: 16px;
}
.search-box {
    display: flex;
    align-items: center;
    background: #fff;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    padding: 12px 16px;
    gap: 12px;
    transition: border-color 0.2s;
}
.search-box:focus-within {
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
}
.search-box i { color: var(--text-light); font-size: 16px; }
.search-box input {
    border: none;
    background: transparent;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    outline: none;
    width: 100%;
}

/* Data Table Card */
.data-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: hidden;
}
.table-wrapper { overflow-x: auto; }
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-main);
}
.custom-table th {
    padding: 16px 20px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.02);
}
.custom-table td {
    padding: 16px 20px;
    font-size: 14px;
    color: var(--text-mid);
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.custom-table tbody tr:hover { background: var(--off-white); }
.custom-table th.text-end, .custom-table td.text-end { text-align: right; }

/* Student Avatar cell */
.student-cell {
    display: flex;
    align-items: center;
    gap: 14px;
}
.student-pic {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    border: 1.5px solid var(--border);
}
.student-initials {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.05);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 12px;
    border: 1.5px solid var(--border);
}
.student-info strong {
    color: var(--primary);
    font-weight: 600;
    display: block;
    margin-bottom: 2px;
    font-size: 14.5px;
}
.student-info div {
    font-size: 12.5px;
    color: var(--text-light);
    font-family: monospace;
}

/* View-Only Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
}
.badge-present {
    background: #f0fdf4;
    color: var(--status-present);
    border: 1px solid #bbf7d0;
}
.badge-absent {
    background: #fef2f2;
    color: var(--status-absent);
    border: 1px solid #fecaca;
}
.badge-late {
    background: #fffbeb;
    color: var(--status-late);
    border: 1px solid #fde68a;
}
.badge-none {
    background: var(--off-white);
    color: var(--text-light);
    border: 1px dashed var(--border);
}

/* Responsive */
@media (max-width: 768px) {
    .filter-form { grid-template-columns: 1fr; }
    .btn-primary { width: 100%; }
}
</style>

<div class="content main-content">
    
    <div class="page-header">
        <div>
            <h2 class="page-title">Class Registers</h2>
            <div class="page-subtitle">Monitor daily attendance records submitted by class teachers.</div>
        </div>
        <div class="month-badge">
            <i class="bi bi-calendar3 me-2"></i> <?php echo date('F Y', strtotime($date)); ?>
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" class="filter-form">
            <div>
                <label class="custom-label">Select Class</label>
                <select name="class_id" class="custom-select" required>
                    <option value="" disabled selected>— Choose Class —</option>
                    <?php while($row = $classes_list->fetch_assoc()){ ?>
                        <option value="<?php echo $row['id']; ?>" <?php if($row['id']==$class_id) echo "selected";?>><?php echo htmlspecialchars($row['class_name']);?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="custom-label">Select Date</label>
                <input type="date" name="date" class="custom-input" value="<?php echo htmlspecialchars($date);?>" required style="margin-bottom:0;">
            </div>
            <div>
                <button type="submit" class="btn-primary">View Register</button>
            </div>
        </form>
    </div>

    <?php if($class_id): 
        $s_stmt = $conn->prepare("SELECT id, first_name, last_name, student_id, profile_pic FROM students WHERE class_id=? ORDER BY first_name ASC");
        $s_stmt->bind_param("i", $class_id);
        $s_stmt->execute();
        $students = $s_stmt->get_result();
    ?>
    
    <div class="search-wrapper">
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" id="adminStudentSearch" placeholder="Quick find student by name...">
        </div>
    </div>

    <div class="data-card">
        <div class="table-wrapper">
            <table class="custom-table" id="adminStudentTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th class="text-end">Attendance Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($s = $students->fetch_assoc()){ 
                        $a_stmt = $conn->prepare("SELECT status FROM student_attendance WHERE student_id=? AND date=?");
                        $a_stmt->bind_param("is", $s['id'], $date);
                        $a_stmt->execute();
                        $status = $a_stmt->get_result()->fetch_assoc()['status'] ?? '';
                        
                        // Photo logic
                        $photo = !empty($s['profile_pic']) ? $s['profile_pic'] : 'default_student.png';
                        $photoPath = "../uploads/student_pics/" . $photo;
                        $initials = strtoupper(substr($s['first_name'], 0, 1) . substr($s['last_name'], 0, 1));
                    ?>
                    <tr class="student-row">
                        <td>
                            <div class="student-cell">
                                <?php if (file_exists($photoPath) && $photo !== 'default_student.png'): ?>
                                    <img src="<?php echo $photoPath; ?>" class="student-pic" alt="Photo">
                                <?php else: ?>
                                    <div class="student-initials"><?php echo $initials; ?></div>
                                <?php endif; ?>
                                
                                <div class="student-info">
                                    <strong><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']);?></strong>
                                    <div>ID: <?php echo htmlspecialchars($s['student_id']); ?></div>
                                </div>
                            </div>
                        </td>
                        
                        <td class="text-end">
                            <?php if ($status === 'Present'): ?>
                                <span class="status-badge badge-present"><i class="bi bi-check-circle-fill"></i> Present</span>
                            <?php elseif ($status === 'Absent'): ?>
                                <span class="status-badge badge-absent"><i class="bi bi-x-circle-fill"></i> Absent</span>
                            <?php elseif ($status === 'Late'): ?>
                                <span class="status-badge badge-late"><i class="bi bi-clock-fill"></i> Late</span>
                            <?php else: ?>
                                <span class="status-badge badge-none"><i class="bi bi-dash-circle"></i> Not Marked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Search Script
document.getElementById('adminStudentSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('.student-row');

    rows.forEach(row => {
        let text = row.querySelector('.student-info strong').textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>