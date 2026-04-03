<?php
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");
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

/* Form Card */
.form-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 36px 40px;
    margin-bottom: 40px;
    max-width: 800px;
}

/* Form Sections */
.section-title {
    font-family: var(--font-head);
    font-size: 12px;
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
}
.custom-select:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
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
</style>

<div class="content main-content">

    <div class="page-header">
        <h2 class="page-title">Assign Teacher</h2>
        <a href="teachers.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Back to Teachers
        </a>
    </div>

    <div class="form-card">
            
        <form action="insert_assignment.php" method="POST">
            
            <div class="section-title">Class & Subject Assignment</div>
            
            <div class="row mb-4">
                <div class="col-12">
                    <label class="custom-label">Select Teacher</label>
                    <select name="teacher_id" class="custom-select" required>
                        <option value="" disabled selected>— Choose a teacher —</option>
                        <?php
                        $teachers = $conn->query("SELECT id, name FROM teachers ORDER BY name ASC");
                        while($row = $teachers->fetch_assoc()){
                            echo "<option value='".$row['id']."'>".htmlspecialchars($row['name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="custom-label">Select Class</label>
                    <select name="class_id" class="custom-select" required>
                        <option value="" disabled selected>— Choose a class —</option>
                        <?php
                        $classes = $conn->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");
                        while($row = $classes->fetch_assoc()){
                            echo "<option value='".$row['id']."'>".htmlspecialchars($row['class_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="custom-label">Select Subject</label>
                    <select name="subject_id" class="custom-select" required>
                        <option value="" disabled selected>— Choose a subject —</option>
                        <?php
                        $subjects = $conn->query("SELECT id, subject_name FROM subjects ORDER BY subject_name ASC");
                        while($row = $subjects->fetch_assoc()){
                            echo "<option value='".$row['id']."'>".htmlspecialchars($row['subject_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="bi bi-link-45deg"></i> Assign Teacher
                </button>
            </div>

        </form>

    </div>
</div>