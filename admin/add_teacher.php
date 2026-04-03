<?php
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
.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 8px;
    background: #fff;
    border: 1px solid var(--border);
    color: var(--text-mid);
    font-family: var(--font-main);
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
}
.btn-back:hover {
    border-color: var(--primary);
    color: var(--primary);
    background: var(--off-white);
}

/* Alerts */
.custom-alert {
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 24px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-family: var(--font-main);
    font-size: 14px;
    line-height: 1.5;
}
.alert-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}
.alert-error i {
    font-size: 18px;
    margin-top: -2px;
}
.alert-notice {
    background: #f1f5f9;
    border: 1px solid var(--border);
    color: var(--primary);
    align-items: center;
}
.alert-notice i {
    color: var(--primary-light);
    font-size: 20px;
}

/* Form Card */
.form-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 36px 40px;
    margin-bottom: 40px;
    max-width: 900px; /* Widened to accommodate two columns nicely */
}

/* Form Sections */
.section-title {
    font-family: var(--font-head);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--accent);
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
    font-family: var(--font-main);
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 8px;
    display: block;
}
.custom-input, 
.custom-select, 
.custom-textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 14px;
    color: var(--primary);
    background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    margin-bottom: 20px;
}
.custom-textarea {
    resize: vertical;
    min-height: 112px;
}
.custom-input:focus, 
.custom-select:focus, 
.custom-textarea:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
}
.custom-input::placeholder, 
.custom-textarea::placeholder {
    color: var(--text-light);
}
.input-help {
    font-size: 12.5px;
    color: var(--text-light);
    margin-top: -14px;
    margin-bottom: 20px;
    display: block;
}

/* Grid Layout for Form */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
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
    background: var(--accent);
    color: #fff;
    border: none;
    padding: 14px 32px;
    border-radius: 8px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 15px;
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
@media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; gap: 0; }
    .form-card { padding: 24px; }
}
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Register Teacher</h2>
        <a href="teachers.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Back to Teachers
        </a>
    </div>

    <?php if(isset($_GET['error'])): ?>
        <?php if($_GET['error'] == 'email_taken'): ?>
            <div class="custom-alert alert-error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>This email address is already registered in the system. Please use a different one.</div>
            </div>
        <?php elseif($_GET['error'] == 'profile_failed'): ?>
            <div class="custom-alert alert-error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>A database error occurred while saving the profile. Please try again.</div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="form-card">
            
        <form action="insert_teacher.php" method="POST">
            
            <div class="form-grid">
                
                <div class="form-col">
                    <div class="section-title">Basic Information</div>
                    
                    <label class="custom-label">Full Name</label>
                    <input type="text" name="name" placeholder="e.g. John Doe" class="custom-input" required>

                    <label class="custom-label">Email Address</label>
                    <input type="email" name="email" placeholder="j.doe@momsprep.edu.gh" class="custom-input" required>
                    <span class="input-help">This will be the teacher's login username.</span>

                    <label class="custom-label">Phone Number</label>
                    <input type="text" name="phone" placeholder="e.g. 024 123 4567" class="custom-input" required>

                    <label class="custom-label">Gender</label>
                    <select name="gender" class="custom-select" required>
                        <option value="" disabled selected>— Select Gender —</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <div class="form-col">
                    <div class="section-title">Qualifications & Residence</div>

                    <label class="custom-label">Highest Qualification</label>
                    <select name="qualification" class="custom-select" required>
                        <option value="" disabled selected>— Select Level —</option>
                        <option value="WASSCE">WASSCE</option>
                        <option value="Diploma">Diploma</option>
                        <option value="Degree">Bachelor's Degree</option>
                        <option value="Masters">Master's Degree</option>
                        <option value="PhD">PhD</option>
                        <option value="Other">Other Professional Cert</option>
                    </select>

                    <label class="custom-label">Residential Address</label>
                    <textarea name="address" placeholder="e.g. Hse No. 12, Adenta, Accra" class="custom-textarea" required></textarea>

                    <label class="custom-label">Employment Date</label>
                    <input type="date" name="hire_date" class="custom-input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

            </div>

            <div class="custom-alert alert-notice" style="margin-top: 10px;">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    <strong>Account Creation Notice:</strong><br>
                    Saving this form automatically creates a system login for this teacher. Their default password is <strong>Teacher123</strong>. They can change this upon their first login.
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="bi bi-person-check-fill"></i> Save Teacher
                </button>
            </div>

        </form>

    </div>
</div>