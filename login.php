<?php
session_start();

$error_message = '';
if (isset($_GET['error']) && $_GET['error'] == 'invalid') {
    $error_message = 'Invalid email or password. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Moms Preparatory SMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            /* Moms Prep Palette (Slate Navy & Crimson Red) */
            --primary:       #0f172a; 
            --primary-dark:  #020617; 
            --primary-light: #334155; 
            
            --accent:        #de3333; 
            --accent-dark:   #b91c1c; 
            --accent-faint:  rgba(222, 51, 51, 0.1);
            
            --white:         #ffffff;
            --off-white:     #f8fafc;
            --text-dark:     #0f172a;
            --text-mid:      #475569;
            --text-light:    #94a3b8;
            --border:        #e2e8f0;
            
            --error-bg:      #fef2f2;
            --error-text:    #b91c1c;
            --error-border:  #fecaca;
        }

        body {
            background-color: var(--off-white);
            display: flex;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: var(--text-dark);
            overflow: hidden;
        }

        h1, h2, h3, .font-heading {
            font-family: 'Poppins', sans-serif;
        }

        /* ── LEFT PANEL ─────────────────────────────── */
        .brand-panel {
            flex: 0 0 46%;
            background-color: var(--primary);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 52px 56px;
            position: relative;
            overflow: hidden;
        }

        /* decorative stars watermark */
        .brand-panel::before {
            content: '\F431'; /* bi-stars */
            font-family: "bootstrap-icons";
            position: absolute;
            font-size: 560px;
            line-height: 1;
            color: rgba(255,255,255,0.02);
            right: -100px;
            top: 50%;
            transform: translateY(-50%) rotate(15deg);
            pointer-events: none;
        }

        /* edge accent stripe */
        .brand-panel::after {
            content: '';
            position: absolute;
            width: 4px;
            height: 100%;
            top: 0;
            right: 0;
            background: linear-gradient(180deg, transparent 0%, var(--accent) 30%, var(--accent-dark) 60%, transparent 100%);
            opacity: 0.8;
        }

        .brand-top {
            display: flex;
            align-items: center;
            gap: 14px;
            animation: fadeSlideDown 0.7s ease both;
            position: relative;
            z-index: 2;
        }

        .crest {
            width: 52px;
            height: 52px;
            border: 2px solid var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: rgba(222, 51, 51, 0.1);
            color: var(--accent);
            font-size: 24px;
        }

        .brand-name {
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.8);
        }

        .brand-center {
            animation: fadeSlideUp 0.8s 0.15s ease both;
            position: relative;
            z-index: 2;
        }

        .brand-center h1 {
            font-size: 48px;
            font-weight: 700;
            line-height: 1.1;
            color: var(--white);
            margin-bottom: 16px;
        }

        .brand-center h1 span {
            color: var(--accent);
        }

        .divider-accent {
            width: 56px;
            height: 4px;
            border-radius: 2px;
            background: var(--accent);
            margin-bottom: 20px;
        }

        .brand-center p {
            font-size: 15px;
            font-weight: 400;
            line-height: 1.75;
            color: rgba(255,255,255,0.6);
            max-width: 320px;
        }

        .system-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 28px;
            padding: 9px 16px;
            border: 1px solid rgba(222, 51, 51, 0.3);
            border-radius: 6px;
            background: rgba(222, 51, 51, 0.08);
        }

        .system-badge span {
            font-size: 11.5px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--accent);
            font-weight: 600;
        }

        .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            animation: pulse 2s ease infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.35; }
        }

        .brand-footer {
            font-size: 12px;
            color: rgba(255,255,255,0.3);
            letter-spacing: 0.04em;
            animation: fadeSlideUp 0.8s 0.3s ease both;
            position: relative;
            z-index: 2;
        }

        /* ── RIGHT PANEL ─────────────────────────────── */
        .form-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
            background: var(--off-white);
        }

        .form-card {
            width: 100%;
            max-width: 400px;
            animation: fadeSlideUp 0.7s 0.1s ease both;
        }

        .form-header {
            margin-bottom: 32px;
        }

        .form-header h2 {
            font-size: 30px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
            letter-spacing: -0.02em;
        }

        .form-header p {
            font-size: 14.5px;
            color: var(--text-light);
            font-weight: 400;
        }

        /* Error Alert */
        .error-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13.5px;
            margin-bottom: 24px;
            animation: shakeIn 0.4s ease;
        }

        .error-alert svg {
            flex-shrink: 0;
            margin-top: 1px;
        }

        @keyframes shakeIn {
            0%   { transform: translateX(-6px); opacity: 0; }
            40%  { transform: translateX(4px); }
            70%  { transform: translateX(-2px); }
            100% { transform: translateX(0);   opacity: 1; }
        }

        /* Form Fields */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-mid);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            pointer-events: none;
            display: flex;
            align-items: center;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: var(--text-dark);
            background: var(--white);
            transition: border-color 0.2s, box-shadow 0.2s;
            appearance: none;
        }

        .form-group input::placeholder {
            color: #b0bac7;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-light);
            display: flex;
            align-items: center;
            padding: 4px;
            border-radius: 4px;
            transition: color 0.2s;
        }

        .toggle-password:hover  { color: var(--primary); }
        .toggle-password:focus  { outline: none; color: var(--primary); }

        /* Submit Button */
        .login-btn {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 14.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            cursor: pointer;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
            transition: background 0.25s, transform 0.15s, box-shadow 0.2s;
            box-shadow: 0 4px 14px rgba(222, 51, 51, 0.25);
        }

        .login-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent 60%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .login-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(222, 51, 51, 0.35);
        }

        .login-btn:hover::after { opacity: 1; }
        .login-btn:active       { transform: translateY(0); }

        .form-footer {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid var(--border);
            text-align: center;
        }

        .form-footer p {
            font-size: 12.5px;
            color: var(--text-light);
            line-height: 1.6;
        }

        .form-footer span {
            color: var(--primary);
            font-weight: 500;
        }

        /* Animations */
        @keyframes fadeSlideDown {
            from { opacity: 0; transform: translateY(-16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ───────────────────────────── */
        @media (max-width: 820px) {
            body { flex-direction: column; overflow: auto; }

            .brand-panel {
                flex: 0 0 auto;
                padding: 32px 28px 28px;
            }

            .brand-panel::before { display: none; }

            .brand-center h1 { font-size: 34px; }

            .form-panel { padding: 36px 24px; }
        }
    </style>
</head>
<body>

    <div class="brand-panel">
        <div class="brand-top">
            <div class="crest">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="brand-name">MAMMS Preparatory</div>
        </div>

        <div class="brand-center">
            <h1>School<br>Management<br><span>System</span></h1>
            <div class="divider-accent"></div>
            <p>A centralised platform for administrators, teachers, and staff to manage academic operations efficiently.</p>
            <div class="system-badge">
                <div class="dot"></div>
                <span>Secure Portal — Staff Access Only</span>
            </div>
        </div>

        <div class="brand-footer">
            &copy; <?php echo date('Y'); ?> MAMMS Preparatory &nbsp;·&nbsp; All rights reserved
        </div>
    </div>

    <div class="form-panel">
        <div class="form-card">
            <div class="form-header">
                <h2>Welcome back</h2>
                <p>Sign in to your account to continue</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="error-alert">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="auth/login_process.php" method="POST">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </span>
                        <input type="email" id="email" name="email"
                               placeholder="your@email.com" required autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input type="password" id="password" name="password"
                               placeholder="Enter your password" required autocomplete="current-password"
                               style="padding-right: 44px;">
                        <button type="button" id="togglePassword" class="toggle-password" aria-label="Toggle password visibility">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">Sign In</button>
            </form>

            <div class="form-footer">
                <p>Having trouble signing in? Contact the <span>System Administrator</span><br>for assistance with your account credentials.</p>
            </div>
        </div>
    </div>

    <script>
        const toggle   = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');

        const eyeOpen = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>`;

        const eyeOff = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94
                     M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19
                     m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
            <line x1="1" y1="1" x2="23" y2="23"/>
        </svg>`;

        toggle.addEventListener('click', function () {
            const isPassword = passInput.type === 'password';
            passInput.type     = isPassword ? 'text' : 'password';
            toggle.innerHTML   = isPassword ? eyeOff : eyeOpen;
        });
    </script>
</body>
</html>