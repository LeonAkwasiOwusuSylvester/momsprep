<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moms Preparatory — Excellence in Education</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
    /* ════════════════════════════════════════════════════
       DESIGN TOKENS - Moms Prep (Slate Navy & Crimson Red)
       ════════════════════════════════════════════════════ */
    :root {
        --primary:       #0f172a; /* Deep Slate Navy */
        --primary-dark:  #020617; /* Darker Slate */
        --primary-light: #334155; /* Lighter Slate */
        
        --accent:        #de3333; /* Professional Crimson Red */
        --accent-dark:   #b91c1c; /* Deep Crimson */
        --accent-faint:  rgba(222, 51, 51, 0.08);
        
        --white:         #ffffff;
        --off-white:     #f8fafc; /* Crisp cool off-white */
        --border:        #e2e8f0;
        --text-dark:     #0f172a;
        --text-mid:      #475569;
        --text-light:    #94a3b8;
    }

    /* ════════════════════════════════════════════════════
       BASE
       ════════════════════════════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }

    body {
        font-family: 'Inter', sans-serif;
        background: var(--off-white);
        color: var(--text-dark);
        overflow-x: hidden;
        -webkit-font-smoothing: antialiased;
    }

    h1, h2, h3, h4, h5, h6, .font-heading {
        font-family: 'Poppins', sans-serif;
    }

    /* ════════════════════════════════════════════════════
       NAVBAR
       ════════════════════════════════════════════════════ */
    .navbar {
        position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 48px;
        height: 76px;
        background: rgba(15, 23, 42, 0.96); /* Slate Navy bg */
        backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        transition: box-shadow 0.3s;
    }
    .navbar.scrolled { box-shadow: 0 4px 24px rgba(0,0,0,0.25); }

    .nav-brand {
        display: flex; align-items: center; gap: 12px; text-decoration: none;
    }
    .nav-crest {
        width: 42px; height: 42px; border-radius: 50%;
        border: 2px solid rgba(222, 51, 51, 0.6);
        background: rgba(222, 51, 51, 0.1);
        display: flex; align-items: center; justify-content: center;
        color: var(--accent); font-size: 18px; flex-shrink: 0;
    }
    .nav-brand-text { line-height: 1.15; }
    .nav-brand-name {
        font-family: 'Poppins', sans-serif;
        font-size: 18px; font-weight: 700; color: #fff; display: block;
        letter-spacing: 0.5px;
    }
    .nav-brand-sub {
        font-size: 9.5px; font-weight: 500; letter-spacing: 0.15em;
        text-transform: uppercase; color: var(--accent); opacity: 0.9;
    }

    .nav-links {
        display: flex; align-items: center; gap: 32px; list-style: none;
    }
    .nav-links a {
        font-size: 13.5px; font-weight: 500; color: rgba(255,255,255,0.7);
        text-decoration: none; letter-spacing: 0.03em;
        transition: color 0.2s;
        position: relative;
    }
    .nav-links a::after {
        content: ''; position: absolute; bottom: -4px; left: 0; right: 0;
        height: 2px; background: var(--accent);
        transform: scaleX(0); transition: transform 0.2s;
        transform-origin: left;
    }
    .nav-links a:hover, .nav-links a.active { color: #fff; }
    .nav-links a:hover::after, .nav-links a.active::after { transform: scaleX(1); }

    .nav-login-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 22px; border-radius: 8px;
        background: var(--accent); color: var(--white);
        font-family: 'Inter', sans-serif;
        font-size: 13.5px; font-weight: 600; text-decoration: none;
        transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        box-shadow: 0 3px 12px rgba(222, 51, 51, 0.25);
        letter-spacing: 0.02em;
    }
    .nav-login-btn:hover {
        background: var(--accent-dark); transform: translateY(-1px);
        box-shadow: 0 5px 18px rgba(222, 51, 51, 0.4);
    }

    /* Hamburger */
    .nav-hamburger {
        display: none; flex-direction: column; gap: 5px;
        background: none; border: none; cursor: pointer; padding: 4px;
    }
    .nav-hamburger span {
        display: block; width: 24px; height: 2px;
        background: rgba(255,255,255,0.8); border-radius: 2px;
        transition: all 0.25s;
    }

    /* Mobile menu */
    .nav-mobile {
        display: none; position: fixed;
        top: 76px; left: 0; right: 0;
        background: var(--primary);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        padding: 20px 28px 24px;
        z-index: 999;
    }
    .nav-mobile.open { display: block; }
    .nav-mobile ul { list-style: none; }
    .nav-mobile ul li { padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.08); }
    .nav-mobile ul li:last-child { border-bottom: none; }
    .nav-mobile ul a { color: rgba(255,255,255,0.8); text-decoration: none; font-size: 15px; font-weight: 500; }
    .nav-mobile .mob-login {
        display: block; margin-top: 20px; text-align: center;
        background: var(--accent); color: var(--white); padding: 12px;
        border-radius: 8px; font-weight: 600; font-size: 15px; text-decoration: none;
    }

    /* ════════════════════════════════════════════════════
       HERO
       ════════════════════════════════════════════════════ */
    .hero {
        min-height: 100vh;
        background: var(--primary);
        display: flex; align-items: center;
        position: relative; overflow: hidden;
        padding-top: 76px;
    }

    /* Decorative background icon */
    .hero-bg-icon {
        position: absolute; font-size: 550px; line-height: 1;
        color: rgba(255,255,255,0.015);
        right: -80px; top: 50%; transform: translateY(-50%) rotate(15deg);
        pointer-events: none; user-select: none;
    }

    /* Radial glow */
    .hero::before {
        content: '';
        position: absolute; width: 600px; height: 600px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(222, 51, 51, 0.08) 0%, transparent 70%);
        top: 40%; left: 50%; transform: translate(-50%,-50%);
        pointer-events: none;
    }

    /* Bottom accent edge */
    .hero::after {
        content: '';
        position: absolute; bottom: 0; left: 0; right: 0; height: 4px;
        background: linear-gradient(90deg, transparent, var(--accent), var(--accent-dark), var(--accent), transparent);
    }

    /* Vertical accent line */
    .hero-accent-line {
        position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        background: linear-gradient(180deg, transparent, var(--primary-light) 30%, var(--accent) 60%, transparent);
        opacity: 0.6;
    }

    .hero-inner {
        max-width: 1150px; margin: 0 auto; padding: 80px 48px;
        position: relative; z-index: 1;
        display: grid; grid-template-columns: 1fr 340px; gap: 60px;
        align-items: center;
    }

    .hero-tag {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 6px 16px; border-radius: 20px;
        background: rgba(222, 51, 51, 0.1); border: 1px solid rgba(222, 51, 51, 0.3);
        font-size: 11px; font-weight: 600; letter-spacing: 0.12em;
        text-transform: uppercase; color: var(--accent);
        margin-bottom: 24px;
        animation: fadeSlideUp 0.7s ease both;
    }
    .hero-tag-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); animation: pulse 2s infinite; }

    .hero-title {
        font-family: 'Poppins', sans-serif;
        font-size: clamp(38px, 4.5vw, 62px); font-weight: 700;
        color: var(--white); line-height: 1.1; margin-bottom: 20px;
        animation: fadeSlideUp 0.7s 0.1s ease both;
    }
    .hero-title span { color: var(--accent); }
    .hero-title em  { font-style: italic; font-weight: 500; color: var(--text-light); }

    .hero-sub {
        font-size: 16px; font-weight: 300; line-height: 1.8;
        color: rgba(255,255,255,0.65); max-width: 480px;
        margin-bottom: 36px;
        animation: fadeSlideUp 0.7s 0.2s ease both;
    }

    .hero-actions {
        display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        animation: fadeSlideUp 0.7s 0.3s ease both;
    }

    .hero-btn-primary {
        display: inline-flex; align-items: center; gap: 9px;
        padding: 15px 30px; border-radius: 8px;
        background: var(--accent); color: var(--white);
        font-size: 14.5px; font-weight: 600; text-decoration: none;
        transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        box-shadow: 0 4px 18px rgba(222, 51, 51, 0.25);
        letter-spacing: 0.02em;
    }
    .hero-btn-primary:hover {
        background: var(--accent-dark); color: var(--white);
        transform: translateY(-2px); box-shadow: 0 8px 28px rgba(222, 51, 51, 0.4);
    }

    .hero-btn-ghost {
        display: inline-flex; align-items: center; gap: 9px;
        padding: 14px 28px; border-radius: 8px;
        border: 1.5px solid rgba(255,255,255,0.3);
        color: rgba(255,255,255,0.9);
        font-size: 14.5px; font-weight: 500; text-decoration: none;
        transition: border-color 0.2s, color 0.2s;
    }
    .hero-btn-ghost:hover { border-color: var(--accent); color: var(--accent); }

    /* Hero stat cards */
    .hero-stats {
        display: flex; flex-direction: column; gap: 16px;
        animation: fadeSlideUp 0.7s 0.25s ease both;
    }

    .hero-stat {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px; padding: 20px 24px;
        border-left: 4px solid var(--accent);
        backdrop-filter: blur(8px);
    }

    .hero-stat-num {
        font-family: 'Poppins', sans-serif;
        font-size: 32px; font-weight: 700; color: var(--white); line-height: 1;
    }
    .hero-stat-label {
        font-size: 12px; color: rgba(255,255,255,0.5);
        letter-spacing: 0.06em; text-transform: uppercase; margin-top: 4px;
    }

    /* ════════════════════════════════════════════════════
       ABOUT SECTION
       ════════════════════════════════════════════════════ */
    .section { padding: 96px 48px; }
    .section-inner { max-width: 1150px; margin: 0 auto; }

    .section-tag {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 6px 14px; border-radius: 20px;
        background: var(--accent-faint); border: 1px solid rgba(222, 51, 51, 0.2);
        font-size: 10.5px; font-weight: 600; letter-spacing: 0.14em;
        text-transform: uppercase; color: var(--accent-dark); margin-bottom: 16px;
    }

    .section-title {
        font-size: clamp(28px, 3.5vw, 42px); font-weight: 700;
        color: var(--text-dark); line-height: 1.15; margin-bottom: 16px;
    }
    .section-title span { color: var(--accent); }

    .section-lead {
        font-size: 16px; font-weight: 400; line-height: 1.8;
        color: var(--text-mid); max-width: 580px;
    }

    .accent-rule {
        width: 54px; height: 4px; border-radius: 2px; background: var(--accent); margin: 20px 0 28px;
    }

    /* About grid */
    .about-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center;
    }

    .about-visual {
        position: relative;
    }

    /* Decorative frame */
    .about-frame {
        background: var(--primary);
        border-radius: 16px; padding: 48px 40px;
        position: relative; overflow: hidden;
        border: 1px solid rgba(255,255,255,0.1);
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.15);
    }

    .about-frame::before {
        content: '\F431'; /* bi-stars icon unicode */
        font-family: "bootstrap-icons";
        position: absolute;
        font-size: 240px; line-height: 1; color: rgba(255,255,255,0.02);
        right: -40px; bottom: -40px; pointer-events: none;
    }

    .about-frame::after {
        content: ''; position: absolute;
        top: 0; left: 0; right: 0; height: 4px;
        background: linear-gradient(90deg, var(--accent), var(--accent-dark), var(--accent));
    }

    .about-motto {
        font-family: 'Poppins', sans-serif;
        font-size: 28px; font-weight: 700; color: #fff;
        line-height: 1.3; margin-bottom: 16px; position: relative; z-index: 1;
    }
    .about-motto em { color: var(--accent); font-style: normal; }

    .about-motto-sub {
        font-size: 12px; color: var(--text-light);
        letter-spacing: 0.1em; text-transform: uppercase;
        position: relative; z-index: 1; font-weight: 600;
    }

    .about-chips {
        display: flex; flex-wrap: wrap; gap: 10px; margin-top: 28px;
        position: relative; z-index: 1;
    }

    .about-chip {
        display: flex; align-items: center; gap: 6px;
        padding: 8px 14px; border-radius: 20px;
        background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
        font-size: 12px; font-weight: 500; color: #fff;
    }
    .about-chip i { color: var(--accent); }

    .about-text p {
        font-size: 15px; line-height: 1.85; color: var(--text-mid); margin-bottom: 18px;
    }
    .about-text p:last-child { margin-bottom: 0; }
    .about-text strong { color: var(--primary); font-weight: 600; }

    /* ════════════════════════════════════════════════════
       VALUES / PILLARS
       ════════════════════════════════════════════════════ */
    .values-section {
        background: var(--primary); padding: 96px 48px;
        position: relative; overflow: hidden;
    }

    .values-section::before {
        content: ''; position: absolute; inset: 0;
        background: radial-gradient(ellipse at 30% 50%, rgba(222, 51, 51, 0.05) 0%, transparent 60%);
        pointer-events: none;
    }

    .values-grid {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px;
        margin-top: 48px;
    }

    .value-card {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.06);
        border-top: 3px solid var(--accent);
        border-radius: 12px; padding: 32px 28px;
        transition: background 0.2s, transform 0.2s;
        backdrop-filter: blur(10px);
    }
    .value-card:hover {
        background: rgba(255,255,255,0.06);
        transform: translateY(-4px);
    }

    .value-icon {
        width: 52px; height: 52px; border-radius: 12px;
        background: rgba(222, 51, 51, 0.1);
        border: 1px solid rgba(222, 51, 51, 0.2);
        display: flex; align-items: center; justify-content: center;
        color: var(--accent); font-size: 22px; margin-bottom: 20px;
    }

    .value-title {
        font-family: 'Poppins', sans-serif;
        font-size: 20px; font-weight: 600; color: #fff;
        margin-bottom: 12px;
    }

    .value-text {
        font-size: 14px; color: rgba(255,255,255,0.55); line-height: 1.7;
    }

    /* ════════════════════════════════════════════════════
       ACADEMICS
       ════════════════════════════════════════════════════ */
    .academics-grid {
        display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;
        margin-top: 48px;
    }

    .acad-card {
        background: var(--white); border-radius: 12px;
        border: 1px solid var(--border);
        border-top: 3px solid var(--primary-light);
        padding: 28px 24px;
        box-shadow: 0 4px 14px rgba(0,0,0,0.02);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .acad-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06); }

    .acad-icon {
        width: 46px; height: 46px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; margin-bottom: 18px;
    }
    .ai-blue   { background: #e0f2fe; color: #0284c7; }
    .ai-green  { background: #dcfce7; color: #16a34a; }
    .ai-amber  { background: #fef3c7; color: #d97706; }
    .ai-red    { background: #fee2e2; color: #ef4444; }

    .acad-title {
        font-family: 'Poppins', sans-serif;
        font-size: 17px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px;
    }
    .acad-text { font-size: 13px; color: var(--text-mid); line-height: 1.65; }

    /* ════════════════════════════════════════════════════
       ANNOUNCEMENTS
       ════════════════════════════════════════════════════ */
    .announce-section { background: var(--white); padding: 96px 48px; }

    .announce-grid {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 48px;
    }

    .announce-card {
        background: var(--off-white); border-radius: 12px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        overflow: hidden;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .announce-card:hover { transform: translateY(-4px); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06); }

    .announce-top { padding: 26px 26px 0; }

    .announce-cat {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 5px 12px; border-radius: 20px;
        font-size: 11px; font-weight: 600; letter-spacing: 0.08em;
        text-transform: uppercase; margin-bottom: 14px;
    }
    .cat-event    { background: rgba(222, 51, 51, 0.1); color: var(--accent-dark); }
    .cat-academic { background: rgba(2, 132, 199, 0.1); color: #0284c7; }
    .cat-school   { background: rgba(22, 163, 74, 0.1); color: #16a34a; }

    .announce-title {
        font-family: 'Poppins', sans-serif;
        font-size: 18px; font-weight: 600; color: var(--text-dark); line-height: 1.35; margin-bottom: 12px;
    }

    .announce-excerpt { font-size: 13.5px; color: var(--text-mid); line-height: 1.65; }

    .announce-footer {
        display: flex; align-items: center; justify-content: space-between;
        padding: 18px 26px;
        border-top: 1px solid var(--border); margin-top: 20px;
        font-size: 12.5px; color: var(--text-light);
    }
    .announce-date { display: flex; align-items: center; gap: 6px; font-weight: 500;}

    /* ════════════════════════════════════════════════════
       SMS FEATURE STRIP
       ════════════════════════════════════════════════════ */
    .sms-strip {
        background: var(--primary); padding: 80px 48px;
        position: relative; overflow: hidden;
    }
    .sms-strip::after, .sms-strip::before {
        content: ''; position: absolute; left: 0; right: 0; height: 4px;
        background: linear-gradient(90deg, transparent, var(--accent), var(--accent-dark), var(--accent), transparent);
    }
    .sms-strip::after { top: 0; }
    .sms-strip::before { bottom: 0; }

    .sms-strip-inner {
        max-width: 1150px; margin: 0 auto;
        display: grid; grid-template-columns: 1.2fr 1fr; gap: 70px; align-items: center;
    }

    .sms-features { list-style: none; margin-top: 32px; }
    .sms-features li {
        display: flex; align-items: flex-start; gap: 14px;
        padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.06);
        font-size: 14.5px; color: rgba(255,255,255,0.75); line-height: 1.5; font-weight: 400;
    }
    .sms-features li:last-child { border-bottom: none; }
    .sms-features li i { color: var(--accent); font-size: 18px; flex-shrink: 0; margin-top: 1px; }

    .sms-cta-block {
        background: var(--primary-dark);
        border: 1px solid rgba(255,255,255,0.08); border-radius: 16px;
        padding: 42px; text-align: center;
        box-shadow: 0 20px 40px rgba(0,0,0,0.25);
    }
    .sms-cta-icon {
        width: 70px; height: 70px; border-radius: 50%;
        background: rgba(222, 51, 51, 0.1); border: 2px solid rgba(222, 51, 51, 0.25);
        display: flex; align-items: center; justify-content: center;
        color: var(--accent); font-size: 28px; margin: 0 auto 22px;
    }
    .sms-cta-title {
        font-family: 'Poppins', sans-serif;
        font-size: 24px; font-weight: 600; color: #fff; margin-bottom: 12px;
    }
    .sms-cta-sub { font-size: 14px; color: rgba(255,255,255,0.5); line-height: 1.6; margin-bottom: 28px; }

    .sms-login-btn {
        display: inline-flex; align-items: center; gap: 10px;
        padding: 15px 36px; border-radius: 8px;
        background: var(--accent); color: var(--white);
        font-size: 15px; font-weight: 600; text-decoration: none;
        box-shadow: 0 6px 20px rgba(222, 51, 51, 0.25);
        transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        letter-spacing: 0.02em;
    }
    .sms-login-btn:hover {
        background: var(--accent-dark); color: var(--white);
        transform: translateY(-2px); box-shadow: 0 8px 28px rgba(222, 51, 51, 0.4);
    }
    .sms-login-btn i { font-size: 18px; }

    /* ════════════════════════════════════════════════════
       FOOTER
       ════════════════════════════════════════════════════ */
    footer {
        background: var(--primary-dark); 
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        padding: 64px 48px 32px;
    }

    .footer-inner { max-width: 1150px; margin: 0 auto; }

    .footer-top {
        display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 48px;
        padding-bottom: 48px; border-bottom: 1px solid rgba(255,255,255,0.06);
    }

    .footer-brand-name {
        font-family: 'Poppins', sans-serif;
        font-size: 22px; font-weight: 700; color: #fff; margin-bottom: 6px; letter-spacing: 0.5px;
    }
    .footer-brand-tag {
        font-size: 10.5px; letter-spacing: 0.15em; text-transform: uppercase;
        color: var(--accent); opacity: 0.9; margin-bottom: 20px; display: block; font-weight: 600;
    }
    .footer-brand-text {
        font-size: 13.5px; color: rgba(255,255,255,0.5); line-height: 1.7;
        max-width: 280px;
    }

    .footer-col-title {
        font-size: 11.5px; font-weight: 600; letter-spacing: 0.12em;
        text-transform: uppercase; color: var(--text-light); margin-bottom: 20px;
    }
    .footer-col-links { list-style: none; }
    .footer-col-links li { padding: 6px 0; }
    .footer-col-links a {
        font-size: 13.5px; color: rgba(255,255,255,0.5); text-decoration: none;
        transition: color 0.2s;
    }
    .footer-col-links a:hover { color: var(--accent); }

    .footer-bottom {
        display: flex; align-items: center; justify-content: space-between;
        padding-top: 28px; flex-wrap: wrap; gap: 16px;
    }
    .footer-copy { font-size: 13px; color: rgba(255,255,255,0.4); }
    .footer-faith {
        display: flex; align-items: center; gap: 8px;
        font-size: 13px; color: rgba(255,255,255,0.4); font-weight: 500;
    }
    .footer-faith i { color: var(--accent); font-size: 14px; }

    /* ════════════════════════════════════════════════════
       ANIMATIONS
       ════════════════════════════════════════════════════ */
    @keyframes fadeSlideUp   { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    @keyframes fadeSlideDown { from{opacity:0;transform:translateY(-16px)} to{opacity:1;transform:translateY(0)} }
    @keyframes pulse         { 0%,100%{opacity:1} 50%{opacity:0.35} }

    /* Scroll-reveal */
    .js-loaded .reveal {
        opacity: 0; transform: translateY(28px);
        transition: opacity 0.7s ease, transform 0.7s ease;
    }
    .js-loaded .reveal.visible { opacity: 1; transform: translateY(0); }
    .js-loaded .reveal-delay-1 { transition-delay: 0.1s; }
    .js-loaded .reveal-delay-2 { transition-delay: 0.2s; }
    .js-loaded .reveal-delay-3 { transition-delay: 0.3s; }

    /* ════════════════════════════════════════════════════
       RESPONSIVE
       ════════════════════════════════════════════════════ */
    @media(max-width:1060px) {
        .academics-grid { grid-template-columns: repeat(2,1fr); }
        .footer-top { grid-template-columns: 1fr 1fr; }
    }
    @media(max-width:820px) {
        .navbar { padding: 0 24px; }
        .nav-links, .nav-login-btn { display: none; }
        .nav-hamburger { display: flex; }
        .hero-inner { grid-template-columns: 1fr; }
        .hero-stats { flex-direction: row; flex-wrap: wrap; }
        .hero-stat  { flex: 1; min-width: 140px; }
        .about-grid, .sms-strip-inner { grid-template-columns: 1fr; }
        .values-grid { grid-template-columns: 1fr 1fr; }
        .announce-grid { grid-template-columns: 1fr; }
        .section, .values-section, .announce-section, .sms-strip { padding: 72px 24px; }
        .hero-inner { padding: 60px 24px; }
        footer { padding: 56px 24px 32px; }
        .footer-top { grid-template-columns: 1fr; gap: 36px; }
    }
    @media(max-width:540px) {
        .values-grid, .academics-grid { grid-template-columns: 1fr; }
        .hero-actions { flex-direction: column; align-items: flex-start; }
        .hero-bg-icon { font-size: 300px; }
    }
    </style>
</head>
<body>

<nav class="navbar" id="mainNav">
    <a href="#" class="nav-brand">
        <div class="nav-crest"><i class="bi bi-mortarboard-fill"></i></div>
        <div class="nav-brand-text">
            <span class="nav-brand-name">MAMMS Preparatory</span>
            <span class="nav-brand-sub">Excellence in Education</span>
        </div>
    </a>

    <ul class="nav-links">
        <li><a href="#about">About</a></li>
        <li><a href="#values">Our Values</a></li>
        <li><a href="#academics">Academics</a></li>
        <li><a href="#news">News</a></li>
        <li><a href="#sms">Staff Portal</a></li>
    </ul>

    <a href="login.php" class="nav-login-btn">
        <i class="bi bi-box-arrow-in-right"></i>
        Staff Login
    </a>

    <button class="nav-hamburger" id="hamburgerBtn" aria-label="Open menu">
        <span></span><span></span><span></span>
    </button>
</nav>

<div class="nav-mobile" id="mobileMenu">
    <ul>
        <li><a href="#about" onclick="closeMobileMenu()">About</a></li>
        <li><a href="#values" onclick="closeMobileMenu()">Our Values</a></li>
        <li><a href="#academics" onclick="closeMobileMenu()">Academics</a></li>
        <li><a href="#news" onclick="closeMobileMenu()">News &amp; Announcements</a></li>
        <li><a href="#sms" onclick="closeMobileMenu()">Staff Portal</a></li>
    </ul>
    <a href="login.php" class="mob-login">
        <i class="bi bi-box-arrow-in-right me-2"></i> Staff Login
    </a>
</div>

<section class="hero" id="home">
    <div class="hero-accent-line"></div>
    <i class="bi bi-stars hero-bg-icon"></i>

    <div class="hero-inner">
        <div class="hero-left">
            <div class="hero-tag">
                <div class="hero-tag-dot"></div>
                Empowering the next generation
            </div>

            <h1 class="hero-title">
                Nurturing <span>Minds.</span><br>
                Inspiring <span>Futures.</span><br>
                <em>Built for Excellence.</em>
            </h1>

            <p class="hero-sub">
                MAMMS Preparatory is dedicated to providing a holistic, innovative, and nurturing educational environment that prepares students for lifelong success and moral leadership.
            </p>

            <div class="hero-actions">
                <a href="#about" class="hero-btn-primary">
                    <i class="bi bi-compass"></i>
                    Discover Our School
                </a>
                <a href="#sms" class="hero-btn-ghost">
                    <i class="bi bi-grid-3x3-gap"></i>
                    Staff Portal
                </a>
            </div>
        </div>

        <div class="hero-stats">
            <div class="hero-stat">
                <div class="hero-stat-num">5+</div>
                <div class="hero-stat-label">Years of Excellence</div>
            </div>
            <div class="hero-stat">
                <div class="hero-stat-num">850+</div>
                <div class="hero-stat-label">Students Enrolled</div>
            </div>
            <div class="hero-stat">
                <div class="hero-stat-num">65+</div>
                <div class="hero-stat-label">Dedicated Teaching Staff</div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="about" style="background:var(--off-white);">
    <div class="section-inner">
        <div class="about-grid">

            <div class="about-visual reveal">
                <div class="about-frame">
                    <div class="about-motto">
                        <em>"Knowledge, Character,<br>&amp; Success"</em>
                    </div>
                    <div class="about-motto-sub">School Motto</div>
                    <div class="about-chips">
                        <div class="about-chip"><i class="bi bi-lightbulb-fill"></i> Innovation</div>
                        <div class="about-chip"><i class="bi bi-book-fill"></i> Academic Rigor</div>
                        <div class="about-chip"><i class="bi bi-shield-fill-check"></i> Character</div>
                        <div class="about-chip"><i class="bi bi-people-fill"></i> Community</div>
                    </div>
                </div>
            </div>

            <div class="about-text reveal reveal-delay-1">
                <div class="section-tag"><i class="bi bi-info-circle"></i> About Us</div>
                <h2 class="section-title">A School Grounded<br>in <span>Excellence</span></h2>
                <div class="accent-rule"></div>
                <p>
                    MAMMS Preparatory is a premier educational institution guided
                    by the principles of innovation, compassion, and academic integrity. We are committed to fostering a vibrant learning community.
                </p>
                <p>
                    Our curriculum is built on a modern vision of education — one that prepares
                    students not only for examinations, but for lives of purpose, service, and
                    <strong>leadership</strong> in an ever-changing world.
                </p>
                <p>
                    Every student at MAMMS Prep is seen as a unique individual with unlimited potential, deserving of a nurturing, respectful, and challenging
                    educational environment.
                </p>
            </div>

        </div>
    </div>
</section>

<section class="values-section" id="values">
    <div class="section-inner">
        <div class="reveal">
            <div class="section-tag" style="background:rgba(222, 51, 51, 0.15);color:var(--accent);border-color:rgba(222, 51, 51, 0.3);">
                <i class="bi bi-star-fill"></i> Our Pillars
            </div>
            <h2 class="section-title" style="color:#fff;">
                What We <span>Stand For</span>
            </h2>
            <div class="accent-rule"></div>
            <p class="section-lead" style="color:rgba(255,255,255,0.6);">
                The core values that guide every decision, every lesson, and every life
                shaped within our walls.
            </p>
        </div>

        <div class="values-grid">
            <div class="value-card reveal reveal-delay-1">
                <div class="value-icon"><i class="bi bi-lightbulb-fill"></i></div>
                <div class="value-title">Curiosity</div>
                <div class="value-text">We foster a lifelong love of learning, encouraging students to ask questions, explore new ideas, and discover their passions.</div>
            </div>
            <div class="value-card reveal reveal-delay-2">
                <div class="value-icon"><i class="bi bi-award-fill"></i></div>
                <div class="value-title">Excellence</div>
                <div class="value-text">We set high standards and empower every student to achieve their personal best academically, artistically, and athletically.</div>
            </div>
            <div class="value-card reveal reveal-delay-3">
                <div class="value-icon"><i class="bi bi-shield-check"></i></div>
                <div class="value-title">Integrity</div>
                <div class="value-text">We teach and model honesty, responsibility, and ethical conduct — helping students build strong moral character.</div>
            </div>
            <div class="value-card reveal reveal-delay-1">
                <div class="value-icon"><i class="bi bi-rocket-takeoff-fill"></i></div>
                <div class="value-title">Innovation</div>
                <div class="value-text">We embrace modern technology and progressive teaching methods to prepare our students for the challenges of tomorrow.</div>
            </div>
            <div class="value-card reveal reveal-delay-2">
                <div class="value-icon"><i class="bi bi-heart-fill"></i></div>
                <div class="value-title">Respect</div>
                <div class="value-text">Every person is treated with dignity. We foster an inclusive culture where diversity is celebrated and everyone belongs.</div>
            </div>
            <div class="value-card reveal reveal-delay-3">
                <div class="value-icon"><i class="bi bi-globe-americas"></i></div>
                <div class="value-title">Leadership</div>
                <div class="value-text">We equip our graduates with the communication skills, empathy, and confidence to be positive changemakers in their communities.</div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="academics" style="background:var(--white);">
    <div class="section-inner">
        <div class="reveal">
            <div class="section-tag"><i class="bi bi-book-half"></i> Academics</div>
            <h2 class="section-title">Our Academic <span>Programmes</span></h2>
            <div class="accent-rule"></div>
            <p class="section-lead">
                A comprehensive and modern curriculum designed to challenge and inspire every learner
                from Early Years to Senior level.
            </p>
        </div>

        <div class="academics-grid">
            <div class="acad-card reveal reveal-delay-1">
                <div class="acad-icon ai-blue"><i class="bi bi-calculator-fill"></i></div>
                <div class="acad-title">STEM Focus</div>
                <div class="acad-text">Rigorous Science, Technology, Engineering, and Mathematics programmes preparing students for the digital age.</div>
            </div>
            <div class="acad-card reveal reveal-delay-2">
                <div class="acad-icon ai-green"><i class="bi bi-globe2"></i></div>
                <div class="acad-title">Languages &amp; Humanities</div>
                <div class="acad-text">Cultivating critical thinking, communication, and cultural understanding through comprehensive language arts.</div>
            </div>
            <div class="acad-card reveal reveal-delay-3">
                <div class="acad-icon ai-amber"><i class="bi bi-shield-fill-check"></i></div>
                <div class="acad-title">Character Education</div>
                <div class="acad-text">A dedicated focus on social-emotional learning, helping students develop empathy, resilience, and strong ethics.</div>
            </div>
            <div class="acad-card reveal">
                <div class="acad-icon ai-red"><i class="bi bi-palette-fill"></i></div>
                <div class="acad-title">Arts &amp; Athletics</div>
                <div class="acad-text">Holistic development through creative expression in Visual Arts, Music, Drama, and competitive Sports.</div>
            </div>
        </div>
    </div>
</section>

<section class="announce-section" id="news">
    <div class="section-inner">
        <div class="reveal">
            <div class="section-tag"><i class="bi bi-megaphone-fill"></i> Latest News</div>
            <h2 class="section-title">News &amp; <span>Announcements</span></h2>
            <div class="accent-rule"></div>
        </div>

        <div class="announce-grid">
            <div class="announce-card reveal reveal-delay-1">
                <div class="announce-top">
                    <div class="announce-cat cat-event"><i class="bi bi-calendar-event"></i> Event</div>
                    <div class="announce-title">Annual Science &amp; Innovation Fair</div>
                    <div class="announce-excerpt">Join us as our brilliant students showcase their term projects in robotics, biology, and environmental science. Parents and community members are welcome.</div>
                </div>
                <div class="announce-footer">
                    <div class="announce-date"><i class="bi bi-calendar3"></i> 15 June 2026</div>
                    <a href="#" style="font-size:13px;color:var(--accent);text-decoration:none;font-weight:600;">Read more →</a>
                </div>
            </div>
            <div class="announce-card reveal reveal-delay-2">
                <div class="announce-top">
                    <div class="announce-cat cat-academic"><i class="bi bi-file-earmark-ruled"></i> Academic</div>
                    <div class="announce-title">Second Term Examination Schedule Released</div>
                    <div class="announce-excerpt">The official examination timetable for the second term has been published. Students and parents are advised to check the school noticeboard and portal for details.</div>
                </div>
                <div class="announce-footer">
                    <div class="announce-date"><i class="bi bi-calendar3"></i> 10 June 2026</div>
                    <a href="#" style="font-size:13px;color:var(--accent);text-decoration:none;font-weight:600;">Read more →</a>
                </div>
            </div>
            <div class="announce-card reveal reveal-delay-3">
                <div class="announce-top">
                    <div class="announce-cat cat-school"><i class="bi bi-trophy-fill"></i> Achievement</div>
                    <div class="announce-title">MAMMS Prep Wins Regional Debate Championship</div>
                    <div class="announce-excerpt">Congratulations to our Debate team who emerged regional champions for the second consecutive year — a testament to the hard work of our students and staff.</div>
                </div>
                <div class="announce-footer">
                    <div class="announce-date"><i class="bi bi-calendar3"></i> 2 June 2026</div>
                    <a href="#" style="font-size:13px;color:var(--accent);text-decoration:none;font-weight:600;">Read more →</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="sms-strip" id="sms">
    <div class="sms-strip-inner">

        <div class="reveal">
            <div class="section-tag" style="background:rgba(222, 51, 51, 0.15);color:var(--accent);border-color:rgba(222, 51, 51, 0.3);">
                <i class="bi bi-grid-3x3-gap"></i> Staff Portal
            </div>
            <h2 class="section-title" style="color:#fff;">
                School Management<br><span>System</span>
            </h2>
            <div class="accent-rule"></div>
            <p class="section-lead" style="color:rgba(255,255,255,0.7);">
                A secure, centralised portal for administrators, teachers, and staff to manage
                academic operations efficiently.
            </p>

            <ul class="sms-features">
                <li><i class="bi bi-check-circle-fill"></i> Student enrolment &amp; records management</li>
                <li><i class="bi bi-check-circle-fill"></i> Daily attendance register for all classes</li>
                <li><i class="bi bi-check-circle-fill"></i> Examination scheduling &amp; results entry</li>
                <li><i class="bi bi-check-circle-fill"></i> Academic report card generation &amp; PDF export</li>
                <li><i class="bi bi-check-circle-fill"></i> Fee tracking and payment verification</li>
                <li><i class="bi bi-check-circle-fill"></i> Role-based access for admin and teachers</li>
            </ul>
        </div>

        <div class="sms-cta-block reveal reveal-delay-2">
            <div class="sms-cta-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div class="sms-cta-title">Staff &amp; Admin Login</div>
            <div class="sms-cta-sub">
                This portal is for authorised Moms Preparatory staff only.
                Contact the school administrator if you need access.
            </div>
            <a href="login.php" class="sms-login-btn">
                <i class="bi bi-box-arrow-in-right"></i>
                Sign In to Portal
            </a>
            <div style="margin-top:20px;font-size:12px;color:rgba(255,255,255,0.4);display:flex;align-items:center;justify-content:center;gap:6px; font-weight:500;">
                <i class="bi bi-lock-fill" style="font-size:13px;color:var(--accent);"></i>
                Secure · Authorised Access Only
            </div>
        </div>

    </div>
</section>

<footer>
    <div class="footer-inner">
        <div class="footer-top">

            <div>
                <div class="footer-brand-name">MAMMS Preparatory</div>
                <span class="footer-brand-tag">Excellence in Education</span>
                <p class="footer-brand-text">
                    Nurturing minds, inspiring futures, and building character. Preparing the leaders of tomorrow since our founding.
                </p>
                <div style="margin-top:16px;display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:rgba(222, 51, 51,0.1);border:1px solid rgba(222, 51, 51,0.25);display:flex;align-items:center;justify-content:center;color:var(--accent);font-size:16px;"><i class="bi bi-book-half"></i></div>
                    <span style="font-size:13px;color:rgba(255,255,255,0.5);font-style:italic; font-weight:500;">"Knowledge, Character, Success"</span>
                </div>
            </div>

            <div>
                <div class="footer-col-title">Quick Links</div>
                <ul class="footer-col-links">
                    <li><a href="#about">About the School</a></li>
                    <li><a href="#values">Our Values</a></li>
                    <li><a href="#academics">Academics</a></li>
                    <li><a href="#news">News &amp; Events</a></li>
                    <li><a href="#sms">Staff Portal</a></li>
                </ul>
            </div>

            <div>
                <div class="footer-col-title">Student Life</div>
                <ul class="footer-col-links">
                    <li><a href="#">Clubs &amp; Societies</a></li>
                    <li><a href="#">Sports &amp; Athletics</a></li>
                    <li><a href="#">Creative Arts</a></li>
                    <li><a href="#">Student Council</a></li>
                    <li><a href="#">Library &amp; Resources</a></li>
                </ul>
            </div>

            <div>
                <div class="footer-col-title">Contact</div>
                <ul class="footer-col-links">
                    <li><a href="#"><i class="bi bi-geo-alt-fill me-2"></i>Sankore-Zongo, Ahafo Region</a></li>
                    <li><a href="#"><i class="bi bi-telephone-fill me-2"></i>+233 00 000 0000</a></li>
                    <li><a href="#"><i class="bi bi-envelope-fill me-2"></i>info@mammsprep.edu</a></li>
                    <li><a href="login.php" style="color:var(--accent);font-weight:600; margin-top:8px; display:inline-block;">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Staff Login
                    </a></li>
                </ul>
            </div>

        </div>

        <div class="footer-bottom">
            <div class="footer-copy">
                &copy; 2026 MAMMS Preparatory. All rights reserved.
            </div>
            <div class="footer-faith">
                <i class="bi bi-stars"></i>
                Building futures together
            </div>
        </div>
    </div>
</footer>

<script>
/* ── Navbar scroll shadow ──────────────────────────── */
window.addEventListener('scroll', () => {
    document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 40);
});

/* ── Hamburger menu ────────────────────────────────── */
document.getElementById('hamburgerBtn').addEventListener('click', () => {
    document.getElementById('mobileMenu').classList.toggle('open');
});
function closeMobileMenu() {
    document.getElementById('mobileMenu').classList.remove('open');
}

/* ── Scroll-reveal ─────────────────────────────────── */
// Mark body so CSS hides .reveal elements only when JS is running
document.body.classList.add('js-loaded');

const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.classList.add('visible');
            observer.unobserve(e.target);
        }
    });
}, { threshold: 0.10 });

document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// Trigger any reveals already in viewport on load
setTimeout(() => {
    document.querySelectorAll('.reveal').forEach(el => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight) {
            el.classList.add('visible');
        }
    });
}, 100);

/* Smooth active nav highlight */
const sections = document.querySelectorAll('section[id]');
const navLinks = document.querySelectorAll('.nav-links a');

window.addEventListener('scroll', () => {
    let current = '';
    sections.forEach(s => {
        if (window.scrollY >= s.offsetTop - 100) {
            current = s.getAttribute('id');
        }
    });

    navLinks.forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('href') === '#' + current) {
            link.classList.add('active');
        }
    });
});
</script>
</body>
</html>