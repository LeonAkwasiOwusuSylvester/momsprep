<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = false;
$date = date('Y-m-d');

// --- SAVE EXTRA CLASS PAYMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_extra_payment'])) {
    $student_id = $_POST['student_id'];
    $class_id = $_POST['class_id']; // Now using class_id
    $amount = $_POST['amount'];
    $p_date = $_POST['payment_date'];
    $term = $_POST['term'];

    $stmt = $conn->prepare("INSERT INTO extra_class_payments (student_id, class_id, amount_paid, payment_date, term) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iidss", $student_id, $class_id, $amount, $p_date, $term);
    
    if ($stmt->execute()) {
        $success = true;
    }
}

// Stats
$total_extra_revenue = $conn->query("SELECT SUM(amount_paid) as total FROM extra_class_payments")->fetch_assoc()['total'] ?? 0;

// Fetch students list (Joining with classes table to show class in dropdown)
$students_list = $conn->query("
    SELECT s.id, s.first_name, s.last_name, s.student_id, c.class_name 
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY s.first_name ASC
");

$classes_list = $conn->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");

include("../includes/header.php");
include("../includes/sidebar.php");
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

/* Stat Cards */
.stat-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 24px 28px;
    margin-bottom: 24px;
    position: relative;
    min-height: 110px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 4px;
    background: var(--accent); 
}
.stat-label {
    font-size: 12px;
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

/* Data Cards */
.data-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--primary-light);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 28px;
    margin-bottom: 24px;
    height: calc(100% - 24px);
}
.section-title {
    font-family: var(--font-head);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--primary);
    margin: 0 0 24px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* Form Elements */
.custom-label {
    font-family: var(--font-main);
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 8px;
    display: block;
}
.custom-input, 
.custom-select {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    margin-bottom: 24px;
}
.custom-input:focus, 
.custom-select:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
}
.currency-input {
    position: relative;
}
.currency-input::before {
    content: 'GHS';
    position: absolute;
    left: 14px;
    top: 40%;
    transform: translateY(-50%);
    font-family: var(--font-main);
    font-weight: 600;
    font-size: 13px;
    color: var(--text-light);
    z-index: 1;
}
.currency-input .custom-input {
    padding-left: 54px;
}

/* Action Button */
.btn-save {
    background: var(--accent);
    color: #fff;
    border: none;
    padding: 14px 20px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.2s;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 8px;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
}
.btn-save:hover {
    background: var(--accent-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35);
}

/* Custom Table */
.table-wrapper { overflow-x: auto; margin: -10px -28px -28px; }
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-main);
}
.custom-table th {
    padding: 14px 24px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.02);
}
.custom-table th.text-end { text-align: right; }
.custom-table td {
    padding: 16px 24px;
    font-size: 14px;
    color: var(--text-mid);
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.custom-table tbody tr { transition: background 0.15s; }
.custom-table tbody tr:hover { background: var(--off-white); }
.custom-table tbody tr:last-child td { border-bottom: none; }

/* Student Cell with Avatar */
.student-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}
.student-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: rgba(15, 23, 42, 0.05); border: 1.5px solid rgba(15, 23, 42, 0.1);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700; color: var(--primary); flex-shrink: 0;
    overflow: hidden;
}
.student-avatar img { width: 100%; height: 100%; object-fit: cover; }
.student-name-txt { font-size: 14.5px; font-weight: 600; color: var(--primary); line-height: 1.3; }
.student-id-txt { font-size: 12px; color: var(--text-light); font-family: monospace; }

.amount-text { font-family: var(--font-head); font-size: 16px; font-weight: 700; color: #16a34a; }
.time-text { font-size: 12.5px; color: var(--text-light); text-align: right; font-family: monospace; }
.empty-state { text-align: center; padding: 50px 20px; color: var(--text-light); }
.empty-state i { font-size: 32px; color: var(--border); margin-bottom: 12px; display: block; }

.class-badge {
    background: #f1f5f9;
    color: var(--primary-light);
    border: 1px solid var(--border);
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
}

/* Grid Layout Override */
.row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -12px;
    margin-left: -12px;
}
.col-lg-4, .col-lg-5, .col-lg-7 {
    padding-right: 12px;
    padding-left: 12px;
}
.col-6 {
    width: 50%;
    padding-right: 12px;
    padding-left: 12px;
}
@media (min-width: 992px) {
    .col-lg-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-lg-5 { flex: 0 0 41.666667%; max-width: 41.666667%; }
    .col-lg-7 { flex: 0 0 58.333333%; max-width: 58.333333%; }
}
@media (max-width: 991px) {
    .col-lg-4, .col-lg-5, .col-lg-7 { flex: 0 0 100%; max-width: 100%; }
}
</style>

