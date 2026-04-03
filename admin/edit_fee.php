<?php
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");

// Get the fee ID from the URL
$id = $_GET['id'] ?? null;

// If no ID is found, send them back to the fees page
if (!$id) {
    header("Location: fees.php");
    exit();
}

// Fetch the current fee data
$stmt = $conn->prepare("SELECT * FROM fees WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$fee = $stmt->get_result()->fetch_assoc();

// If the fee record doesn't exist, send them back
if (!$fee) {
    header("Location: fees.php");
    exit();
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Cormorant+Garamond:wght@700&display=swap');

:root {
    --navy: #0f1f3d;
    --navy-light: #1e3a6e;
    --gold: #c9a257;
    --gold-light: #e0bc7a;
    --off-white: #f7f5f0;
    --border: #dde3ec;
    --text-mid: #4a5568;
    --text-light: #8a96a8;
    --font-admin: 'Inter', sans-serif;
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
    font-family: 'Cormorant Garamond', serif;
    font-size: 32px;
    font-weight: 700;
    color: var(--navy);
    margin: 0;
}
.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 8px;
    background: #fff;
    border: 1px solid var(--border);
    color: var(--text-mid);
    font-family: var(--font-admin);
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-back:hover {
    border-color: var(--navy);
    color: var(--navy);
    background: var(--off-white);
}

/* Form Card */
.form-card {
    background: #fff;
    border-radius: 10px;
    border: 1px solid var(--border);
    box-shadow: 0 2px 10px rgba(15,31,61,0.04);
    padding: 36px 40px;
    margin-bottom: 40px;
    max-width: 800px;
}

/* Form Sections */
.section-title {
    font-family: var(--font-admin);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--gold);
    margin: 0 0 20px;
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
    font-family: var(--font-admin);
    font-size: 13px;
    font-weight: 600;
    color: var(--navy);
    margin-bottom: 8px;
    display: block;
}
.custom-input, 
.custom-select {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-admin);
    font-size: 14px;
    color: var(--navy);
    background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.custom-input:focus, 
.custom-select:focus {
    outline: none;
    border-color: var(--navy-light);
    box-shadow: 0 0 0 3px rgba(30,58,110,0.07);
    background: #fff;
}

/* Currency Input Wrapper */
.currency-input {
    position: relative;
}
.currency-input::before {
    content: '$';
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-family: var(--font-admin);
    font-weight: 600;
    color: var(--text-light);
    z-index: 1;
}
.currency-input .custom-input {
    padding-left: 30px;
}

/* Action Button */
.form-actions {
    margin-top: 32px;
    padding-top: 24px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
}
.btn-save {
    background: var(--navy);
    color: #fff;
    border: none;
    padding: 12px 32px;
    border-radius: 8px;
    font-family: var(--font-admin);
    font-weight: 600;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}
.btn-save:hover {
    background: var(--navy-light);
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(15,31,61,0.15);
}
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Edit Payment</h2>
        <a href="fees.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Back to Fees
        </a>
    </div>

    <div class="form-card">
            
        <form action="update_fee.php" method="POST">
            
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($fee['id']); ?>">
            
            <div class="section-title">Update Payment Details</div>
            
            <div class="row mb-4">
                <div class="col-12">
                    <label class="custom-label">Student</label>
                    <select name="student_id" class="custom-select" required>
                        <option value="" disabled>— Select a student —</option>
                        <?php
                        // Fetch all students and select the one attached to this fee
                        $students = $conn->query("SELECT id, first_name, last_name FROM students ORDER BY first_name ASC");
                        if ($students && $students->num_rows > 0) {
                            while($row = $students->fetch_assoc()){
                                $selected = ($row['id'] == $fee['student_id']) ? "selected" : "";
                                echo "<option value='".$row['id']."' ".$selected.">".htmlspecialchars($row['first_name']." ".$row['last_name'])."</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 mb-3 mb-md-0">
                    <label class="custom-label">Amount</label>
                    <div class="currency-input">
                        <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($fee['amount']); ?>" class="custom-input" required>
                    </div>
                </div>
                
                <div class="col-md-4 mb-3 mb-md-0">
                    <label class="custom-label">Payment Status</label>
                    <select name="payment_status" class="custom-select" required>
                        <option value="Paid" <?php echo ($fee['payment_status'] == 'Paid') ? 'selected' : ''; ?>>Paid</option>
                        <option value="Pending" <?php echo ($fee['payment_status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="custom-label">Date</label>
                    <input type="date" name="payment_date" value="<?php echo htmlspecialchars($fee['payment_date']); ?>" class="custom-input" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="bi bi-arrow-repeat"></i> Update Payment
                </button>
            </div>

        </form>

    </div>
</div>