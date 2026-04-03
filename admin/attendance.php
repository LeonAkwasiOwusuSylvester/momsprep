<?php 
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

// 1. Initialize variables early to prevent "Undefined Variable" errors
$date = $_GET['date'] ?? date('Y-m-d');
$month = date('m', strtotime($date));
$year = date('Y', strtotime($date));
$success = false;
$stats = ['Present' => 0, 'Absent' => 0, 'On Leave' => 0];
$total_records = 0;
$attendance_rate = 0;

// --- INTERNAL SAVE LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_staff_attendance'])) {
    $post_date = $_POST['date'];
    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remarks'] ?? [];

    foreach ($statuses as $teacher_id => $status) {
        $remark_text = $remarks[$teacher_id] ?? '';
        
        $check = $conn->prepare("SELECT id FROM teacher_attendance WHERE teacher_id = ? AND date = ?");
        $check->bind_param("is", $teacher_id, $post_date);
        $check->execute();
        $res = $check->get_result();
        
        if ($res->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE teacher_attendance SET status = ?, remarks = ? WHERE teacher_id = ? AND date = ?");
            $stmt->bind_param("ssis", $status, $remark_text, $teacher_id, $post_date);
        } else {
            $stmt = $conn->prepare("INSERT INTO teacher_attendance (teacher_id, status, remarks, date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $teacher_id, $status, $remark_text, $post_date);
        }
        $stmt->execute();
    }
    $success = true;
}

// --- SUMMARY CALCULATIONS ---
$stats_query = $conn->prepare("SELECT status, COUNT(*) as count FROM teacher_attendance WHERE MONTH(date) = ? AND YEAR(date) = ? GROUP BY status");
if ($stats_query) {
    $stats_query->bind_param("ss", $month, $year);
    $stats_query->execute();
    $stats_res = $stats_query->get_result();
    
    while($row = $stats_res->fetch_assoc()) {
        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = $row['count'];
            $total_records += $row['count'];
        }
    }
    $attendance_rate = $total_records > 0 ? round(($stats['Present'] / $total_records) * 100) : 0;
}

$teachers_list = $conn->query("SELECT * FROM teachers ORDER BY name ASC");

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
    --status-leave:   #d97706; /* Amber */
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

/* Stat Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 24px;
}
.stat-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    padding: 24px 20px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
}
.stat-rate::before { background: var(--primary); }
.stat-present::before { background: var(--status-present); }
.stat-absent::before { background: var(--status-absent); }
.stat-leave::before { background: var(--status-leave); }

.stat-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--text-light);
    margin-bottom: 10px;
}
.stat-value {
    font-family: var(--font-head);
    font-size: 36px;
    font-weight: 700;
    color: var(--primary);
    line-height: 1;
}
.val-present { color: var(--status-present); }
.val-absent { color: var(--status-absent); }
.val-leave { color: var(--status-leave); }

/* Alert */
.custom-alert {
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-family: var(--font-main);
    font-size: 14px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
}
.custom-alert i { font-size: 20px; }

