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

// 2. Fetch payments (Now fetching profile_pic)
$stmt = $conn->prepare("
    SELECT p.*, s.first_name, s.last_name, s.profile_pic, c.class_name
    FROM extra_class_payments p
    JOIN students s ON p.student_id = s.id
    JOIN classes  c ON p.class_id   = c.id
    WHERE p.class_id IN (SELECT class_id FROM teacher_assignments WHERE teacher_id = ?)
    ORDER BY p.payment_date DESC
");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$payments_res  = $stmt->get_result();
$payments_data = $payments_res->fetch_all(MYSQLI_ASSOC);
$total_records = count($payments_data);

// Summary stats
$total_amount    = array_sum(array_column($payments_data, 'amount_paid'));
$unique_students = count(array_unique(array_column($payments_data, 'student_id')));
$unique_classes  = count(array_unique(array_column($payments_data, 'class_name')));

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
.page-title {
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
    display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap;
    animation: fadeSlideUp 0.5s ease both;
}
.summary-pill {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 20px; border-radius: 12px;
    background: var(--white); border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); flex: 1; min-width: 180px;
}
.spi-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
.spi-amount   { background: #f0fdf4; color: #16a34a; }
.spi-students { background: #f0f9ff; color: #0284c7; }
.spi-classes  { background: #fffbeb; color: #d97706; }
.spi-records  { background: #f5f3ff; color: #7c3aed; }

.spi-value {
    font-family: var(--font-head);
    font-size: 22px; font-weight: 700; color: var(--primary); line-height: 1;
}
.spi-label { font-size: 11px; color: var(--text-light); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px; }

/* ── Search + table wrapper ────────────────────────────── */
.table-toolbar {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; margin-bottom: 16px; flex-wrap: wrap;
    animation: fadeSlideUp 0.5s 0.05s ease both;
}
.verified-badge {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 16px; border-radius: 8px;
    background: var(--accent-faint); border: 1px solid rgba(222, 51, 51, 0.2);
    font-size: 13px; font-weight: 700; color: var(--accent-dark);
}

.search-wrap { position: relative; }
.search-wrap i {
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%);
    color: var(--text-light); font-size: 15px; pointer-events: none;
}
.search-input {
    padding: 10px 14px 10px 40px;
    border-radius: 10px; border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    background: var(--white); color: var(--primary);
    width: 280px; transition: border-color 0.2s, box-shadow 0.2s;
}
.search-input:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
}

/* ── Table card ────────────────────────────────────────── */
.table-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
    animation: fadeSlideUp 0.55s 0.1s ease both;
}

.sms-table { width: 100%; border-collapse: collapse; }
.sms-table thead tr { background: rgba(15, 23, 42, 0.02); border-bottom: 2px solid var(--border); }
.sms-table thead th {
    padding: 14px 18px; font-size: 11px; font-weight: 700;
    letter-spacing: 0.1em; text-transform: uppercase;
    color: var(--text-light); text-align: left; white-space: nowrap;
}

.sms-table tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
.sms-table tbody tr:last-child { border-bottom: none; }
.sms-table tbody tr:hover { background: var(--off-white); }
.sms-table tbody td { padding: 14px 18px; font-size: 14px; color: var(--text-mid); vertical-align: middle; }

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
.student-name-txt { font-size: 14px; font-weight: 600; color: var(--primary); }

/* Class badge */
.class-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 6px;
    background: #f1f5f9; border: 1px solid var(--border);
    font-size: 12.5px; font-weight: 600; color: var(--primary-light);
}
.class-badge i { font-size: 12px; color: var(--accent); }

/* Amount */
.amount-cell { font-family: var(--font-head); font-size: 17px; font-weight: 700; color: #16a34a; }
.amount-currency { font-family: var(--font-main); font-size: 11px; font-weight: 700; color: #16a34a; margin-right: 2px; }

/* Term badge */
.term-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 6px;
    background: #fffbeb; border: 1px solid #fde68a;
    font-size: 12.5px; font-weight: 600; color: #d97706;
}

/* Date */
.date-cell { font-size: 12px; color: var(--text-light); white-space: nowrap; }
.date-cell strong { display: block; font-size: 13.5px; font-weight: 600; color: var(--primary); }

/* Cleared tick */
.cleared-tick {
    display: inline-flex; align-items: center; justify-content: center;
    width: 26px; height: 26px; border-radius: 50%;
    background: #f0fdf4; border: 1.5px solid #bbf7d0;
    color: #16a34a; font-size: 14px; flex-shrink: 0;
}

/* Table footer */
.table-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 24px; background: rgba(15, 23, 42, 0.02);
    border-top: 1px solid var(--border);
    font-size: 13px; color: var(--text-light); flex-wrap: wrap; gap: 12px;
}
.table-footer strong { color: var(--primary); font-weight: 600; }
.total-amount-footer { font-family: var(--font-head); font-size: 16px; font-weight: 700; color: #16a34a; }

/* Empty state */
.empty-state { text-align: center; padding: 60px 24px; color: var(--text-light); }
.empty-state i { font-size: 42px; color: var(--border); margin-bottom: 12px; display: block; }

@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }

