<?php
include("../includes/header.php");
include("../includes/sidebar.php");
require_once("../config/db.php");

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    echo "<div class='content main-content'><div class='p-5'><h4>Student not found.</h4><a href='students.php'>Go back</a></div></div>";
    exit;
}

// Determine existing photo path
$photo = !empty($student['profile_pic']) ? $student['profile_pic'] : 'default_student.png';
$photoPath = "../uploads/student_pics/" . $photo;
$hasPhoto = (file_exists($photoPath) && $photo !== 'default_student.png');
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
}

/* Form Sections */
.section-title {
    font-family: var(--font-head);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--accent);
    margin: 36px 0 20px;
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
.section-title:first-of-type {
    margin-top: 0;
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
}
.custom-input:focus, 
.custom-select:focus, 
.custom-textarea:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: #fff;
}

/* Photo Upload Styles */
.photo-upload-container {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 24px;
    background: var(--off-white);
    border: 2px dashed var(--border);
    border-radius: 12px;
    transition: border-color 0.2s;
}
.photo-upload-container:hover {
    border-color: var(--accent);
}
.photo-preview-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 3px solid #fff;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    flex-shrink: 0;
}
.photo-preview-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.photo-preview-circle i {
    font-size: 44px;
    color: var(--text-light);
}

/* Action Button */
.form-actions {
    margin-top: 40px;
    padding-top: 24px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
}
.btn-save {
    background: var(--accent);
    color: #fff;
    border: none;
    padding: 14px 36px;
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
        <h2 class="page-title">Edit Student Record</h2>
        <a href="students.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Back to Directory
        </a>
    </div>

    <div class="form-card">
            
        <form action="update_student.php" method="POST" enctype="multipart/form-data">
            
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($student['id']); ?>">
            <input type="hidden" name="existing_pic" value="<?php echo htmlspecialchars($student['profile_pic'] ?? ''); ?>">

            <div class="section-title">Academic Information</div>
            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="custom-label">Student ID</label>
                    <input type="text" name="student_id" value="<?php echo htmlspecialchars($student['student_id'] ?? ''); ?>" class="custom-input" required>
                </div>
                <div class="col-md-6">
                    <label class="custom-label">Assigned Class</label>
                    <select name="class_id" class="custom-select" required>
                        <option value="" disabled>— Select Class —</option>
                        <?php
                        $classes = $conn->query("SELECT * FROM classes ORDER BY class_name ASC");
                        while($row = $classes->fetch_assoc()){
                            $selected = ($student['class_id'] == $row['id']) ? 'selected' : '';
                            echo "<option value='".$row['id']."' ".$selected.">".htmlspecialchars($row['class_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="section-title">Student Photograph</div>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="photo-upload-container">
                        <div class="photo-preview-circle" id="previewContainer">
                            <?php if ($hasPhoto): ?>
                                <i class="bi bi-person-fill d-none" id="placeholderIcon"></i>
                                <img src="<?php echo $photoPath; ?>" id="studentPhotoPreview">
                            <?php else: ?>
                                <i class="bi bi-person-fill" id="placeholderIcon"></i>
                                <img id="studentPhotoPreview" class="d-none">
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="custom-label">Update Profile Picture</label>
                            <input type="file" name="student_image" accept="image/*" class="form-control form-control-sm" onchange="previewStudentImage(event)">
                            <small class="text-muted d-block mt-2">Accepted formats: JPG, PNG. Leave blank to keep existing photo.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-title">Personal Details</div>
            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="custom-label">First Name</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($student['first_name'] ?? ''); ?>" class="custom-input" required>
                </div>
                <div class="col-md-6">
                    <label class="custom-label">Last Name</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>" class="custom-input" required>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="custom-label">Gender</label>
                    <select name="gender" class="custom-select" required>
                        <option value="" disabled>— Select Gender —</option>
                        <option value="Male" <?php echo (($student['gender'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo (($student['gender'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo (($student['gender'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="custom-label">Date of Birth</label>
                    <input type="date" name="dob" value="<?php echo htmlspecialchars($student['date_of_birth'] ?? ''); ?>" class="custom-input" required>
                </div>
            </div>

            <div class="section-title">Contact Information</div>
            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="custom-label">Parent or Guardian Name</label>
                    <input type="text" name="parent_name" value="<?php echo htmlspecialchars($student['parent_name'] ?? ''); ?>" class="custom-input" required>
                </div>
                <div class="col-md-6">
                    <label class="custom-label">Contact Phone</label>
                    <input type="text" name="parent_phone" value="<?php echo htmlspecialchars($student['parent_phone'] ?? ''); ?>" class="custom-input" required>
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-12">
                    <label class="custom-label">Home Address</label>
                    <textarea name="address" class="custom-textarea" rows="3" required><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="bi bi-arrow-repeat"></i> Update Student Record
                </button>
            </div>

        </form>

    </div>
</div>

<script>
function previewStudentImage(event) {
    const reader = new FileReader();
    reader.onload = function(){
        const output = document.getElementById('studentPhotoPreview');
        const icon = document.getElementById('placeholderIcon');
        output.src = reader.result;
        output.classList.remove('d-none');
        output.style.display = 'block';
        if(icon) {
            icon.classList.add('d-none');
        }
    };
    if(event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
    }
}
</script>