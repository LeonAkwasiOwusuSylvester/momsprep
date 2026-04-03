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

$msg      = "";
$msg_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $current_pass = $_POST['current_password'];
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (password_verify($current_pass, $user['password'])) {
        if ($new_pass === $confirm_pass) {
            if (strlen($new_pass) >= 8) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd    = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->bind_param("si", $hashed, $user_id);
                $msg      = $upd->execute() ? "Password updated successfully." : "Database error — please try again.";
                $msg_type = $upd->execute() ? "success" : "error";
            } else {
                $msg = "New password must be at least 8 characters."; $msg_type = "error";
            }
        } else {
            $msg = "New passwords do not match."; $msg_type = "error";
        }
    } else {
        $msg = "Your current password is incorrect."; $msg_type = "error";
    }
}

// Fetch user name for display
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$user_name = $user_data['name'] ?? 'User';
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
.role-dot { width:6px;height:6px;border-radius:50%;background:var(--accent);animation:pulse 2s ease infinite; }

/* ── Alerts ────────────────────────────────────────────── */
.sms-alert {
    display: flex; align-items: flex-start; gap: 13px;
    padding: 16px 20px; border-radius: 8px; margin-bottom: 24px;
    font-size: 14px; animation: shakeIn 0.4s ease;
}
.sms-alert i { font-size: 20px; flex-shrink: 0; }
.sms-alert strong { font-weight: 600; }
.alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
.alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }

/* ════════════════════════════════════════════════════════
   LAYOUT — icon panel left, form right
   ════════════════════════════════════════════════════════ */
.pw-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 24px; align-items: start; max-width: 860px;
    animation: fadeSlideUp 0.55s ease both;
}

/* ── Info panel ────────────────────────────────────────── */
.info-panel {
    background: var(--primary); border-radius: 12px; padding: 32px 24px;
    position: sticky; top: calc(var(--topbar-height, 62px) + 16px);
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.1);
}
/* Shield watermark */
.info-panel::before {
    content: '\F54E'; /* Bootstrap shield-lock icon */
    font-family: "bootstrap-icons";
    position: absolute; font-size: 160px; line-height: 1;
    color: rgba(255,255,255,0.03); bottom: -20px; right: -20px;
    pointer-events: none;
}
/* Crimson top bar */
.info-panel::after {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--accent), var(--accent-dark), var(--accent));
}

.info-panel-icon {
    width: 60px; height: 60px; border-radius: 12px;
    background: rgba(222, 51, 51, 0.15); border: 1.5px solid rgba(222, 51, 51, 0.3);
    display: flex; align-items: center; justify-content: center;
    color: var(--accent); font-size: 26px; margin-bottom: 20px;
    position: relative; z-index: 1;
}

.info-panel-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 700; color: #fff;
    margin-bottom: 8px; position: relative; z-index: 1;
}

.info-panel-sub {
    font-size: 13px; color: rgba(255,255,255,0.6); line-height: 1.6;
    margin-bottom: 24px; position: relative; z-index: 1;
}

.info-rule { list-style: none; position: relative; z-index: 1; margin: 0; padding: 0; }
.info-rule li {
    display: flex; align-items: flex-start; gap: 10px;
    font-size: 12.5px; color: rgba(255,255,255,0.5);
    padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.08);
    line-height: 1.4;
}
.info-rule li:last-child { border-bottom: none; padding-bottom: 0; }
.info-rule li i { font-size: 14px; color: var(--text-light); flex-shrink: 0; }
.info-rule li.rule-met { color: rgba(34, 197, 94, 0.9); }
.info-rule li.rule-met i { color: #22c55e; }

/* ── Form card ─────────────────────────────────────────── */
.form-card {
    background: var(--white); border-radius: 12px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); overflow: hidden;
}

.form-card-header {
    padding: 24px 28px 18px;
    border-bottom: 1px solid var(--border);
}
.form-card-title {
    font-family: var(--font-head);
    font-size: 18px; font-weight: 600; color: var(--primary);
}
.form-card-sub { font-size: 13px; color: var(--text-light); margin-top: 4px; }

.form-card-body { padding: 28px; }

