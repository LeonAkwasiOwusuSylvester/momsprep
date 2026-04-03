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

if ($role === 'teacher') {
    include("../includes/teacher_sidebar.php");
} else {
    include("../includes/sidebar.php");
}

$success_msg = "";
$error_msg   = "";

// ── Handle form update ─────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_email   = trim($_POST['email']);
    $new_phone   = trim($_POST['phone'] ?? '');
    $new_address = trim($_POST['address'] ?? '');
    $old_email   = $_POST['old_email'];
    $profile_pic = $_POST['current_pic'];

    // Handle file upload
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir  = "../uploads/profile_pics/";
        $file_ext    = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
        $new_fname   = "user_" . $user_id . "_" . time() . "." . $file_ext;
        $target_file = $target_dir . $new_fname;
        $check       = getimagesize($_FILES["profile_image"]["tmp_name"]);

        if ($check !== false && $_FILES["profile_image"]["size"] < 2000000) {
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $profile_pic = $new_fname;
                $_SESSION['profile_pic'] = $profile_pic; // Update session so sidebar updates immediately
            }
        } else {
            $error_msg = "Invalid image or file size exceeds 2 MB.";
        }
    }

    if (empty($error_msg)) {
        $conn->begin_transaction();
        try {
            $upd = $conn->prepare("UPDATE users SET email = ?, profile_pic = ? WHERE id = ?");
            $upd->bind_param("ssi", $new_email, $profile_pic, $user_id);
            $upd->execute();

            if ($role === 'teacher') {
                // Update phone and address in the teachers table
                $upd2 = $conn->prepare("UPDATE teachers SET email = ?, phone = ?, address = ? WHERE email = ?");
                $upd2->bind_param("ssss", $new_email, $new_phone, $new_address, $old_email);
                $upd2->execute();
            }

            $conn->commit();
            $success_msg = "Profile updated successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "An error occurred while saving your profile. Please try again.";
        }
    }
}

// ── Fetch current data ─────────────────────────────────
$stmt = $conn->prepare("
    SELECT u.name, u.email, u.role, u.profile_pic, 
           t.phone, t.gender, t.qualification, t.address, t.hire_date
    FROM users u
    LEFT JOIN teachers t ON u.email = t.email
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user        = $stmt->get_result()->fetch_assoc();
$display_pic = !empty($user['profile_pic']) ? $user['profile_pic'] : 'default_avatar.png';

// Derive initials for avatar fallback
$name_parts = explode(' ', $user['name'] ?? 'User');
$initials   = strtoupper(substr($name_parts[0], 0, 1) . substr(end($name_parts), 0, 1));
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
.page-header-left h1 {
    font-family: var(--font-head);
    font-size: 28px; font-weight: 700;
    color: var(--primary); line-height: 1.1; margin-bottom: 6px;
    letter-spacing: -0.02em;
}
.page-header-left p { font-size: 13.5px; color: var(--text-light); }
.page-header-right { display: flex; align-items: center; gap: 10px; }

.role-badge {
    display: flex; align-items: center; gap: 8px;
    background: var(--accent-faint); border-radius: 8px; padding: 8px 16px;
    border: 1px solid rgba(222, 51, 51, 0.2);
    font-size: 12.5px; font-weight: 600; text-transform: uppercase;
    color: var(--accent-dark); letter-spacing: 0.05em;
}
.role-dot { width:6px; height:6px; border-radius:50%; background:var(--accent); animation:pulse 2s ease infinite; }

/* ── Section label ─────────────────────────────────────── */
.section-label {
    display: flex; align-items: center; gap: 10px;
    font-size: 12px; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 16px;
}
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }

/* ── Alert banners ─────────────────────────────────────── */
.sms-alert {
    display: flex; align-items: flex-start; gap: 13px;
    padding: 16px 20px; border-radius: 8px; margin-bottom: 24px;
    font-size: 14px; animation: fadeSlideUp 0.4s ease both;
}
.sms-alert i { font-size: 20px; flex-shrink: 0; }
.sms-alert strong { font-weight: 600; }
.alert-success-sms { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
.alert-error-sms   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }

