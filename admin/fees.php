<?php
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");

// 1. Fetch fee data including profile_pic and class_name
$fees = $conn->query("
    SELECT f.id, s.first_name, s.last_name, s.profile_pic, c.class_name,
           f.amount, f.payment_status, f.payment_date 
    FROM fees f
    JOIN students s ON f.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY f.payment_date DESC
");

// 2. Calculate summaries
$total_fees_result = $conn->query("SELECT SUM(amount) as total FROM fees")->fetch_assoc();
$total_fees = $total_fees_result['total'] ? $total_fees_result['total'] : 0;

$total_paid_result = $conn->query("SELECT SUM(amount) as total FROM fees WHERE payment_status = 'Paid'")->fetch_assoc();
$total_paid = $total_paid_result['total'] ? $total_paid_result['total'] : 0;

$total_pending_result = $conn->query("SELECT SUM(amount) as total FROM fees WHERE payment_status = 'Pending'")->fetch_assoc();
$total_pending = $total_pending_result['total'] ? $total_pending_result['total'] : 0;
?>

<style>
/* Moms Prep Professional Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap');

:root {
    --primary:       #0f172a; 
    --primary-dark:  #020617;
    --primary-light: #334155; 
    --accent:        #de3333; 
    --accent-dark:   #b91c1c; 
    --off-white:     #f8fafc;
    --border:        #e2e8f0;
    --text-mid:      #475569;
    --text-light:    #94a3b8;
    --font-head:     'Poppins', sans-serif;
    --font-main:     'Inter', sans-serif;

    --status-paid:    #16a34a; 
    --status-pending: #d97706; 
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 28px;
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
.btn-add {
    background: var(--accent);
    color: #fff;
    font-family: var(--font-main);
    font-size: 14px;
    font-weight: 600;
    padding: 12px 24px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(222, 51, 51, 0.2);
}
.btn-add:hover {
    background: var(--accent-dark);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(222, 51, 51, 0.35);
}

/* Stat Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 28px;
}
.stat-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 24px 28px;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
}
.stat-billed::before { background: var(--primary); }
.stat-collected::before { background: var(--status-paid); }
.stat-pending::before { background: var(--status-pending); }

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

/* Data Card */
.data-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: hidden;
}
.section-title {
    font-family: var(--font-head);
    font-size: 15px;
    font-weight: 600;
    color: var(--primary);
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    margin: 0;
    background: rgba(15, 23, 42, 0.01);
}

/* Custom Table */
.table-wrapper { overflow-x: auto; }
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-family: var(--font-main);
}
.custom-table th {
    padding: 16px 24px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--text-light);
    border-bottom: 2px solid var(--border);
    background: rgba(15, 23, 42, 0.01);
}
.custom-table td {
    padding: 16px 24px;
    font-size: 14px;
    color: var(--text-mid);
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.custom-table tbody tr:hover { background: var(--off-white); }

/* Student Avatar Cell */
.student-cell { display: flex; align-items: center; gap: 12px; }
.student-avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: rgba(15, 23, 42, 0.05); border: 1.5px solid rgba(15, 23, 42, 0.1);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700; color: var(--primary); flex-shrink: 0;
    overflow: hidden;
}
.student-avatar img { width: 100%; height: 100%; object-fit: cover; }
.student-name-txt { font-weight: 600; color: var(--primary); font-size: 14px; line-height: 1.3; }
.student-class-txt { font-size: 12px; color: var(--text-light); }

.amount-text { font-family: var(--font-head); font-size: 17px; font-weight: 700; color: var(--primary); }

.status-badge {
    padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600;
    display: inline-block; letter-spacing: 0.04em;
}
.badge-paid { background: #f0fdf4; color: var(--status-paid); border: 1px solid #bbf7d0; }
.badge-pending { background: #fffbeb; color: var(--status-pending); border: 1px solid #fde68a; }

.btn-edit {
    display: inline-flex; align-items: center; gap: 6px;
    background: #f1f5f9; color: var(--primary-light);
    padding: 8px 14px; border-radius: 8px; font-size: 13px;
    font-weight: 600; text-decoration: none; transition: all 0.2s;
}
.btn-edit:hover { background: var(--primary); color: #fff; }

@media (max-width: 900px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<div class="content main-content">

    <div class="page-header">
        <div>
            <h2 class="page-title">Fees Overview</h2>
            <div class="page-subtitle">Moms Preparatory Fee Management</div>
        </div>
        <a href="add_fee.php" class="btn-add">
            <i class="bi bi-plus-circle"></i> Record Payment
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-billed">
            <div class="stat-label">Total Fees Billed</div>
            <div class="stat-value">$<?php echo number_format($total_fees, 2); ?></div>
        </div>
        <div class="stat-card stat-collected">
            <div class="stat-label">Total Collected</div>
            <div class="stat-value">$<?php echo number_format($total_paid, 2); ?></div>
        </div>
        <div class="stat-card stat-pending">
            <div class="stat-label">Pending Collections</div>
            <div class="stat-value">$<?php echo number_format($total_pending, 2); ?></div>
        </div>
    </div>

    <div class="data-card">
        <h5 class="section-title">Recent Transactions</h5>

        <div class="table-wrapper">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Receipt ID</th>
                        <th>Student & Class</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    if ($fees && $fees->num_rows > 0) {
                        while($row = $fees->fetch_assoc()){
                            $pic = !empty($row['profile_pic']) ? $row['profile_pic'] : 'default_student.png';
                            $picPath = "../uploads/student_pics/" . $pic;
                            $initials = strtoupper(substr($row['first_name'],0,1) . substr($row['last_name'],0,1));
                            $fullName = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
                            $className = htmlspecialchars($row['class_name'] ?? 'Unassigned');

                            echo "<tr>";
                            echo "<td><span class='id-text'>#" . htmlspecialchars($row['id']) . "</span></td>";
                            
                            // Avatar + Name + Class Cell
                            echo "<td>
                                    <div class='student-cell'>
                                        <div class='student-avatar'>";
                                            if(file_exists($picPath) && $pic !== 'default_student.png') {
                                                echo "<img src='{$picPath}' alt='Profile'>";
                                            } else {
                                                echo $initials;
                                            }
                            echo "      </div>
                                        <div>
                                            <div class='student-name-txt'>{$fullName}</div>
                                            <div class='student-class-txt'>{$className}</div>
                                        </div>
                                    </div>
                                  </td>";

                            echo "<td class='amount-text'>$" . number_format($row['amount'], 2) . "</td>";
                            echo "<td>" . (!empty($row['payment_date']) ? date('M d, Y', strtotime($row['payment_date'])) : "<span class='text-muted'>N/A</span>") . "</td>";
                            
                            $statusClass = ($row['payment_status'] == 'Paid') ? 'badge-paid' : (($row['payment_status'] == 'Pending') ? 'badge-pending' : 'badge-default');
                            echo "<td><span class='status-badge {$statusClass}'>" . htmlspecialchars($row['payment_status']) . "</span></td>";
                            
                            echo "<td class='text-end'>";
                            echo "<a href='edit_fee.php?id=" . $row['id'] . "' class='btn-edit'><i class='bi bi-pencil-fill'></i> Update</a>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' class='empty-state'><i class='bi bi-inbox'></i>No fee records found.</td></tr>";
                    }
                    ?>

                </tbody>
            </table>
        </div>
    </div>
</div>