<div class="content main-content">

    <div class="page-header">
        <div>
            <h2 class="page-title">Extra Classes Fees</h2>
            <div class="page-subtitle">Record payments for organized extra class sessions by grade level.</div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="stat-card">
                <div class="stat-label">Total Extra Class Revenue</div>
                <div class="stat-value">GHS <?php echo number_format($total_extra_revenue, 2); ?></div>
            </div>
        </div>
    </div>

    <?php if($success): ?>
        <div class="custom-alert">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Payment recorded successfully!</strong> The extra class register has been updated.</div>
        </div>
    <?php endif; ?>

    <div class="row">
        
        <div class="col-lg-5">
            <div class="data-card">
                <div class="section-title">Record Payment</div>
                
                <form method="POST">
                    <input type="hidden" name="save_extra_payment" value="1">
                    
                    <label class="custom-label">Select Student</label>
                    <select name="student_id" class="custom-select select2" required>
                        <option value="" disabled selected>— Choose Student —</option>
                        <?php while($s = $students_list->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?> — <?php echo htmlspecialchars($s['class_name'] ?? 'No Class'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label class="custom-label">Extra Class (For Class)</label>
                    <select name="class_id" class="custom-select" required>
                        <option value="" disabled selected>— Select Class Group —</option>
                        <?php while($c = $classes_list->fetch_assoc()): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endwhile; ?>
                    </select>

                    <div class="row" style="margin-left: -12px; margin-right: -12px;">
                        <div class="col-6">
                            <label class="custom-label">Amount</label>
                            <div class="currency-input">
                                <input type="number" step="0.01" name="amount" class="custom-input" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="custom-label">Term</label>
                            <select name="term" class="custom-select">
                                <option value="Term 1">Term 1</option>
                                <option value="Term 2">Term 2</option>
                                <option value="Term 3">Term 3</option>
                            </select>
                        </div>
                    </div>

                    <label class="custom-label">Date</label>
                    <input type="date" name="payment_date" class="custom-input" value="<?php echo htmlspecialchars($date); ?>" required>

                    <button type="submit" class="btn-save">
                        <i class="bi bi-save"></i> Save Record
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="data-card">
                <div class="section-title">Recent History</div>
                
                <div class="table-wrapper">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Extra Class</th>
                                <th>Amount</th>
                                <th class="text-end">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Joining with students to fetch profile_pic and student_id
                            $history = $conn->query("
                                SELECT p.*, s.first_name, s.last_name, s.profile_pic, s.student_id, c.class_name 
                                FROM extra_class_payments p 
                                JOIN students s ON p.student_id = s.id 
                                JOIN classes c ON p.class_id = c.id 
                                ORDER BY p.created_at DESC 
                                LIMIT 8
                            ");
                            
                            if ($history && $history->num_rows > 0):
                                while($h = $history->fetch_assoc()): 
                                    // Set up avatar
                                    $pic = !empty($h['profile_pic']) ? $h['profile_pic'] : 'default_student.png';
                                    $picPath = "../uploads/student_pics/" . $pic;
                                    $initials = strtoupper(substr($h['first_name'],0,1) . substr($h['last_name'],0,1));
                            ?>
                                <tr>
                                    <td>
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
                                                    <?php echo htmlspecialchars($h['first_name'].' '.$h['last_name']); ?>
                                                </div>
                                                <div class="student-id-txt">
                                                    ID: <?php echo htmlspecialchars($h['student_id'] ?? 'N/A'); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="class-badge"><?php echo htmlspecialchars($h['class_name']); ?></span></td>
                                    <td class="amount-text">GHS <?php echo number_format($h['amount_paid'], 2); ?></td>
                                    <td class="time-text"><?php echo date('M d, Y', strtotime($h['payment_date'])); ?></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="4" class="empty-state"><i class="bi bi-inbox" style="font-size:24px;display:block;margin-bottom:8px;"></i>No extra class payments recorded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>