/* ════════════════════════════════════════════════════════
   PROFILE LAYOUT — avatar card left, form right
   ════════════════════════════════════════════════════════ */
.profile-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 24px;
    align-items: start;
    animation: fadeSlideUp 0.55s ease both;
}

/* ── Avatar card ───────────────────────────────────────── */
.avatar-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--primary-light);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    padding: 32px 20px;
    display: flex; flex-direction: column; align-items: center;
    text-align: center; gap: 4px;
    position: sticky; top: calc(var(--topbar-height, 62px) + 16px);
}

/* Avatar circle */
.avatar-wrap { position: relative; display: inline-block; margin-bottom: 16px; }

.avatar-img {
    width: 110px; height: 110px; border-radius: 50%;
    object-fit: cover; border: 3px solid var(--border);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
}

.avatar-initials {
    width: 110px; height: 110px; border-radius: 50%;
    background: rgba(15, 23, 42, 0.05);
    border: 3px solid rgba(15, 23, 42, 0.1);
    display: flex; align-items: center; justify-content: center;
    font-family: var(--font-head);
    font-size: 36px; font-weight: 700; color: var(--primary);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
}

/* Camera upload trigger */
.avatar-upload-btn {
    position: absolute; bottom: 2px; right: 2px;
    width: 34px; height: 34px; border-radius: 50%;
    background: var(--accent); color: var(--white);
    border: 2.5px solid var(--white);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: 14px;
    transition: background 0.2s, transform 0.2s;
    box-shadow: 0 4px 10px rgba(222, 51, 51, 0.25);
}
.avatar-upload-btn:hover { background: var(--accent-dark); transform: scale(1.05); }

.avatar-name {
    font-family: var(--font-head);
    font-size: 20px; font-weight: 700; color: var(--primary);
    line-height: 1.2; margin-top: 4px;
}
.avatar-role {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 20px; margin-top: 8px;
    font-size: 11.5px; font-weight: 700; letter-spacing: 0.06em;
    text-transform: uppercase;
}
.role-teacher { background: #f1f5f9; color: var(--primary-light); border: 1px solid var(--border); }
.role-admin   { background: var(--accent-faint); color: var(--accent-dark); border: 1px solid rgba(222, 51, 51, 0.2); }

.avatar-hint {
    font-size: 11.5px; color: var(--text-light); line-height: 1.5;
    margin-top: 14px; padding-top: 16px; border-top: 1px solid var(--border);
    width: 100%;
}

/* ── Form card ─────────────────────────────────────────── */
.form-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    overflow: hidden;
}

.form-card-header {
    padding: 24px 28px 0;
    border-bottom: 1px solid var(--border);
    padding-bottom: 20px;
    display: flex; align-items: center; justify-content: space-between;
}
.form-card-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600; color: var(--primary);
}
.form-card-sub { font-size: 13px; color: var(--text-light); margin-top: 4px; }

.form-card-body { padding: 28px; }

/* Grid Layout for Form */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
}

/* Form groups */
.form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 20px; }

.form-group label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: var(--text-light);
}

/* Read-only display row (non-editable fields) */
.form-readonly {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 16px; border-radius: 8px;
    background: var(--off-white); border: 1.5px solid var(--border);
    font-size: 14px; color: var(--text-mid);
}
.form-readonly i { font-size: 16px; color: var(--text-light); flex-shrink: 0; }
.form-readonly-val { font-weight: 600; color: var(--primary); }

.sms-input, .sms-textarea {
    padding: 12px 16px; border-radius: 8px;
    border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    color: var(--primary); background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s; width: 100%;
}
.sms-textarea {
    resize: vertical; min-height: 100px;
}
.sms-input:focus, .sms-textarea:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: var(--white);
}

/* Input with icon */
.input-icon-wrap { position: relative; }
.input-icon-wrap .input-icon {
    position: absolute; left: 16px; top: 50%;
    transform: translateY(-50%);
    color: var(--text-light); font-size: 16px; pointer-events: none;
}
.input-icon-wrap .sms-input { padding-left: 44px; }

/* Divider */
.form-divider {
    height: 1px; background: var(--border); margin: 28px 0;
    grid-column: 1 / -1;
}