/* Filters Bar */
.filters-bar {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
}
.filter-card {
    background: #fff;
    border-radius: 10px;
    border: 1px solid var(--border);
    padding: 16px 20px;
    display: flex;
    align-items: center;
}
.date-form {
    display: flex;
    gap: 12px;
    width: 100%;
}
.custom-input {
    flex: 1;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s;
}
.custom-input:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
}
.btn-primary {
    background: var(--primary);
    color: #fff;
    border: none;
    padding: 0 20px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-primary:hover { background: var(--primary-light); }

.search-box {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 12px;
}
.search-box i { color: var(--text-light); font-size: 18px; }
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
.custom-table th.text-center, .custom-table td.text-center { text-align: center; }

.staff-name strong {
    color: var(--primary);
    font-weight: 600;
    display: block;
    margin-bottom: 2px;
    font-size: 14.5px;
}
.staff-name div {
    font-size: 12.5px;
    color: var(--text-light);
}

/* Custom Radio Buttons */
.status-radio {
    display: none;
}
.status-label {
    display: inline-block;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: 2px solid var(--border);
    cursor: pointer;
    position: relative;
    transition: all 0.2s;
}
.status-radio:checked + .status-label::after {
    content: '';
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: 12px; height: 12px;
    border-radius: 50%;
}
/* Present */
.status-radio[value="Present"]:checked + .status-label {
    border-color: var(--status-present);
}
.status-radio[value="Present"]:checked + .status-label::after {
    background: var(--status-present);
}
/* Absent */
.status-radio[value="Absent"]:checked + .status-label {
    border-color: var(--status-absent);
}
.status-radio[value="Absent"]:checked + .status-label::after {
    background: var(--status-absent);
}
/* Leave */
.status-radio[value="On Leave"]:checked + .status-label {
    border-color: var(--status-leave);
}
.status-radio[value="On Leave"]:checked + .status-label::after {
    background: var(--status-leave);
}

/* Table Input */
.table-input {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 13.5px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s;
}
.table-input:focus { outline: none; border-color: var(--primary-light); background: #fff;}

/* Card Footer */
.card-footer {
    padding: 24px;
    background: rgba(15, 23, 42, 0.02);
    text-align: right;
    border-top: 1px solid var(--border);
}
.btn-save {
    background: var(--accent);
    color: #fff;
    border: none;
    padding: 14px 36px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
}
.btn-save:hover {
    background: var(--accent-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35);
}

/* Responsive */
@media (max-width: 900px) {
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .filters-bar { grid-template-columns: 1fr; }
}
@media (max-width: 500px) {
    .stats-grid { grid-template-columns: 1fr; }
}
</style>

<div class="content main-content">
    
    <div class="page-header">
        <div>
            <h2 class="page-title">Staff Attendance</h2>
            <div class="page-subtitle">Daily tracking with detailed remarks.</div>
        </div>
        <div class="month-badge">
            <i class="bi bi-calendar3 me-2"></i> <?php echo date('F Y', strtotime($date)); ?>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-rate">
            <div class="stat-label">Attendance Rate</div>
            <div class="stat-value"><?php echo $attendance_rate; ?>%</div>
        </div>
        <div class="stat-card stat-present">
            <div class="stat-label">Present</div>
            <div class="stat-value val-present"><?php echo $stats['Present']; ?></div>
        </div>
        <div class="stat-card stat-absent">
            <div class="stat-label">Absent</div>
            <div class="stat-value val-absent"><?php echo $stats['Absent']; ?></div>
        </div>
        <div class="stat-card stat-leave">
            <div class="stat-label">On Leave</div>
            <div class="stat-value val-leave"><?php echo $stats['On Leave']; ?></div>
        </div>
    </div>

    <?php if($success): ?>
        <div class="custom-alert">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Staff Register Saved!</strong> Records for <?php echo date('M d, Y', strtotime($date)); ?> have been updated successfully.</div>
        </div>
    <?php endif; ?>

    <div class="filters-bar">
        <div class="filter-card">
            <form method="GET" class="date-form">
                <input type="date" name="date" class="custom-input" value="<?php echo $date;?>" style="margin-bottom: 0;">
                <button type="submit" class="btn-primary">View Date</button>
            </form>
        </div>
        <div class="filter-card">
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text" id="staffSearchInput" placeholder="Search teacher by name...">
            </div>
        </div>
    </div>

    <form method="POST">
        <input type="hidden" name="date" value="<?php echo $date;?>">
        <input type="hidden" name="save_staff_attendance" value="1">
        
        <div class="data-card">
            <div class="table-wrapper">
                <table class="custom-table" id="staffAttendanceTable">
                    <thead>
                        <tr>
                            <th>Staff Member</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">On Leave</th>
                            <th style="width: 30%;">Remarks / Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($t = $teachers_list->fetch_assoc()){ 
                            $a_stmt = $conn->prepare("SELECT status, remarks FROM teacher_attendance WHERE teacher_id=? AND date=?");
                            $a_stmt->bind_param("is", $t['id'], $date);
                            $a_stmt->execute();
                            $res = $a_stmt->get_result()->fetch_assoc();
                            $status = $res['status'] ?? '';
                            $remark_val = $res['remarks'] ?? '';
                        ?>
                        <tr class="staff-row">
                            <td class="staff-name">
                                <strong><?php echo htmlspecialchars($t['name']); ?></strong>
                                <div><?php echo htmlspecialchars($t['email']); ?></div>
                            </td>
                            
                            <td class="text-center">
                                <input type="radio" id="p_<?php echo $t['id'];?>" class="status-radio" name="status[<?php echo $t['id'];?>]" value="Present" <?php if($status=='Present') echo "checked";?> required>
                                <label for="p_<?php echo $t['id'];?>" class="status-label" title="Present"></label>
                            </td>
                            <td class="text-center">
                                <input type="radio" id="a_<?php echo $t['id'];?>" class="status-radio" name="status[<?php echo $t['id'];?>]" value="Absent" <?php if($status=='Absent') echo "checked";?>>
                                <label for="a_<?php echo $t['id'];?>" class="status-label" title="Absent"></label>
                            </td>
                            <td class="text-center">
                                <input type="radio" id="l_<?php echo $t['id'];?>" class="status-radio" name="status[<?php echo $t['id'];?>]" value="On Leave" <?php if($status=='On Leave') echo "checked";?>>
                                <label for="l_<?php echo $t['id'];?>" class="status-label" title="On Leave"></label>
                            </td>

                            <td>
                                <input type="text" name="remarks[<?php echo $t['id'];?>]" class="table-input" placeholder="Add a note..." value="<?php echo htmlspecialchars($remark_val); ?>" style="margin-bottom: 0;">
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer">
                <button type="submit" class="btn-save">
                    <i class="bi bi-save"></i> Save Staff Register
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.getElementById('staffSearchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('.staff-row');
    rows.forEach(row => {
        let name = row.querySelector('.staff-name strong').textContent.toLowerCase();
        row.style.display = name.includes(filter) ? '' : 'none';
    });
});
</script>