<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TimeCapsule — Seal Your Memories</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body{display:block;}
    .hero{text-align:center;padding:90px 24px 70px;background:radial-gradient(ellipse 70% 50% at 50% 0%,rgba(212,168,83,.08) 0%,transparent 70%);}
    .hero-badge{display:inline-flex;align-items:center;gap:8px;background:var(--gold-dim);color:var(--gold);border:1px solid var(--gold-border);border-radius:99px;padding:6px 16px;font-size:11.5px;font-weight:600;letter-spacing:.5px;margin-bottom:26px;text-transform:uppercase;}
    .hero h1{font-family:var(--ff-display);font-size:clamp(36px,6vw,68px);line-height:1.1;margin-bottom:20px;}
    .hero p{font-size:17px;color:var(--text-secondary);max-width:520px;margin:0 auto 38px;line-height:1.75;}
    .hero-cta{display:flex;gap:14px;justify-content:center;flex-wrap:wrap;}
    .features-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:18px;max-width:1100px;margin:0 auto;padding:0 24px 80px;}
    .feature-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:22px;transition:border-color var(--transition),transform var(--transition);}
    .feature-card:hover{border-color:var(--gold-border);transform:translateY(-3px);}
    .feature-icon{width:42px;height:42px;background:var(--gold-dim);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:17px;margin-bottom:13px;}
    .feature-card h3{font-size:14px;font-weight:600;margin-bottom:5px;}
    .feature-card p{font-size:12.5px;color:var(--text-secondary);line-height:1.55;}
    .section-title{font-family:var(--ff-display);font-size:clamp(22px,4vw,34px);text-align:center;margin-bottom:40px;padding:0 24px;}
    footer{text-align:center;padding:24px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted);}
  </style>
</head>
<body>
<nav class="landing-nav">
  <div class="landing-logo">
    <div class="mark"><i class="fa-solid fa-hourglass-half"></i></div>TimeCapsule
  </div>
  <div class="d-flex gap-8">
    <a href="login.php"       class="btn btn-secondary btn-sm">Log In</a>
    <a href="choose_role.php" class="btn btn-primary   btn-sm">Get Started</a>
  </div>
</nav>

<section class="hero">
  <div class="hero-badge"><i class="fa-solid fa-lock"></i> Sealed until your moment arrives</div>
  <h1>Seal your memories,<br>unlock them in the future.</h1>
  <p>Create digital time capsules with photos, videos, and files. Set a date — and rediscover the past when the moment is right.</p>
  <div class="hero-cta">
    <a href="choose_role.php" class="btn btn-primary btn-lg"><i class="fa-solid fa-plus"></i> Create a Capsule</a>
    <a href="login.php"       class="btn btn-secondary btn-lg">Log In</a>
  </div>
</section>

<p class="section-title">Everything you need to preserve what matters most</p>
<div class="features-grid">
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-clock-rotate-left"></i></div><h3>Time-Locked Access</h3><p>Choose a future unlock date. Content stays sealed until the exact moment.</p></div>
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-photo-film"></i></div><h3>Multi-Format Files</h3><p>Photos, videos, audio, documents — all in one secure capsule.</p></div>
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-users"></i></div><h3>Shared Capsules</h3><p>Invite friends and family to view your capsule together.</p></div>
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-globe"></i></div><h3>Public Gallery</h3><p>Share your capsules publicly for the whole platform to enjoy.</p></div>
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div><h3>Moderated Platform</h3><p>Staff keeps the gallery safe and content appropriate.</p></div>
  <div class="feature-card"><div class="feature-icon"><i class="fa-solid fa-bell"></i></div><h3>Notifications</h3><p>Get notified when someone shares a capsule with you.</p></div>
</div>
<footer>&copy; <?= date('Y') ?> TimeCapsule &mdash; Preserving memories, one capsule at a time.</footer>
</body>
</html>