/* Form groups */
.form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 24px; }
.form-group label {
    font-size: 11px; font-weight: 700; letter-spacing: 0.08em;
    text-transform: uppercase; color: var(--text-light);
}

/* Password input wrapper */
.pw-wrap { position: relative; }

.pw-input {
    width: 100%; padding: 12px 44px 12px 40px;
    border-radius: 8px; border: 1.5px solid var(--border);
    font-family: var(--font-main); font-size: 14px;
    color: var(--primary); background: var(--off-white);
    transition: border-color 0.2s, box-shadow 0.2s;
}
.pw-input:focus {
    outline: none; border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.05);
    background: var(--white);
}
.pw-input.input-ok    { border-color: #16a34a; } /* Green */
.pw-input.input-warn  { border-color: #d97706; } /* Amber */
.pw-input.input-error { border-color: #dc2626; } /* Red */

.pw-lead-icon {
    position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
    color: var(--text-light); font-size: 16px; pointer-events: none;
    transition: color 0.2s;
}

.pw-toggle {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; padding: 4px;
    color: var(--text-light); font-size: 18px; border-radius: 6px;
    transition: color 0.2s;
    display: flex; align-items: center;
}
.pw-toggle:hover  { color: var(--primary); background: rgba(15, 23, 42, 0.05); }
.pw-toggle:focus  { outline: none; color: var(--primary); }

/* ── Strength meter ────────────────────────────────────── */
.strength-wrap { margin-top: 10px; }

.strength-bars {
    display: flex; gap: 6px; margin-bottom: 6px;
}
.strength-bar {
    flex: 1; height: 4px; border-radius: 2px;
    background: var(--border); transition: background 0.3s ease;
}
/* strength levels (Semantic colors) */
.str-0 .strength-bar { background: var(--border); }
.str-1 .strength-bar:nth-child(1) { background: #dc2626; } /* Red */
.str-2 .strength-bar:nth-child(-n+2) { background: #d97706; } /* Amber */
.str-3 .strength-bar:nth-child(-n+3) { background: #0284c7; } /* Blue */
.str-4 .strength-bar { background: #16a34a; } /* Green */

.strength-label {
    font-size: 11.5px; font-weight: 700;
    letter-spacing: 0.05em; text-transform: uppercase;
}
.str-label-0 { color: var(--text-light); }
.str-label-1 { color: #dc2626; }
.str-label-2 { color: #d97706; }
.str-label-3 { color: #0284c7; }
.str-label-4 { color: #16a34a; }

/* ── Match indicator ───────────────────────────────────── */
.match-indicator {
    display: flex; align-items: center; gap: 8px;
    margin-top: 8px; font-size: 12.5px; font-weight: 600;
    min-height: 18px; transition: color 0.2s;
}
.match-indicator i { font-size: 14px; }
.match-ok    { color: #16a34a; }
.match-fail  { color: #dc2626; }
.match-empty { color: transparent; }

/* ── Divider ───────────────────────────────────────────── */
.form-divider { height:1px; background:var(--border); margin: 28px 0; }

/* ── Submit button ─────────────────────────────────────── */
.save-btn {
    display: flex; align-items: center; justify-content: center; gap: 10px;
    width: 100%; padding: 14px; border-radius: 8px;
    background: var(--accent); color: var(--white); border: none;
    font-family: var(--font-main); font-size: 15px; font-weight: 700;
    cursor: pointer; letter-spacing: 0.02em;
    box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
    transition: background 0.2s, transform 0.15s, opacity 0.2s, box-shadow 0.2s;
}
.save-btn:hover:not(:disabled) { background: var(--accent-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35); }
.save-btn:active:not(:disabled) { transform: translateY(0); }
.save-btn:disabled { opacity: 0.5; cursor: not-allowed; box-shadow: none; }
.save-btn i { font-size: 18px; }

/* ── Keyframes ─────────────────────────────────────────── */
@keyframes fadeSlideDown { from{opacity:0;transform:translateY(-14px)} to{opacity:1;transform:translateY(0)} }
@keyframes fadeSlideUp   { from{opacity:0;transform:translateY(16px)}  to{opacity:1;transform:translateY(0)} }
@keyframes shakeIn       { 0%{transform:translateX(-6px);opacity:0} 40%{transform:translateX(4px)} 70%{transform:translateX(-2px)} 100%{transform:translateX(0);opacity:1} }
@keyframes pulse         { 0%,100%{opacity:1} 50%{opacity:0.35} }

/* ── Responsive ────────────────────────────────────────── */
@media(max-width:780px) { .pw-layout{grid-template-columns:1fr;} .info-panel{position:static;} }
@media(max-width:900px) { .page-header{flex-direction:column;align-items:flex-start;gap:12px;} }
</style>

<div class="content main-content">

    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-breadcrumb">
                <i class="bi bi-house" style="font-size:14px;"></i>
                <span class="sep">/</span>
                <a href="<?php echo $role==='teacher' ? '../teacher/dashboard.php' : '../dashboard/dashboard.php'; ?>">Dashboard</a>
                <span class="sep">/</span>
                <span class="crumb-current">Change Password</span>
            </div>
        </div>
        <div class="topbar-right">
            <a href="#" class="tb-icon-btn" title="Notifications">
                <i class="bi bi-bell"></i><span class="tb-badge"></span>
            </a>
            <div class="tb-sep"></div>
            <div class="tb-user">
                <div class="tb-user-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="tb-user-info">
                    <div class="tb-user-name"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="tb-user-role"><?php echo ucfirst($role); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-wrapper">

        <div class="page-header">
            <div class="page-header-left">
                <h1>Change Password</h1>
                <p>Update your login credentials — choose a strong, unique password</p>
            </div>
            <div class="page-header-right">
                <div class="role-badge">
                    <div class="role-dot"></div>
                    <?php echo ucfirst($role); ?> Account
                </div>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
        <div class="sms-alert alert-<?php echo $msg_type; ?>">
            <i class="bi bi-<?php echo $msg_type === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill'; ?>"></i>
            <div>
                <strong><?php echo $msg_type === 'success' ? 'Success' : 'Error'; ?></strong>
                — <?php echo htmlspecialchars($msg); ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="pw-layout">

            <div class="info-panel">
                <div class="info-panel-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div class="info-panel-title">Password Rules</div>
                <div class="info-panel-sub">
                    Your new password must meet the following requirements to keep your account secure.
                </div>
                <ul class="info-rule" id="ruleList">
                    <li id="rule-length">
                        <i class="bi bi-dot"></i>
                        At least 8 characters long
                    </li>
                    <li id="rule-upper">
                        <i class="bi bi-dot"></i>
                        Contains an uppercase letter
                    </li>
                    <li id="rule-number">
                        <i class="bi bi-dot"></i>
                        Contains a number
                    </li>
                    <li id="rule-special">
                        <i class="bi bi-dot"></i>
                        Contains a special character
                    </li>
                </ul>
            </div>

            <div class="form-card">
                <div class="form-card-header">
                    <div class="form-card-title">Update Password</div>
                    <div class="form-card-sub">All fields are required</div>
                </div>
                <div class="form-card-body">
                    <form method="POST" id="pwForm" novalidate>

                        <div class="form-group">
                            <label for="cur_pw">Current Password</label>
                            <div class="pw-wrap">
                                <i class="bi bi-lock-fill pw-lead-icon"></i>
                                <input type="password" id="cur_pw" name="current_password"
                                       class="pw-input" placeholder="Enter your current password" required>
                                <button type="button" class="pw-toggle" onclick="togglePw('cur_pw', this)" aria-label="Toggle visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-divider"></div>

                        <div class="form-group">
                            <label for="new_pw">New Password</label>
                            <div class="pw-wrap">
                                <i class="bi bi-key-fill pw-lead-icon"></i>
                                <input type="password" id="new_pw" name="new_password"
                                       class="pw-input" placeholder="Create a strong password" required>
                                <button type="button" class="pw-toggle" onclick="togglePw('new_pw', this)" aria-label="Toggle visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>

                            <div class="strength-wrap" id="strengthWrap" style="display:none;">
                                <div class="strength-bars str-0" id="strengthBars">
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                </div>
                                <span class="strength-label str-label-0" id="strengthLabel">Enter a password</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="conf_pw">Confirm New Password</label>
                            <div class="pw-wrap">
                                <i class="bi bi-key-fill pw-lead-icon"></i>
                                <input type="password" id="conf_pw" name="confirm_password"
                                       class="pw-input" placeholder="Re-enter your new password" required>
                                <button type="button" class="pw-toggle" onclick="togglePw('conf_pw', this)" aria-label="Toggle visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>

                            <div class="match-indicator match-empty" id="matchIndicator">
                                <i class="bi bi-check-circle-fill"></i>
                                <span id="matchText">Passwords match</span>
                            </div>
                        </div>

                        <button type="submit" class="save-btn" id="submitBtn" disabled>
                            <i class="bi bi-shield-check"></i>
                            Update Password
                        </button>

                    </form>
                </div>
            </div>

        </div></div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ════════════════════════════════════════════════════════
   PASSWORD VISIBILITY TOGGLE
   ════════════════════════════════════════════════════════ */
function togglePw(inputId, btn) {
    const inp = document.getElementById(inputId);
    const ico = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}

/* ════════════════════════════════════════════════════════
   PASSWORD STRENGTH ENGINE
   ════════════════════════════════════════════════════════ */
const STRENGTH_LABELS = ['', 'Weak', 'Fair', 'Good', 'Strong'];

function getStrength(pw) {
    let score = 0;
    const rules = {
        length:  pw.length >= 8,
        upper:   /[A-Z]/.test(pw),
        number:  /[0-9]/.test(pw),
        special: /[^A-Za-z0-9]/.test(pw),
    };
    Object.values(rules).forEach(r => { if (r) score++; });
    return { score, rules };
}

function updateRuleList(rules) {
    const ruleMap = {
        'rule-length':  rules.length,
        'rule-upper':   rules.upper,
        'rule-number':  rules.number,
        'rule-special': rules.special,
    };
    Object.entries(ruleMap).forEach(([id, met]) => {
        const li = document.getElementById(id);
        if (!li) return;
        li.classList.toggle('rule-met', met);
        li.querySelector('i').className = met ? 'bi bi-check-circle-fill' : 'bi bi-dot';
    });
}

const newPw   = document.getElementById('new_pw');
const confPw  = document.getElementById('conf_pw');
const sbars   = document.getElementById('strengthBars');
const slabel  = document.getElementById('strengthLabel');
const swrap   = document.getElementById('strengthWrap');
const matchEl = document.getElementById('matchIndicator');
const matchTx = document.getElementById('matchText');
const submitB = document.getElementById('submitBtn');

function refreshUI() {
    const pw   = newPw.value;
    const conf = confPw.value;

    /* Strength */
    if (pw.length === 0) {
        swrap.style.display = 'none';
        newPw.className = 'pw-input';
    } else {
        swrap.style.display = 'block';
        const { score, rules } = getStrength(pw);
        sbars.className = 'strength-bars str-' + score;
        slabel.textContent = STRENGTH_LABELS[score];
        slabel.className   = 'strength-label str-label-' + score;
        updateRuleList(rules);
        newPw.className = 'pw-input ' + (score >= 3 ? 'input-ok' : score >= 2 ? 'input-warn' : 'input-error');
    }

    /* Match */
    if (conf.length === 0) {
        matchEl.className = 'match-indicator match-empty';
        confPw.className  = 'pw-input';
    } else if (pw === conf) {
        matchEl.className = 'match-indicator match-ok';
        matchTx.textContent = 'Passwords match';
        matchEl.querySelector('i').className = 'bi bi-check-circle-fill';
        confPw.className = 'pw-input input-ok';
    } else {
        matchEl.className = 'match-indicator match-fail';
        matchTx.textContent = 'Passwords do not match';
        matchEl.querySelector('i').className = 'bi bi-x-circle-fill';
        confPw.className = 'pw-input input-error';
    }

    /* Enable submit only when strong enough + matching */
    const { score: s } = getStrength(pw);
    const ok = pw.length >= 8 && pw === conf && s >= 2;
    submitB.disabled = !ok;
}

newPw.addEventListener('input',  refreshUI);
confPw.addEventListener('input', refreshUI);
</script>