/* Submit button */
.save-btn {
    display: flex; align-items: center; justify-content: center; gap: 10px;
    width: auto; padding: 14px 32px; border-radius: 8px;
    background: var(--accent); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 15px; font-weight: 700;
    cursor: pointer; box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
    transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
    float: right;
}
.save-btn:hover { background: var(--accent-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35); }
.save-btn:active { transform: translateY(0); }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }

/* ── Responsive ────────────────────────────────────────── */
@media(max-width:900px)  { .page-header{flex-direction:column;align-items:flex-start;gap:12px;} }
@media(max-width:780px)  { 
    .profile-layout{grid-template-columns:1fr;} 
    .avatar-card{position:static;flex-direction:row;text-align:left;gap:20px;padding:24px;} 
    .avatar-card > *{flex-shrink:0;} .avatar-hint{display:none;}
    .form-grid { grid-template-columns: 1fr; gap: 0; }
    .form-divider { grid-column: 1 / -1; }
}
@media(max-width:480px)  { .avatar-card{flex-direction:column;text-align:center;} .save-btn { width: 100%; } }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="<?php echo $role === 'teacher' ? '../teacher/dashboard.php' : '../dashboard/dashboard.php'; ?>">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">My Profile</span>
            </div>
        </div>
        <div class="topbar-right">
            <a href="#" class="tb-icon-btn" title="Notifications">
                <i class="bi bi-bell"></i>
                <span class="tb-badge"></span>
            </a>
            <div class="tb-sep"></div>
            <div class="tb-user">
                <div class="tb-user-avatar">
                    <?php if (file_exists("../uploads/profile_pics/" . $display_pic) && $display_pic !== 'default_avatar.png'): ?>
                        <img src="../uploads/profile_pics/<?php echo htmlspecialchars($display_pic); ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>
                <div class="tb-user-info">
                    <div class="tb-user-name"><?php echo htmlspecialchars($user['name'] ?? 'User'); ?></div>
                    <div class="tb-user-role"><?php echo ucfirst($role); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="page-header">
            <div class="page-header-left">
                <h1>My Profile</h1>
                <p>View and update your account information</p>
            </div>
            <div class="page-header-right">
                <div class="role-badge">
                    <div class="role-dot"></div>
                    <?php echo ucfirst($role); ?> Account
                </div>
            </div>
        </div>

        <?php if (!empty($success_msg)): ?>
        <div class="sms-alert alert-success-sms">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Saved</strong> — <?php echo htmlspecialchars($success_msg); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
        <div class="sms-alert alert-error-sms">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div><strong>Error</strong> — <?php echo htmlspecialchars($error_msg); ?></div>
        </div>
        <?php endif; ?>

        <div class="section-label">Account Details</div>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="current_pic" value="<?php echo htmlspecialchars($display_pic); ?>">
            <input type="hidden" name="old_email"   value="<?php echo htmlspecialchars($user['email']); ?>">

            <div class="profile-layout">

                <div class="avatar-card">
                    <div class="avatar-wrap">
                        <?php
                        $pic_path = "../uploads/profile_pics/" . $display_pic;
                        if (file_exists($pic_path) && $display_pic !== 'default_avatar.png'):
                        ?>
                            <img src="<?php echo htmlspecialchars($pic_path); ?>"
                                 class="avatar-img" alt="Profile photo"
                                 onerror="this.style.display='none'; document.getElementById('avatarInitials').style.display='flex';">
                            <div id="avatarInitials" class="avatar-initials" style="display:none;"><?php echo $initials; ?></div>
                        <?php else: ?>
                            <div id="avatarInitials" class="avatar-initials"><?php echo $initials; ?></div>
                        <?php endif; ?>

                        <label for="file-upload" class="avatar-upload-btn" title="Change photo">
                            <i class="bi bi-camera-fill"></i>
                        </label>
                        <input id="file-upload" type="file" name="profile_image" hidden accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="avatar-name"><?php echo htmlspecialchars($user['name']); ?></div>

                    <span class="avatar-role <?php echo $role === 'teacher' ? 'role-teacher' : 'role-admin'; ?>">
                        <i class="bi <?php echo $role === 'teacher' ? 'bi-person-badge' : 'bi-shield-fill'; ?>"></i>
                        <?php echo ucfirst($role); ?>
                    </span>

                    <div class="avatar-hint">
                        Click the camera icon to upload a new photo.<br>
                        Max file size: <strong>2 MB</strong><br>
                        Accepted: JPG, PNG, WebP
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-header">
                        <div>
                            <div class="form-card-title">Profile Data</div>
                            <div class="form-card-sub">Update your contact details below</div>
                        </div>
                    </div>

                    <div class="form-card-body">
                        <div class="form-grid">

                            <div class="form-col">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <div class="form-readonly">
                                        <i class="bi bi-person-fill"></i>
                                        <span class="form-readonly-val"><?php echo htmlspecialchars($user['name']); ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Role</label>
                                    <div class="form-readonly">
                                        <i class="bi bi-shield-fill"></i>
                                        <span class="form-readonly-val"><?php echo ucfirst($user['role']); ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="email_inp">Email Address</label>
                                    <div class="input-icon-wrap">
                                        <i class="bi bi-envelope-fill input-icon"></i>
                                        <input type="email" id="email_inp" name="email" class="sms-input" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>

                                <?php if ($role === 'teacher'): ?>
                                <div class="form-group">
                                    <label for="phone_inp">Phone Number</label>
                                    <div class="input-icon-wrap">
                                        <i class="bi bi-telephone-fill input-icon"></i>
                                        <input type="text" id="phone_inp" name="phone" class="sms-input" placeholder="e.g. +233 20 000 0000" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <?php else: ?>
                                    <input type="hidden" name="phone" value="">
                                <?php endif; ?>
                            </div>

                            <?php if ($role === 'teacher'): ?>
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Gender</label>
                                    <div class="form-readonly">
                                        <i class="bi bi-gender-ambiguous"></i>
                                        <span class="form-readonly-val"><?php echo htmlspecialchars(ucfirst($user['gender'] ?? 'Not Specified')); ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Highest Qualification</label>
                                    <div class="form-readonly">
                                        <i class="bi bi-mortarboard-fill"></i>
                                        <span class="form-readonly-val"><?php echo htmlspecialchars($user['qualification'] ?? 'Not Listed'); ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Employment Date</label>
                                    <div class="form-readonly">
                                        <i class="bi bi-calendar-check-fill"></i>
                                        <span class="form-readonly-val"><?php echo !empty($user['hire_date']) ? date('d F Y', strtotime($user['hire_date'])) : 'N/A'; ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="address_inp">Residential Address</label>
                                    <textarea id="address_inp" name="address" class="sms-textarea" placeholder="Update your address..."><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="form-divider"></div>

                            <div style="grid-column: 1 / -1;">
                                <div id="uploadPreviewNote" style="display:none; font-size:13px; color:#166534; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 16px; margin-bottom:24px;">
                                    <i class="bi bi-image-fill me-2"></i>
                                    <span id="uploadFilename">New photo selected — will be saved on submit.</span>
                                </div>

                                <button type="submit" class="save-btn">
                                    <i class="bi bi-save2-fill"></i>
                                    Save Profile Changes
                                </button>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── Show upload filename preview on file select ─── */
document.getElementById('file-upload').addEventListener('change', function () {
    const note = document.getElementById('uploadPreviewNote');
    const span = document.getElementById('uploadFilename');
    if (this.files && this.files[0]) {
        span.textContent = 'New photo selected: "' + this.files[0].name + '" — will be saved on submit.';
        note.style.display = 'block';

        /* Live avatar preview */
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.querySelector('.avatar-img');
            const initDiv = document.getElementById('avatarInitials');
            if (img) {
                img.src = e.target.result;
                img.style.display = '';
                if (initDiv) initDiv.style.display = 'none';
            } else if (initDiv) {
                /* Replace initials div with a real img dynamically */
                const newImg = document.createElement('img');
                newImg.src = e.target.result;
                newImg.className = 'avatar-img';
                newImg.alt = 'Profile photo preview';
                initDiv.parentNode.insertBefore(newImg, initDiv);
                initDiv.style.display = 'none';
            }
        };
        reader.readAsDataURL(this.files[0]);
    } else {
        note.style.display = 'none';
    }
});
</script>