@media(max-width:900px)  { .page-header{flex-direction:column;align-items:flex-start;gap:12px;} }
@media(max-width:680px)  { .summary-pill{min-width:calc(50% - 8px);} .search-input{width:100%;} .table-toolbar{flex-direction:column;align-items:flex-start;} }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="../teacher/dashboard.php">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">Extra Classes</span>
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
                <h1 class="page-title">Extra Class Records</h1>
                <p>Track payments and student clearance for extra lesson sessions.</p>
            </div>
            <div class="page-header-right">
                <div class="date-badge">
                    <i class="bi bi-calendar3"></i>
                    <?php echo date('l, d F Y'); ?>
                </div>
            </div>
        </div>

        <div class="summary-row">
            <div class="summary-pill">
                <div class="spi-icon spi-amount"><i class="bi bi-cash-stack"></i></div>
                <div><div class="spi-value">GHS <?php echo number_format($total_amount, 2); ?></div><div class="spi-label">Total Revenue</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-students"><i class="bi bi-people-fill"></i></div>
                <div><div class="spi-value"><?php echo $unique_students; ?></div><div class="spi-label">Cleared Students</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-classes"><i class="bi bi-easel-fill"></i></div>
                <div><div class="spi-value"><?php echo $unique_classes; ?></div><div class="spi-label">Active Classes</div></div>
            </div>
            <div class="summary-pill">
                <div class="spi-icon spi-records"><i class="bi bi-receipt"></i></div>
                <div><div class="spi-value"><?php echo $total_records; ?></div><div class="spi-label">Total Logs</div></div>
            </div>
        </div>

        <div class="table-toolbar">
            <div class="verified-badge"><i class="bi bi-shield-check"></i> Verified Payments</div>
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="extraSearch" class="search-input" placeholder="Quick-find student by name…">
            </div>
        </div>

        <div class="section-label">Payment History</div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="sms-table" id="extraTable">
                    <thead>
                        <tr>
                            <th style="width:44px; text-align:center;">#</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Amount Paid</th>
                            <th>Term</th>
                            <th>Date Paid</th>
                            <th style="width:60px; text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTableBody">
                    <?php if ($total_records > 0): 
                        foreach ($payments_data as $i => $p):
                            $pic = !empty($p['profile_pic']) ? $p['profile_pic'] : 'default_student.png';
                            $picPath = "../uploads/student_pics/" . $pic;
                            $initials = strtoupper(substr($p['first_name'],0,1) . substr($p['last_name'],0,1));
                    ?>
                        <tr class="payment-row">
                            <td style="text-align:center; font-family:monospace;"><?php echo $i + 1; ?></td>
                            <td>
                                <div class="student-cell">
                                    <div class="student-avatar">
                                        <?php if(file_exists($picPath) && $pic !== 'default_student.png'): ?>
                                            <img src="<?php echo $picPath; ?>" alt="Profile">
                                        <?php else: ?>
                                            <?php echo $initials; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="student-name-txt"><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></div>
                                </div>
                            </td>
                            <td><span class="class-badge"><i class="bi bi-easel-fill"></i> <?php echo htmlspecialchars($p['class_name']); ?></span></td>
                            <td><span class="amount-currency">GHS</span> <span class="amount-cell"><?php echo number_format($p['amount_paid'], 2); ?></span></td>
                            <td><span class="term-badge"><?php echo htmlspecialchars($p['term']); ?></span></td>
                            <td><div class="date-cell"><strong><?php echo date('d M Y', strtotime($p['payment_date'])); ?></strong><?php echo date('l', strtotime($p['payment_date'])); ?></div></td>
                            <td style="text-align:center;"><span class="cleared-tick"><i class="bi bi-check-lg"></i></span></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="7" class="empty-state"><i class="bi bi-cash-coin"></i><div class="empty-title">No records found</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_records > 0): ?>
            <div class="table-footer">
                <span><strong><?php echo $total_records; ?></strong> records for <strong><?php echo $unique_students; ?></strong> cleared students.</span>
                <span>Total collected: <span class="total-amount-footer">GHS <?php echo number_format($total_amount, 2); ?></span></span>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('extraSearch').addEventListener('keyup', function () {
    const filter = this.value.toLowerCase();
    document.querySelectorAll('.payment-row').forEach(row => {
        const name = row.querySelector('.student-name-txt')?.textContent.toLowerCase() || '';
        row.style.display = name.includes(filter) ? '' : 'none';
    });
});
</script>