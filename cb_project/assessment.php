<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireVerified(); // Must be logged in + email verified
$user     = getCurrentUser();
$fullName = htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name']));
$userEmail= htmlspecialchars($user['email']);
// Check if user already has a saved result
$existingResult = null;
$stmtR = db()->prepare('SELECT * FROM assessment_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1');
$stmtR->execute([$user['id']]);
$existingResult = $stmtR->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cognitive Blueprint™ Assessment</title>
  <meta name="description" content="Discover your Cognitive Blueprint™ thinking style." />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Playfair+Display+SC:wght@400;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg:#ffffff;
      --paper:#ffffff;
      --ink:#1f2f46;
      --ink-soft:#4d617a;
      --line:#cfd8e3;
      --line-strong:#9fb0c3;
      --panel:#f8fbff;
      --navy:#22364f;
      --navy-2:#314866;
      --silver:#a9b9c9;
      --silver-2:#dbe4ec;
      --gold:#b18b52;
      --success:#294b5a;
      --shadow:0 18px 40px rgba(31,47,70,.08);
      --radius:18px;
      --max:980px;
    }

    *{box-sizing:border-box}
    html{scroll-behavior:smooth}
    body{
      margin:0;
      background:var(--bg);
      color:var(--ink);
      font-family:"Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      line-height:1.65;
      -webkit-font-smoothing:antialiased;
      text-rendering:optimizeLegibility;
    }

    .progress-shell{
      position:sticky;
      top:0;
      z-index:50;
      background:rgba(255,255,255,.96);
      backdrop-filter:blur(10px);
      border-bottom:1px solid rgba(159,176,195,.45);
    }

    .progress-inner{
      width:min(94%, var(--max));
      margin:0 auto;
      padding:14px 0 12px;
    }

    .progress-row{
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:16px;
      margin-bottom:10px;
      font-size:.84rem;
      letter-spacing:.08em;
      text-transform:uppercase;
      color:var(--ink-soft);
    }

    .progress-track{
      width:100%;
      height:8px;
      border-radius:999px;
      background:#e8eef4;
      overflow:hidden;
      position:relative;
    }

    .progress-fill{
      height:100%;
      width:0;
      background:linear-gradient(90deg, var(--navy), var(--navy-2));
      transition:width .35s ease;
      border-radius:999px;
    }

    .wrap{
      width:min(94%, var(--max));
      margin:0 auto;
    }

    header.hero{
      padding:52px 0 26px;
    }

    .eyebrow{
      font-family:"Playfair Display SC", serif;
      font-size:.88rem;
      letter-spacing:.16em;
      text-transform:uppercase;
      color:var(--ink-soft);
      margin-bottom:14px;
      text-align:center;
    }

    h1{
      font-family:"Playfair Display SC", serif;
      font-size:clamp(2.4rem,4.3vw,4.2rem);
      line-height:1.04;
      text-align:center;
      margin:0;
      color:var(--navy);
      letter-spacing:.02em;
      font-weight:700;
    }

    .subtitle{
      max-width:780px;
      margin:18px auto 0;
      text-align:center;
      color:var(--ink-soft);
      font-size:1.05rem;
    }

    .hero-rule{
      width:120px;
      height:1px;
      background:var(--line-strong);
      margin:26px auto 0;
    }

    .intro-card,
    .quiz-card,
    .reveal-card,
    .results-card{
      background:var(--paper);
      border:1px solid var(--line);
      border-radius:24px;
      box-shadow:var(--shadow);
    }

    .intro-card{
      margin:22px auto 26px;
      padding:28px 30px;
      display:grid;
      gap:12px;
      position:relative;
      overflow:hidden;
    }

    .intro-card:before{
      content:"";
      position:absolute;
      left:50%;
      top:24px;
      bottom:24px;
      width:1px;
      transform:translateX(-50%);
      background:linear-gradient(180deg, rgba(49,72,102,0), rgba(49,72,102,.18), rgba(49,72,102,0));
      pointer-events:none;
    }

    .intro-card p{
      margin:0;
      color:var(--ink-soft);
      position:relative;
      z-index:1;
    }

    .quiz-card{
      padding:18px 24px 28px;
      margin-bottom:28px;
    }

    .question{
      padding:26px 0;
      border-bottom:1px solid #e4ebf1;
    }

    .question:last-of-type{
      border-bottom:none;
    }

    .q-number{
      font-family:"Playfair Display SC", serif;
      font-size:.82rem;
      letter-spacing:.12em;
      text-transform:uppercase;
      color:var(--ink-soft);
      margin-bottom:10px;
    }

    .question h2{
      margin:0 0 16px;
      font-family:"Playfair Display", serif;
      font-weight:600;
      font-size:1.28rem;
      line-height:1.35;
      color:var(--navy);
    }

    .options{
      display:grid;
      gap:12px;
    }

    .option{
      display:block;
      position:relative;
      cursor:pointer;
    }

    .option input{
      position:absolute;
      opacity:0;
      pointer-events:none;
    }

    .option-card{
      border:1px solid var(--line);
      background:#fff;
      border-radius:16px;
      padding:15px 16px 15px 18px;
      transition:all .22s ease;
      display:flex;
      align-items:flex-start;
      gap:14px;
      min-height:62px;
    }

    .option:hover .option-card{
      border-color:var(--line-strong);
      transform:translateY(-1px);
      box-shadow:0 10px 20px rgba(31,47,70,.05);
    }

    .bullet{
      width:20px;
      height:20px;
      border-radius:50%;
      border:1.5px solid var(--line-strong);
      display:inline-flex;
      align-items:center;
      justify-content:center;
      flex:0 0 20px;
      margin-top:2px;
      transition:all .2s ease;
      position:relative;
    }

    .bullet:after{
      content:"";
      width:8px;
      height:8px;
      border-radius:50%;
      background:var(--navy);
      transform:scale(0);
      transition:transform .2s ease;
    }

    .option-text{
      color:var(--ink);
      font-size:1rem;
    }

    .option input:checked + .option-card{
      border-color:var(--navy);
      background:var(--panel);
      box-shadow:0 12px 24px rgba(31,47,70,.08);
    }

    .option input:checked + .option-card .bullet{
      border-color:var(--navy);
      background:#fff;
    }

    .option input:checked + .option-card .bullet:after{
      transform:scale(1);
    }

    .actions{
      display:flex;
      flex-wrap:wrap;
      justify-content:space-between;
      align-items:center;
      gap:16px;
      margin-top:26px;
      padding-top:20px;
      border-top:1px solid #e4ebf1;
    }

    .actions-note{
      color:var(--ink-soft);
      font-size:.95rem;
    }

    button{
      border:none;
      cursor:pointer;
      border-radius:999px;
      padding:14px 22px;
      font-weight:600;
      font-size:.96rem;
      transition:transform .18s ease, opacity .18s ease, background .18s ease;
    }

    button:hover{
      transform:translateY(-1px);
    }

    .btn-primary{
      background:var(--navy);
      color:#fff;
    }

    .btn-primary:hover{
      background:#1b2b3f;
    }

    .btn-secondary{
      background:#eef3f8;
      color:var(--navy);
    }

    .btn-secondary:hover{
      background:#e4ebf2;
    }

    .btn-download{
      display:inline-flex;
      align-items:center;
      gap:8px;
      background:linear-gradient(90deg, var(--navy), var(--navy-2));
      color:#fff;
      box-shadow:0 10px 24px rgba(34,54,79,.18);
    }

    .btn-download:hover{
      background:linear-gradient(90deg, #1d2f45, #283f5d);
    }


    .btn-download:disabled{
      opacity:.7;
      cursor:not-allowed;
      box-shadow:none;
    }

    .server-notice{
      display:none;
      align-items:flex-start;
      gap:12px;
      background:#fff8ed;
      border:1px solid #e8c87a;
      border-radius:10px;
      padding:14px 18px;
      font-size:.88rem;
      color:#6b4c0e;
      line-height:1.55;
      max-width:560px;
      text-align:left;
    }
    .server-notice.visible{ display:flex; }
    .server-notice strong{ display:block; margin-bottom:4px; font-size:.92rem; }
    .server-notice ol{ margin:6px 0 0 18px; padding:0; }
    .server-notice li{ margin:2px 0; }
    .results-download-wrap{
      display:flex;
      flex-direction:column;
      align-items:center;
      gap:16px;
      margin:-6px 0 28px;
    }

    .pdf-btn-row{
      display:flex;
      gap:14px;
      flex-wrap:wrap;
      justify-content:center;
    }

    .btn-deep-dive{
      background:transparent;
      color:var(--navy);
      border:2px solid var(--navy);
      box-shadow:none;
    }

    .btn-deep-dive:hover{
      background:var(--navy);
      color:#fff;
    }

    .btn-deep-dive:disabled{
      opacity:.6;
      cursor:not-allowed;
    }

    .results-download-note{
      text-align:center;
      color:var(--ink-soft);
      font-size:.88rem;
      margin:0;
    }

    .error{
      margin-top:18px;
      padding:14px 16px;
      border-radius:14px;
      background:#f7f9fc;
      border:1px solid #d8e2eb;
      color:var(--navy);
      display:none;
    }

    .reveal-card{
      display:none;
      text-align:center;
      padding:58px 28px;
      margin-bottom:26px;
      position:relative;
      overflow:hidden;
    }

    .reveal-card.show{
      display:block;
      animation:fadeIn .35s ease;
    }

    .reveal-card:before{
      content:"";
      position:absolute;
      left:50%;
      top:26px;
      bottom:26px;
      width:1px;
      transform:translateX(-50%);
      background:linear-gradient(180deg, rgba(49,72,102,0), rgba(49,72,102,.18), rgba(49,72,102,0));
    }

    .reveal-kicker{
      position:relative;
      z-index:1;
      font-family:"Playfair Display SC", serif;
      letter-spacing:.14em;
      text-transform:uppercase;
      color:var(--ink-soft);
      font-size:.84rem;
      margin-bottom:12px;
    }

    .reveal-title{
      position:relative;
      z-index:1;
      font-family:"Playfair Display", serif;
      font-size:clamp(2rem,4vw,3rem);
      line-height:1.14;
      margin:0 0 14px;
      color:var(--navy);
      font-weight:600;
    }

    .reveal-copy{
      position:relative;
      z-index:1;
      max-width:700px;
      margin:0 auto;
      color:var(--ink-soft);
      font-size:1.03rem;
    }

    .loading-dots{
      display:flex;
      justify-content:center;
      gap:10px;
      margin-top:26px;
      position:relative;
      z-index:1;
    }

    .loading-dots span{
      width:8px;
      height:8px;
      border-radius:50%;
      background:var(--navy-2);
      opacity:.24;
      animation:pulse 1.2s infinite;
    }

    .loading-dots span:nth-child(2){animation-delay:.18s}
    .loading-dots span:nth-child(3){animation-delay:.36s}

    .results-card{
      display:none;
      padding:34px 30px 32px;
      margin-bottom:48px;
      animation:fadeInUp .45s ease;
    }

    .results-card.show{display:block}

    .results-top{
      text-align:center;
      padding-bottom:24px;
      border-bottom:1px solid #e4ebf1;
      margin-bottom:26px;
    }

    .result-tag{
      display:inline-block;
      padding:8px 14px;
      border:1px solid var(--line-strong);
      border-radius:999px;
      color:var(--navy);
      font-size:.82rem;
      letter-spacing:.08em;
      text-transform:uppercase;
      margin-bottom:16px;
      background:#fbfdff;
    }

    .results-top h2{
      margin:0;
      font-family:"Playfair Display SC", serif;
      letter-spacing:.03em;
      font-size:clamp(2rem,4vw,3.2rem);
      line-height:1.05;
      color:var(--navy);
    }

    .results-sub{
      margin:12px auto 0;
      color:var(--ink-soft);
      max-width:760px;
      font-size:1.03rem;
    }

    .results-overview-grid{
      display:grid;
      grid-template-columns:minmax(320px,420px) minmax(0,1fr);
      grid-template-areas:"video details";
      gap:24px;
      align-items:start;
      margin-bottom:28px;
    }

    .results-video-panel{
      grid-area:video;
      border:1px solid var(--line);
      border-radius:18px;
      background:#fff;
      padding:18px;
      box-shadow:0 8px 22px rgba(13, 30, 52, 0.06);
      min-width:0;
    }

    .results-video-panel h3{
      margin:0 0 8px;
      font-family:"Playfair Display", serif;
      font-size:1.08rem;
      color:var(--navy);
      font-weight:600;
    }

    .results-video-panel p{
      margin:0 0 14px;
      color:var(--ink-soft);
      font-size:.93rem;
      line-height:1.5;
    }

    .results-video-frame{
      width:100%;
      aspect-ratio:9 / 16;
      border-radius:14px;
      overflow:hidden;
      background:linear-gradient(180deg,#0c1428,#1a2844);
      position:relative;
    }

    .results-video-frame iframe,
    .results-video-frame > div,
    .results-video-frame > section{
      width:100% !important;
      height:100% !important;
      border:0;
      border-radius:14px;
    }

    .style-summary{
      grid-area:details;
      display:grid;
      grid-template-columns:minmax(0,1fr);
      gap:18px;
      align-content:start;
      min-width:0;
    }

    .summary-panel,
    .score-panel,
    .section-panel,
    .cta-panel{
      border:1px solid var(--line);
      border-radius:18px;
      background:#fff;
      padding:22px;
    }

    .summary-panel,
    .score-panel{
      min-width:0;
    }

    .summary-panel h3,
    .score-panel h3,
    .section-panel h3,
    .cta-panel h3{
      margin:0 0 12px;
      font-family:"Playfair Display", serif;
      font-size:1.28rem;
      color:var(--navy);
      font-weight:600;
    }

    .summary-panel p,
    .score-panel p,
    .section-panel p,
    .cta-panel p{
      margin:0 0 12px;
      color:var(--ink-soft);
    }

    .score-list{
      display:grid;
      gap:14px;
      margin-top:12px;
    }

    .score-item{
      display:grid;
      gap:8px;
    }

    .score-head{
      display:flex;
      justify-content:flex-start;
      gap:10px;
      font-size:.96rem;
      color:var(--ink);
    }

    .mini-track{
      width:100%;
      height:10px;
      background:#edf2f6;
      border-radius:999px;
      overflow:hidden;
    }

    .mini-fill{
      height:100%;
      border-radius:999px;
      background:linear-gradient(90deg, var(--navy), var(--navy-2));
    }

    .dominance-clarity-panel{
      margin-bottom:18px;
    }

    .metric{
      border:1px solid var(--line);
      border-radius:16px;
      padding:18px;
      background:var(--panel);
    }

    .metric-label{
      font-size:.8rem;
      letter-spacing:.08em;
      text-transform:uppercase;
      color:var(--ink-soft);
      margin-bottom:8px;
    }

    .metric-value{
      font-family:"Playfair Display", serif;
      font-size:2rem;
      color:var(--navy);
      line-height:1;
      margin-bottom:8px;
    }

    .metric small{
      display:block;
      line-height:1.5;
    }

    .dominance-label{
      margin:0;
      font-size:15.5px !important;
      font-weight:600;
      color:var(--ink);
      line-height:1.45;
    }

    .dominance-explainer{
      margin:10px 0 0;
      font-size:.93rem;
      color:var(--ink-soft);
      line-height:1.55;
    }

    .results-focus-grid,
    .results-sections{
      display:grid;
      grid-template-columns:repeat(2,minmax(0,1fr));
      gap:18px;
    }

    .results-focus-grid{
      margin-bottom:18px;
    }

    .results-sections{
      margin-bottom:24px;
    }

    .section-panel ul{
      margin:0;
      padding-left:18px;
      color:var(--ink-soft);
    }

    .section-panel li + li{margin-top:8px}

    .cta-panel{
      background:#fbfdff;
    }

    .cta-actions{
      display:flex;
      flex-wrap:wrap;
      gap:12px;
      margin-top:18px;
    }

    .micro-note{
      margin-top:14px;
      font-size:.92rem;
      color:var(--ink-soft);
    }

    .pdf-cheatsheet-shell{
      position:fixed;
      left:12px;
      top:12px;
      width:760px;
      background:#fff;
      color:#1f2f46;
      font-family:"Inter", system-ui, sans-serif;
      padding:0;
      pointer-events:none;
      z-index:99999;
    }

    .pdf-cheatsheet{
      border:1px solid #d9e3ef;
      border-radius:14px;
      padding:20px;
      background:#fff;
    }

    .pdf-header{
      border-bottom:1px solid #dfe7f0;
      padding-bottom:12px;
      margin-bottom:12px;
    }

    .pdf-type-name{
      margin:0;
      font-family:"Playfair Display", serif;
      font-size:26px;
      line-height:1.12;
      color:#1d3047;
    }

    .pdf-tagline{
      margin:6px 0 0;
      font-size:13px;
      letter-spacing:.04em;
      text-transform:uppercase;
      color:#445b75;
      font-weight:600;
    }

    .pdf-secondary-mod{
      margin:8px 0 0;
      font-size:12px;
      color:#2f425a;
      line-height:1.45;
    }

    .pdf-section{
      border:1px solid #dce5ef;
      border-radius:10px;
      padding:10px;
      background:#fbfdff;
      margin-bottom:8px;
    }

    .pdf-section-title{
      margin:0 0 6px;
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.08em;
      color:#4d617a;
      font-weight:700;
    }

    .pdf-section p,
    .pdf-section li{
      margin:0;
      color:#1f2f46;
      font-size:11px;
      line-height:1.45;
    }

    .pdf-section ul{
      margin:0;
      padding-left:14px;
      display:grid;
      gap:3px;
    }

    .pdf-dominance-row{
      display:flex;
      align-items:baseline;
      gap:8px;
      margin:0 0 6px;
    }

    .pdf-dominance-label{
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.08em;
      color:#4d617a;
      font-weight:700;
    }

    .pdf-dominance-score{
      font-family:"Playfair Display", serif;
      font-size:23px;
      color:#1d3047;
      line-height:1;
    }

    .pdf-two-col{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:8px;
    }

    .pdf-footer{
      margin-top:8px;
      font-size:10px;
      color:#60758d;
      text-align:right;
    }

    .hidden{display:none!important}

    @keyframes pulse{
      0%,100%{opacity:.24; transform:translateY(0)}
      50%{opacity:1; transform:translateY(-3px)}
    }

    @keyframes fadeIn{
      from{opacity:0}
      to{opacity:1}
    }

    @keyframes fadeInUp{
      from{opacity:0; transform:translateY(12px)}
      to{opacity:1; transform:translateY(0)}
    }

    @media (max-width: 1180px){
      .results-overview-grid{
        grid-template-columns:minmax(280px,360px) minmax(0,1fr);
        grid-template-areas:"video details";
        gap:20px;
      }
    }

    @media (max-width: 900px){
      .results-overview-grid{
        grid-template-columns:1fr;
        grid-template-areas:
          "video"
          "details";
      }

      .results-focus-grid,
      .results-sections{
        grid-template-columns:1fr;
      }

      .results-video-panel{
        max-width:420px;
        margin:0 auto;
        width:100%;
      }

      .quiz-card,
      .results-card,
      .intro-card{
        padding-left:18px;
        padding-right:18px;
      }

      .actions{
        align-items:flex-start;
      }
    }
  </style>
</head>
<body>

<!-- Site Nav -->
<style>
  .cb-nav{
    background:#ffffff;
    border-bottom:1px solid #e8eff5;
    position:sticky;top:0;z-index:200;
    box-shadow:0 1px 8px rgba(31,47,70,.06);
    font-family:"Inter",system-ui,sans-serif;
  }
  .cb-nav__inner{
    max-width:980px;margin:0 auto;padding:0 24px;
    height:58px;display:flex;align-items:center;justify-content:space-between;
  }
  .cb-nav__logo{
    font-family:"Playfair Display",Georgia,serif;
    font-size:1.05rem;font-weight:700;color:#22364f;text-decoration:none;
  }
  .cb-nav__logo span{color:#b18b52}
  .cb-nav__links{display:flex;align-items:center;gap:6px}
  .cb-nav__links a{
    font-size:.8125rem;font-weight:500;color:#4d617a;text-decoration:none;
    padding:6px 12px;border-radius:6px;transition:background .15s,color .15s;
  }
  .cb-nav__links a:hover{background:#f4f7fa;color:#22364f}
  .cb-nav__signout{border:1px solid #cfd8e3}
  .cb-nav__signout:hover{border-color:#9fb0c3 !important}
  .cb-retake-bar{
    background:#fef8ec;border-bottom:1px solid rgba(177,139,82,.2);
    padding:9px 24px;text-align:center;
    font-family:"Inter",system-ui,sans-serif;font-size:.8125rem;color:#7a4f00;
  }
  .cb-retake-bar a{color:#22364f;font-weight:600;margin-left:8px}
  .hero-stats{
    display:flex;justify-content:center;align-items:center;
    gap:0;margin-top:28px;flex-wrap:wrap;
  }
  .hero-stat{
    text-align:center;padding:0 28px;
  }
  .hero-stat-val{
    font-family:"Playfair Display",serif;
    font-size:1.6rem;font-weight:700;color:#22364f;line-height:1;
  }
  .hero-stat-label{
    font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;
    color:#8a9bb0;margin-top:4px;
  }
  .hero-stat-divider{
    width:1px;background:#cfd8e3;height:36px;flex-shrink:0;
  }
</style>

<nav class="cb-nav">
  <div class="cb-nav__inner">
    <a href="dashboard.php" class="cb-nav__logo">Cognitive <span>Blueprint&#x2122;</span></a>
    <div class="cb-nav__links">
      <a href="dashboard.php">My Dashboard</a>
      <a href="logout.php" class="cb-nav__signout">Sign out</a>
    </div>
  </div>
</nav>

<?php if ($existingResult): ?>
<div class="cb-retake-bar">
  You have a saved result from <?= date('M j, Y', strtotime($existingResult['completed_at'])) ?>.
  Completing the assessment again will replace it.
  <a href="dashboard.php">View existing results &rarr;</a>
</div>
<?php endif; ?>

  <div class="progress-shell">
    <div class="progress-inner">
      <div class="progress-row">
        <span>Assessment Progress</span>
        <span id="progressText">0 of 26 answered</span>
      </div>
      <div class="progress-track">
        <div class="progress-fill" id="progressFill"></div>
      </div>
    </div>
  </div>

  <header class="hero wrap">
    <div class="eyebrow">Cognitive Blueprint&#x2122;</div>
    <h1>Assessment</h1>
    <p class="subtitle">
      Find a quiet moment. Don&#x2019;t overthink. Some answers will feel partly true &mdash;
      choose what is most true, most of the time. Your first instinct is usually the right one.
    </p>
    <div class="hero-rule"></div>
    <div class="hero-stats">
      <div class="hero-stat">
        <div class="hero-stat-val">~5</div>
        <div class="hero-stat-label">Minutes</div>
      </div>
      <div class="hero-stat-divider"></div>
      <div class="hero-stat">
        <div class="hero-stat-val">26</div>
        <div class="hero-stat-label">Questions</div>
      </div>
      <div class="hero-stat-divider"></div>
      <div class="hero-stat">
        <div class="hero-stat-val">4</div>
        <div class="hero-stat-label">Thinking Styles</div>
      </div>
    </div>
  </header>

  <main class="wrap">
    <section class="intro-card">
      <p>Your brain has a preferred way of processing information, making decisions, and moving into action. This assessment is designed to help you identify that pattern with more precision.</p>
      <p>No style is better than another. But every style works best under different conditions, and most friction shows up when people are unknowingly working against their brain’s wiring.</p>
    </section>

    <form id="quizForm" class="quiz-card"></form>
    <div id="errorBox" class="error wrap-inner"></div>

    <section class="reveal-card" id="revealCard" aria-live="polite">
      <div class="reveal-kicker">Nice Work</div>
      <h2 class="reveal-title">Your brain just looked into a mirror.</h2>
      <p class="reveal-copy">What you’re about to see is not a personality label or a cute archetype. It’s a thinking style — a pattern of how your brain prefers to process information, make decisions, and collaborate with others. Give me one moment to pull the signal from the noise.</p>
      <div class="loading-dots" aria-hidden="true">
        <span></span><span></span><span></span>
      </div>
    </section>

    <section class="results-card" id="resultsCard">
      <div class="results-top">
        <div class="result-tag">Your Cognitive Blueprint™</div>
        <h2 id="resultTitle">Architect</h2>
        <p class="results-sub" id="resultSubtitle"></p>
      </div>

      <div class="results-download-wrap">
        <div class="pdf-btn-row">
          <button type="button" class="btn-download" id="downloadCheatsheetBtn">Download my Cheatsheet</button>
          <button type="button" class="btn-download btn-deep-dive" id="downloadDeepDiveBtn">Unlock my Deep Dive Report</button>
        </div>
        <div class="server-notice" id="serverNotice">
          <span>⚠</span>
          <div>
            <strong>PDF server temporarily unavailable</strong>
            Please wait a moment and try again. If the issue persists, contact support.
          </div>
        </div>
      </div>

      <div class="results-overview-grid">
        <aside class="results-video-panel" aria-label="FacePop video walkthrough">
          <h3>Quick Results Walkthrough</h3>
          <p>Watch a short guided explanation of your Cognitive Blueprint profile.</p>
          <div class="results-video-frame" id="facepopVideoContainer">
            <script
                id="d55ea568-4000-4c85-b91a-777f9d6d1b76"
                data-company-id="98e27b82-c0d7-4dd7-bde4-35eb83faaaa5"
                data-product-name="FacePop"
                data-product-iframe="create"
                src="https://fcdn.answerly.io/iframe.product.js"></script>
          </div>
        </aside>

        <div class="style-summary">
          <div class="summary-panel">
            <h3 id="summaryHeading">You think like an Architect.</h3>
            <div id="summaryCopy"></div>
          </div>

          <div class="score-panel">
            <h3>Your profile at a glance</h3>
            <p>Your dominant style leads the pattern, but your full distribution matters. The strongest teams and leaders know how to lean into their edge without becoming trapped by it.</p>
            <div class="score-list" id="scoreList"></div>
          </div>
        </div>
      </div>

      <div class="section-panel dominance-clarity-panel">
        <h3>Dominance Clarity</h3>
        <div class="metric">
          <div class="metric-value" id="dominanceValue">0</div>
          <small id="dominanceLabel" class="dominance-label"></small>
          <p class="dominance-explainer" id="dominanceExplanation"></p>
        </div>
      </div>

      <div class="results-focus-grid">
        <div class="section-panel">
          <h3>How Your Brain Works Best</h3>
          <div id="bestFit"></div>
        </div>
        <div class="section-panel">
          <h3>Under Pressure Watch For</h3>
          <div id="pressureWatch"></div>
        </div>
      </div>

      <div class="results-sections">
        <div class="section-panel">
          <h3>How to work with other styles</h3>
          <div id="collaboration"></div>
        </div>
        <div class="section-panel">
          <h3>Neuroscience insight</h3>
          <div id="neuroscience"></div>
        </div>
      </div>

      <div class="cta-panel">
        <h3>Want the full deep dive?</h3>
        <p>Your result is the front door. The real value is learning how this pattern helps you, where it can work against you under pressure, and how to work more effectively with people who think differently.</p>
        <p>The full report can take this from interesting to useful — with practical strategies, communication guidance, blind spots, leadership insight, and a clearer picture of how your brain shows up when it matters.</p>
        <div class="cta-actions">
          <button type="button" class="btn-primary" id="ctaDeepDiveBtn">Unlock my Deep Dive Report</button>
          <button type="button" class="btn-secondary" onclick="window.location.href='https://calendly.com/melissahughesrocks/30min'">Book a consultation</button>
        </div>
        <div class="micro-note">Share your result with your team. Most workplace friction is not an effort problem. It is a thinking mismatch in a nice outfit.</div>
      </div>
    </section>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script>
    const questionData = [
      {
        question: "When starting a new project, your first instinct is to:",
        options: [
          ["Clarify the problem, constraints, and success criteria", "architect"],
          ["Imagine what this could become and where it might lead", "visionary"],
          ["Understand who’s involved and what they need", "integrator"],
          ["Start moving and adjust as you go", "catalyst"]
        ]
      },
      {
        question: "You feel most effective at work when you:",
        options: [
          ["Have freedom to explore ideas without rigid structure", "visionary"],
          ["Are collaborating and exchanging perspectives", "integrator"],
          ["Are making visible progress", "catalyst"],
          ["Have time to think deeply before deciding", "architect"]
        ]
      },
      {
        question: "When learning something new, you prefer to:",
        options: [
          ["Learn through conversation or observation", "integrator"],
          ["Apply it immediately", "catalyst"],
          ["Understand the logic or framework first", "architect"],
          ["Experiment and discover through exploration", "visionary"]
        ]
      },
      {
        question: "When engaged in a project, your guiding question is:",
        options: [
          ["What’s the next step?", "catalyst"],
          ["Is this accurate?", "architect"],
          ["What else is possible?", "visionary"],
          ["How will this affect people?", "integrator"]
        ]
      },
      {
        question: "In most meetings, other people would say your main contribution is:",
        options: [
          ["Asking clarifying or critical questions", "architect"],
          ["Offering new ideas or perspectives", "visionary"],
          ["Reading the room and building connection", "integrator"],
          ["Moving the group toward decisions", "catalyst"]
        ]
      },
      {
        question: "When in a time crunch, you tend to:",
        options: [
          ["Decide quickly and act", "catalyst"],
          ["Slow down to avoid mistakes", "architect"],
          ["Look for a creative workaround", "visionary"],
          ["Check alignment and morale", "integrator"]
        ]
      },
      {
        question: "Under stress, others are most likely to describe you as:",
        options: [
          ["Careful and deliberate", "architect"],
          ["Imaginative and unconventional", "visionary"],
          ["Calm and emotionally aware", "integrator"],
          ["Direct and decisive", "catalyst"]
        ]
      },
      {
        question: "In genuinely urgent situations, what stresses you out the most is:",
        options: [
          ["Being locked into a rigid plan", "visionary"],
          ["People feeling ignored or unheard", "integrator"],
          ["Waiting while others debate", "catalyst"],
          ["Acting without enough information", "architect"]
        ]
      },
      {
        question: "When a plan starts to fall apart, your instinct is to:",
        options: [
          ["Check in with the team", "integrator"],
          ["Take control and redirect", "catalyst"],
          ["Analyze what went wrong", "architect"],
          ["Rethink the approach entirely", "visionary"]
        ]
      },
      {
        question: "In high-stakes moments, you trust:",
        options: [
          ["Speed and momentum", "catalyst"],
          ["Logic and evidence", "architect"],
          ["Intuition and patterns", "visionary"],
          ["Emotional cues", "integrator"]
        ]
      },
      {
        question: "In group work, you’re most frustrated when:",
        options: [
          ["Ideas are shut down too quickly", "visionary"],
          ["Relationships or morale are ignored", "integrator"],
          ["Nothing actually gets done", "catalyst"],
          ["Decisions are made without enough analysis", "architect"]
        ]
      },
      {
        question: "When conflict arises, you’re most likely to:",
        options: [
          ["Help people feel heard", "integrator"],
          ["Resolve it quickly and move on", "catalyst"],
          ["Stick to facts and logic", "architect"],
          ["Reframe the situation creatively", "visionary"]
        ]
      },
      {
        question: "People often come to you for:",
        options: [
          ["Action and follow-through", "catalyst"],
          ["Sound judgment", "architect"],
          ["A fresh perspective", "visionary"],
          ["Support or understanding", "integrator"]
        ]
      },
      {
        question: "In collaborative projects, your role often becomes:",
        options: [
          ["The quality-control thinker", "architect"],
          ["The idea generator", "visionary"],
          ["The connector or bridge", "integrator"],
          ["The closer", "catalyst"]
        ]
      },
      {
        question: "You feel most out of your element when:",
        options: [
          ["Tension goes unaddressed", "integrator"],
          ["Progress feels slow", "catalyst"],
          ["Asked to decide without enough data", "architect"],
          ["Forced into strict processes too early", "visionary"]
        ]
      },
      {
        question: "Which environment drains you fastest?",
        options: [
          ["Endless discussion", "catalyst"],
          ["Vague goals and unclear logic", "architect"],
          ["Overly rigid rules", "visionary"],
          ["Cold, impersonal cultures", "integrator"]
        ]
      },
      {
        question: "When you feel overwhelmed, you default to:",
        options: [
          ["Thinking it through", "architect"],
          ["Generating new ideas", "visionary"],
          ["Talking it out", "integrator"],
          ["Doing something—anything", "catalyst"]
        ]
      },
      {
        question: "At the end of a successful day, you feel proudest because you:",
        options: [
          ["Created something new", "visionary"],
          ["Helped people work well together", "integrator"],
          ["Delivered results", "catalyst"],
          ["Solved a complex problem", "architect"]
        ]
      },
      {
        question: "Which of these situations makes you the most uncomfortable?",
        options: [
          ["Making a decision without evidence", "architect"],
          ["Committing to one idea too soon", "visionary"],
          ["Disappointing someone", "integrator"],
          ["Slowing down when action is needed", "catalyst"]
        ]
      },
      {
        question: "When you sense resistance from others, your strongest reaction is to:",
        options: [
          ["Shift the narrative or vision", "visionary"],
          ["Address emotional concerns", "integrator"],
          ["Push forward anyway", "catalyst"],
          ["Clarify the reasoning", "architect"]
        ]
      },
      {
        question: "You do your best thinking when:",
        options: [
          ["You’re engaging with others", "integrator"],
          ["You’re in motion", "catalyst"],
          ["You have uninterrupted focus", "architect"],
          ["Ideas are flowing freely", "visionary"]
        ]
      },
      {
        question: "One thing others often misunderstand about you:",
        options: [
          ["You’re empathetic, not weak", "integrator"],
          ["You’re direct, not dismissive", "catalyst"],
          ["You’re cautious, not indecisive", "architect"],
          ["You’re imaginative, not unrealistic", "visionary"]
        ]
      },
      {
        question: "In uncomfortable situations, you’re most likely to:",
        options: [
          ["Explore multiple possibilities", "visionary"],
          ["Look to others for input", "integrator"],
          ["Choose a direction and move", "catalyst"],
          ["Gather more information", "architect"]
        ]
      },
      {
        question: "Above all else, you'd rather be known as:",
        options: [
          ["Effective", "catalyst"],
          ["Thoughtful", "architect"],
          ["Innovative", "visionary"],
          ["Supportive", "integrator"]
        ]
      },
      {
        question: "When your task is really important to you, your brain prioritizes:",
        options: [
          ["Accuracy", "architect"],
          ["Possibility", "visionary"],
          ["People", "integrator"],
          ["Progress", "catalyst"]
        ]
      },
      {
        question: "Which set of words best describe the way you think?",
        options: [
          ["Precise · Structured · Disciplined", "architect"],
          ["Curious · Expansive · Divergent", "visionary"],
          ["Attuned · Collaborative · Steady", "integrator"],
          ["Decisive · Energetic · Results-Driven", "catalyst"]
        ]
      }
    ];

    const weights = {6:2, 10:2, 17:3, 25:2};

    const profiles = {
      architect: {
        title: "Architect",
        subtitle: "Clarity. Structure. Accuracy.",
        summaryHeading: "You think like an Architect.",
        summary: [
          "Your brain is wired to look for structure, logic, and what might be missing before a decision gets made. You refine. You evaluate. You build confidence through evidence, not adrenaline.",
          "You bring precision where others bring noise, which makes you incredibly valuable in moments where sloppy thinking gets expensive."
        ],
        best: "<p>Your brain works best when there is clarity, time to think, and enough information to make a sound decision. You thrive in environments that reward rigor, disciplined thought, and thoughtful pacing.</p>",
        pressure: "<ul><li>Overthinking</li><li>Over-refining</li><li>Delaying action until it feels fully right</li><li>Frustration with vague direction or fuzzy logic</li></ul>",
        collaboration: "<p>You strengthen teams by stress-testing ideas and spotting gaps others miss. Visionaries expand the field, Integrators surface the human impact, and Catalysts create momentum. Your gift is making sure movement is grounded in something solid.</p>",
        neuroscience: "<p>Your prefrontal cortex is doing serious work here. This pattern tends to favor reasoning, planning, and executive control, which makes you especially strong in high-stakes situations that require judgment over impulse.</p>"
      },
      visionary: {
        title: "Visionary",
        subtitle: "Possibility. Direction. Meaning.",
        summaryHeading: "You think like a Visionary.",
        summary: [
          "Your brain sees what could be before other people realize the current version is optional. You are wired for possibility, broad-pattern thinking, and connecting dots that are not sitting politely next to each other.",
          "Where some people see a wall, you see a concept, a shortcut, and three better futures."
        ],
        best: "<p>Your brain works best when there is freedom to explore, room to imagine, and permission to challenge the expected path. You thrive when the vision is allowed to breathe before the details march in with clipboards.</p>",
        pressure: "<ul><li>Too many ideas at once</li><li>Difficulty narrowing to one path</li><li>Losing interest when details show up too early</li><li>Feeling constrained by rigid process</li></ul>",
        collaboration: "<p>You help teams expand what is possible. Architects sharpen the logic, Integrators build buy-in, and Catalysts turn possibility into movement. Your edge is giving teams a bigger horizon to aim at.</p>",
        neuroscience: "<p>This style often reflects strong divergent thinking and broad-pattern synthesis. You are naturally drawn to novelty, meaning, and future possibility, which makes you powerful in strategy, creativity, reinvention, and innovation.</p>"
      },
      integrator: {
        title: "Integrator",
        subtitle: "Connection. Alignment. Impact.",
        summaryHeading: "You think like an Integrator.",
        summary: [
          "You read the room fast. You notice the shift in tone, the emotional current, the tension nobody names, and the human impact of decisions before anyone says it out loud.",
          "Your brain pays attention to people because people are part of the system. That is not softness. That is intelligence."
        ],
        best: "<p>Your brain works best when collaboration is real, communication is human, and people feel included. You thrive in environments where trust, alignment, and emotional awareness are treated like strategic assets rather than decorative accessories.</p>",
        pressure: "<ul><li>Avoiding necessary conflict</li><li>Absorbing other people’s stress</li><li>Over-accommodating to preserve harmony</li><li>Feeling drained in disconnected environments</li></ul>",
        collaboration: "<p>You help teams stay cohesive and emotionally intelligent. Architects bring rigor, Visionaries widen possibility, and Catalysts create motion. You make those strengths work together without leaving a relational mess behind.</p>",
        neuroscience: "<p>Your social and emotional processing systems are highly attuned. You pick up cues quickly, sense misalignment early, and create connection naturally — all of which matter deeply in leadership, trust-building, and team performance.</p>"
      },
      catalyst: {
        title: "Catalyst",
        subtitle: "Action. Momentum. Results.",
        summaryHeading: "You think like a Catalyst.",
        summary: [
          "You are wired to move. While other people are still circling the decision, you are already asking what the next step is and why this conversation is still wearing shoes indoors.",
          "You create momentum. You turn talk into traction. You are often the force that gets things unstuck."
        ],
        best: "<p>Your brain works best with clear goals, autonomy, and a fast feedback loop. You thrive when progress is visible and action is allowed to create clarity instead of waiting politely for certainty to arrive.</p>",
        pressure: "<ul><li>Moving too fast</li><li>Skipping alignment</li><li>Impatience with process</li><li>Frustration when others overanalyze</li></ul>",
        collaboration: "<p>You help teams stop orbiting and start moving. Architects reduce costly mistakes, Visionaries widen the field of possibility, and Integrators keep speed from leaving people behind. Your strength is forward motion with purpose.</p>",
        neuroscience: "<p>This pattern reflects an efficient action bias. You are energized by decisiveness, progress, and closure, which makes you a strong driver of execution — especially when paired with enough structure and alignment to keep momentum smart.</p>"
      }
    };

    const form = document.getElementById("quizForm");
    const progressFill = document.getElementById("progressFill");
    const progressText = document.getElementById("progressText");
    const revealCard = document.getElementById("revealCard");
    const resultsCard = document.getElementById("resultsCard");
    const errorBox = document.getElementById("errorBox");
    const downloadCheatsheetBtn = document.getElementById("downloadCheatsheetBtn");

    let latestResult = null;

    function renderQuiz(){
      const html = questionData.map((item, index) => {
        const qNum = index + 1;
        const options = item.options.map((opt, i) => `
          <label class="option">
            <input type="radio" name="q${qNum}" value="${opt[1]}" />
            <span class="option-card">
              <span class="bullet"></span>
              <span class="option-text">${opt[0]}</span>
            </span>
          </label>
        `).join("");

        return `
          <section class="question">
            <div class="q-number">Question ${qNum}</div>
            <h2>${item.question}</h2>
            <div class="options">${options}</div>
          </section>
        `;
      }).join("");

      form.innerHTML = `
        ${html}
        <div class="actions">
          <div class="actions-note">Answer every question before viewing your results.</div>
          <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <button type="submit" class="btn-primary">Reveal my results</button>
            <button type="button" class="btn-secondary" id="resetBtn">Reset</button>
          </div>
        </div>
      `;
    }

    function updateProgress(){
      const answered = form.querySelectorAll('input[type="radio"]:checked').length;
      const percent = (answered / questionData.length) * 100;
      progressFill.style.width = `${percent}%`;
      progressText.textContent = `${answered} of ${questionData.length} answered`;
    }

    function scoreQuiz(){
      const scores = {
        architect: 0,
        visionary: 0,
        integrator: 0,
        catalyst: 0
      };

      for(let i = 1; i <= questionData.length; i++){
        const selected = form.querySelector(`input[name="q${i}"]:checked`);
        if(!selected) continue;
        const style = selected.value;
        const weight = weights[i] || 1;
        scores[style] += weight;
      }

      const ordered = Object.entries(scores).sort((a,b)=>b[1]-a[1]);
      const primary = ordered[0][0];
      const secondary = ordered[1][0];
      const topScore = ordered[0][1];
      const secondScore = ordered[1][1];

      let dominanceClarity = Math.round(((topScore - secondScore) / topScore) * 100);
      if (!isFinite(dominanceClarity)) dominanceClarity = 0;

      return {scores, ordered, primary, secondary, dominanceClarity};
    }

    function clarityLabel(value){
      if(value <= 15) return "Blended profile. No single style dominates dramatically.";
      if(value <= 30) return "Emerging dominant style. One pattern leads, but others are active.";
      if(value <= 50) return "Clear dominant style. Your thinking pattern shows a noticeable lead.";
      return "Strongly pronounced style. One pathway is clearly steering the ship.";
    }

    const DOMINANCE_EXPLANATION_FIRST_SENTENCE = "Your Dominance Clarity score reflects how strongly your brain defaults to one primary thinking pattern when pressure rises.";
    const DOMINANCE_EXPLANATION_TEXT = `${DOMINANCE_EXPLANATION_FIRST_SENTENCE} Your Dominance Clarity Score reflects how consistently your brain favors one thinking pattern when processing information and making decisions, especially under pressure. It is calculated by analyzing the pattern of your responses across the assessment—specifically how strongly one style stands out compared to the others and how consistently that preference appears. A higher score indicates a clear, reliable default pathway, while a lower score reflects a more blended cognitive approach across multiple styles. In practice, this means higher clarity often shows up as faster, more predictable decision-making, while lower clarity supports flexibility and perspective. Neither is better. The value is in understanding how strongly your brain defaults so you can use that pattern intentionally and adjust when the situation calls for it.`;

    function titleCase(str){
      return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function htmlToPlainText(html){
      const temp = document.createElement("div");
      temp.innerHTML = html;
      return (temp.textContent || "").replace(/\s+/g, " ").trim();
    }

    function htmlToListItems(html){
      const temp = document.createElement("div");
      temp.innerHTML = html;
      const listItems = [...temp.querySelectorAll("li")].map(li => li.textContent.trim()).filter(Boolean);
      if(listItems.length) return listItems;
      const text = (temp.textContent || "").trim();
      return text ? [text] : [];
    }

    function escapeHtml(value){
      return String(value || "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    }

    function extractCheatsheetContent(result){
      const profile = profiles[result.primary] || {};
      const secondaryLabel = titleCase(result.secondary);

      const heading = (document.getElementById("resultTitle")?.textContent || profile.title || titleCase(result.primary)).trim();
      const subheading = (document.getElementById("resultSubtitle")?.textContent || profile.subtitle || "").trim();

      const thinkHeading = (document.getElementById("summaryHeading")?.textContent || profile.summaryHeading || "You think like a...").trim();
      const thinkCopyHtml = document.getElementById("summaryCopy")?.innerHTML || (profile.summary || []).map(p => `<p>${p}</p>`).join("");
      const thinkCopyText = htmlToPlainText(thinkCopyHtml);

      const glanceIntro = (document.querySelector(".score-panel > p")?.textContent || "Your dominant style leads the pattern, but your full distribution matters.").trim();
      const scoreRows = (result.ordered || []).map(([style, value]) => `${titleCase(style)}: ${value}`);

      const dominanceScore = (document.getElementById("dominanceValue")?.textContent || String(result.dominanceClarity || 0)).trim();
      const dominanceExplainerText = (document.getElementById("dominanceExplanation")?.textContent || DOMINANCE_EXPLANATION_TEXT).trim();
      const dominanceFirstSentence = (dominanceExplainerText.match(/^[^.!?]+[.!?]/)?.[0] || DOMINANCE_EXPLANATION_FIRST_SENTENCE).trim();

      const bestFitText = htmlToPlainText(document.getElementById("bestFit")?.innerHTML || profile.best || "");
      const pressureItems = htmlToListItems(document.getElementById("pressureWatch")?.innerHTML || profile.pressure || "");
      const collaborationText = htmlToPlainText(document.getElementById("collaboration")?.innerHTML || profile.collaboration || "");
      const neuroscienceText = htmlToPlainText(document.getElementById("neuroscience")?.innerHTML || profile.neuroscience || "");

      return {
        heading,
        subheading,
        secondaryLabel,
        thinkHeading,
        thinkCopyText,
        glanceIntro,
        scoreRows,
        dominanceScore,
        dominanceFirstSentence,
        bestFitText,
        pressureItems,
        collaborationText,
        neuroscienceText
      };
    }

    function buildCheatsheetElement(result){
      const content = extractCheatsheetContent(result);
      const scoreRowsHtml = content.scoreRows.map(row => `<li>${escapeHtml(row)}</li>`).join("");
      const pressureRowsHtml = content.pressureItems.map(item => `<li>${escapeHtml(item)}</li>`).join("");

      const shell = document.createElement("section");
      shell.className = "pdf-cheatsheet-shell";
      shell.innerHTML = `
        <article class="pdf-cheatsheet">
          <header class="pdf-header">
            <h1 class="pdf-type-name">${escapeHtml(content.heading)}</h1>
            <p class="pdf-tagline">${escapeHtml(content.subheading)}</p>
            <p class="pdf-secondary-mod">Your secondary modulation appears to come from ${escapeHtml(content.secondaryLabel)}, which adds nuance to how your dominant pattern shows up under pressure.</p>
          </header>

          <section class="pdf-section">
            <h2 class="pdf-section-title">You think like a...</h2>
            <p>${escapeHtml(content.thinkHeading)}</p>
            <p>${escapeHtml(content.thinkCopyText)}</p>
          </section>

          <section class="pdf-section">
            <h2 class="pdf-section-title">Your profile at a glance...</h2>
            <p>${escapeHtml(content.glanceIntro)}</p>
            <ul>${scoreRowsHtml}</ul>
          </section>

          <section class="pdf-section">
            <h2 class="pdf-section-title">Dominance Clarity</h2>
            <div class="pdf-dominance-row">
              <span class="pdf-dominance-label">Score</span>
              <span class="pdf-dominance-score">${escapeHtml(content.dominanceScore)}</span>
            </div>
            <p>${escapeHtml(content.dominanceFirstSentence)}</p>
          </section>

          <div class="pdf-two-col">
            <section class="pdf-section">
              <h2 class="pdf-section-title">How your brain works best</h2>
              <p>${escapeHtml(content.bestFitText)}</p>
            </section>
            <section class="pdf-section">
              <h2 class="pdf-section-title">Under Pressure Watch For</h2>
              <ul>${pressureRowsHtml}</ul>
            </section>
            <section class="pdf-section">
              <h2 class="pdf-section-title">How to work with other styles</h2>
              <p>${escapeHtml(content.collaborationText)}</p>
            </section>
            <section class="pdf-section">
              <h2 class="pdf-section-title">Neuroscience insight</h2>
              <p>${escapeHtml(content.neuroscienceText)}</p>
            </section>
          </div>

          <div class="pdf-footer">Generated by Cognitive Blueprint™ Assessment</div>
        </article>
      `;

      return shell;
    }

    function loadExternalScript(src){
      return new Promise((resolve, reject) => {
        const existing = [...document.querySelectorAll('script[src]')].find(script => script.src === src);
        if(existing){
          if(existing.dataset.loaded === "true"){
            resolve();
            return;
          }

          const timeout = window.setTimeout(() => reject(new Error(`Timed out loading ${src}`)), 6000);
          const handleLoad = () => {
            window.clearTimeout(timeout);
            existing.dataset.loaded = "true";
            resolve();
          };
          const handleError = () => {
            window.clearTimeout(timeout);
            reject(new Error(`Failed to load ${src}`));
          };

          existing.addEventListener("load", handleLoad, {once:true});
          existing.addEventListener("error", handleError, {once:true});
          return;
        }

        const script = document.createElement("script");
        script.src = src;
        script.async = true;
        script.addEventListener("load", () => {
          script.dataset.loaded = "true";
          resolve();
        }, {once:true});
        script.addEventListener("error", () => reject(new Error(`Failed to load ${src}`)), {once:true});
        document.head.appendChild(script);
      });
    }

    async function ensurePdfReady(){
      if(window.jspdf?.jsPDF) return true;

      const sources = [
        "https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js",
        "https://unpkg.com/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js",
        "https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"
      ];

      for(const src of sources){
        try{
          await loadExternalScript(src);
          if(window.jspdf?.jsPDF) return true;
        } catch(err){
          console.warn("Unable to load PDF dependency from:", src, err);
        }
      }

      return !!window.jspdf?.jsPDF;
    }

    function generateCheatsheetPdf(result){
      const content = extractCheatsheetContent(result);
      const jsPDFCtor = window.jspdf?.jsPDF;
      if(!jsPDFCtor) throw new Error("jsPDF not available.");

      const doc = new jsPDFCtor({unit:"pt", format:"letter", orientation:"portrait"});
      const margin = 44;
      const pageWidth = doc.internal.pageSize.getWidth();
      const pageHeight = doc.internal.pageSize.getHeight();
      const maxWidth = pageWidth - margin * 2;
      const lineGap = 6;
      let y = 46;

      const ensureSpace = needed => {
        if(y + needed > pageHeight - 40){
          doc.addPage();
          y = 46;
        }
      };

      const writeWrapped = (text, size = 11, fontStyle = "normal", afterGap = 8) => {
        const clean = (text || "").trim();
        if(!clean) return;
        doc.setFont("helvetica", fontStyle);
        doc.setFontSize(size);
        const lines = doc.splitTextToSize(clean, maxWidth);
        const blockHeight = lines.length * (size * 1.25);
        ensureSpace(blockHeight + afterGap);
        doc.text(lines, margin, y);
        y += blockHeight + afterGap;
      };

      const writeSection = (title, body) => {
        writeWrapped(title, 11, "bold", 5);
        if(Array.isArray(body)){
          body.forEach(item => writeWrapped(`• ${item}`, 10.5, "normal", 4));
          y += 2;
          return;
        }
        writeWrapped(body, 10.5, "normal", 8);
      };

      writeWrapped(content.heading, 22, "bold", 6);
      writeWrapped(content.subheading, 10.5, "bold", 10);
      writeWrapped(`Your secondary modulation appears to come from ${content.secondaryLabel}, which adds nuance to how your dominant pattern shows up under pressure.`, 10, "normal", 12);

      writeSection("You think like a...", [content.thinkHeading, content.thinkCopyText]);
      writeSection("Your profile at a glance...", [content.glanceIntro, ...content.scoreRows]);
      writeSection("Dominance Clarity", [`Score: ${content.dominanceScore}`, content.dominanceFirstSentence]);
      writeSection("How your brain works best", content.bestFitText);
      writeSection("Under Pressure Watch For", content.pressureItems);
      writeSection("How to work with other styles", content.collaborationText);
      writeSection("Neuroscience insight", content.neuroscienceText);

      writeWrapped("Generated by Cognitive Blueprint™ Assessment", 9.5, "normal", 0);

      const filenameBase = `${titleCase(result.primary)}-${titleCase(result.secondary)}-Cheatsheet`.replace(/\s+/g, "-");
      doc.save(filenameBase + ".pdf");
    }

    async function downloadCheatsheetPDF(){
      if(!latestResult){
        window.alert("Please complete the assessment and reveal your results first.");
        return;
      }

      const profile = profiles[latestResult.primary];
      if(!profile){
        window.alert("Result data is incomplete. Please retake the assessment and try again.");
        return;
      }

      const originalLabel = downloadCheatsheetBtn.textContent;
      downloadCheatsheetBtn.disabled = true;
      downloadCheatsheetBtn.textContent = "Preparing your PDF...";

      try{
        const pdfReady = await ensurePdfReady();
        if(!pdfReady){
          window.alert("The PDF engine could not be loaded. Please check your internet connection and try again.");
          return;
        }

        const sanityElement = buildCheatsheetElement(latestResult);
        const sanityText = sanityElement.textContent ? sanityElement.textContent.trim() : "";
        if(!sanityText){
          throw new Error("PDF content extraction failed: cheatsheet element is empty.");
        }

        generateCheatsheetPdf(latestResult);
      } catch(err){
        console.error("PDF generation failed:", err);
        window.alert("We hit an error while generating your cheatsheet PDF. Please try again.");
      } finally {
        downloadCheatsheetBtn.disabled = false;
        downloadCheatsheetBtn.textContent = originalLabel;
      }
    }

    function renderResults(result){
      const profile = profiles[result.primary];
      const secondaryLabel = titleCase(result.secondary);

      document.getElementById("resultTitle").textContent = profile.title;
      document.getElementById("resultSubtitle").textContent = `${profile.subtitle} Your secondary modulation appears to come from ${secondaryLabel}, which adds nuance to how your dominant pattern shows up under pressure.`;
      document.getElementById("summaryHeading").textContent = profile.summaryHeading;
      document.getElementById("summaryCopy").innerHTML = profile.summary.map(p => `<p>${p}</p>`).join("");
      document.getElementById("bestFit").innerHTML = profile.best;
      document.getElementById("pressureWatch").innerHTML = profile.pressure;
      document.getElementById("collaboration").innerHTML = profile.collaboration;
      document.getElementById("neuroscience").innerHTML = profile.neuroscience;

      const maxPossible = 31;
      const scoreHtml = result.ordered.map(([style, value]) => {
        const pct = Math.round((value / maxPossible) * 100);
        return `
          <div class="score-item">
            <div class="score-head">
              <span>${titleCase(style)}</span>
            </div>
            <div class="mini-track">
              <div class="mini-fill" style="width:${pct}%;"></div>
            </div>
          </div>
        `;
      }).join("");

      document.getElementById("scoreList").innerHTML = scoreHtml;
      document.getElementById("dominanceValue").textContent = `${result.dominanceClarity}`;
      document.getElementById("dominanceLabel").textContent = clarityLabel(result.dominanceClarity);
      document.getElementById("dominanceExplanation").textContent = DOMINANCE_EXPLANATION_TEXT;

      // Proactively check if the PDF server is running and show/hide the notice
      checkServerHealth();
    }

    function startReveal(result){
      revealCard.classList.add("show");
      revealCard.scrollIntoView({behavior:"smooth", block:"start"});
      resultsCard.classList.remove("show");

      window.setTimeout(() => {
        renderResults(result);
        resultsCard.classList.add("show");
        revealCard.classList.remove("show");
        resultsCard.scrollIntoView({behavior:"smooth", block:"start"});
      }, 2100);
    }

    renderQuiz();
    updateProgress();

    // If redirected from dashboard download with ?cheatsheet=1,
    // scroll to results (if existing) or show a notice
    if (new URLSearchParams(window.location.search).get('cheatsheet') === '1') {
      const note = document.createElement('div');
      note.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#22364f;color:#fff;padding:14px 20px;border-radius:10px;font-family:Inter,sans-serif;font-size:.875rem;z-index:999;box-shadow:0 4px 20px rgba(0,0,0,.2)';
      note.innerHTML = 'Complete the assessment and click <strong>Download my Cheatsheet</strong> to get your PDF.';
      document.body.appendChild(note);
      setTimeout(() => note.remove(), 6000);
    }

    form.addEventListener("change", updateProgress);

    form.addEventListener("submit", (e) => {
      e.preventDefault();
      const answered = form.querySelectorAll('input[type="radio"]:checked').length;

      if(answered < questionData.length){
        errorBox.style.display = "block";
        errorBox.textContent = `You’ve answered ${answered} of ${questionData.length} questions. Finish the full assessment before revealing your results.`;
        errorBox.scrollIntoView({behavior:"smooth", block:"center"});
        return;
      }

      errorBox.style.display = "none";
      const result = scoreQuiz();
      latestResult = result;
      // ── SAVE TO DATABASE FIRST ────────────────────────────────────────────
      saveResultToServer(result);   // async, non-blocking — data saved immediately
      startReveal(result);
    });


    // ── PDF server integration ─────────────────────────────────────────────────
    const SERVER_BASE = "https://cb-pdf-api.onrender.com";

    // Use PHP session data — no URL params needed
    const _fullName  = <?= json_encode(trim($user['first_name'] . ' ' . $user['last_name'])) ?>;
    const _userEmail = <?= json_encode($user['email']) ?>;
    const _firstName = <?= json_encode($user['first_name']) ?>;
    const _lastName  = <?= json_encode($user['last_name']) ?>;
    const serverNotice = document.getElementById("serverNotice");

    // ── Save result to DB immediately after scoring ───────────────────────────
    // This is the fix. Data is persisted before any redirect.
    async function saveResultToServer(result) {
      const profile = profiles[result.primary] || {};
      const rawAnswers = {};
      for (let i = 1; i <= questionData.length; i++) {
        const sel = form.querySelector(`input[name="q${i}"]:checked`);
        if (sel) rawAnswers[`q${i}`] = sel.value;
      }
      const payload = {
        primary:           result.primary,
        secondary:         result.secondary,
        dominanceClarity:  result.dominanceClarity,
        ordered:           result.ordered,
        rawAnswers:        rawAnswers,
        profile: {
          title:         profile.title         || result.primary,
          subtitle:      profile.subtitle      || "",
          summary:       (profile.summary      || []).join(" "),
          best:          profile.best          || "",
          pressure:      profile.pressure      || "",
          collaboration: profile.collaboration || "",
          neuroscience:  profile.neuroscience  || "",
        }
      };
      try {
        const resp = await fetch("save_result.php", {
          method:  "POST",
          headers: { "Content-Type": "application/json" },
          body:    JSON.stringify(payload),
        });
        const data = await resp.json();
        if (data.success) {
          window._savedResultId = data.result_id;
        } else {
          console.error("save_result error:", data.error);
        }
      } catch (e) {
        console.error("save_result network error:", e);
      }
    }

    // Network-error messages vary by browser:
    //   Chrome: "Failed to fetch"   Safari: "Load failed"   Firefox: "NetworkError…"
    function isNetworkError(msg){
      return /failed to fetch|load failed|networkerror|network request failed/i.test(msg);
    }

    function showServerNotice(visible){
      serverNotice?.classList.toggle("visible", visible);
    }

    async function checkServerHealth(){
      try {
        // OPTIONS request is fast and serverless — just needs a response
        await fetch(`${SERVER_BASE}/`, { method:"GET", signal: AbortSignal.timeout(2500) });
        showServerNotice(false);
        return true;
      } catch {
        showServerNotice(true);
        return false;
      }
    }

    function getUserName(){
      return _fullName;
    }

    function buildPdfPayload(result){
      const profile = profiles[result.primary] || {};
      return {
        name:      getUserName(),
        email:     _userEmail,
        primary:   result.primary,
        secondary: result.secondary,
        cps:       result.dominanceClarity,
        ordered:   result.ordered,
        profile: {
          title:         profile.title         || titleCase(result.primary),
          subtitle:      profile.subtitle      || "",
          summary:       (profile.summary || []).join(" "),
          best:          profile.best          || "",
          pressure:      profile.pressure      || "",
          collaboration: profile.collaboration || "",
          neuroscience:  profile.neuroscience  || "",
        }
      };
    }

    async function requestPdf(endpoint, btnEl, label){
      if(!latestResult){
        alert("Please complete the assessment and reveal your results first.");
        return;
      }
      const orig = btnEl.textContent;
      btnEl.disabled = true;
      btnEl.textContent = "Generating your PDF…";

      try {
        const payload  = buildPdfPayload(latestResult);
        const response = await fetch(`${SERVER_BASE}${endpoint}`, {
          method:  "POST",
          headers: { "Content-Type": "application/json" },
          body:    JSON.stringify(payload),
        });

        if(!response.ok){
          const errText = await response.text();
          throw new Error(errText || `Server returned ${response.status}`);
        }

        showServerNotice(false);

        // Trigger browser download from blob
        const blob    = await response.blob();
        const url     = URL.createObjectURL(blob);
        const a       = document.createElement("a");
        const cd      = response.headers.get("Content-Disposition") || "";
        const fnMatch = cd.match(/filename="([^"]+)"/);
        a.href        = url;
        a.download    = fnMatch ? fnMatch[1] : `${label}.pdf`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);

      } catch(err){
        console.error("PDF request failed:", err);
        if(isNetworkError(err.message)){
          showServerNotice(true);
        } else {
          alert("PDF generation error: " + err.message);
        }
      } finally {
        btnEl.disabled = false;
        btnEl.textContent = orig;
      }
    }

    const deepDiveBtnTop = document.getElementById("downloadDeepDiveBtn");
    const ctaDeepDiveBtn = document.getElementById("ctaDeepDiveBtn");

    downloadCheatsheetBtn.addEventListener("click", async () => {
      await downloadCheatsheetPDF();
      // After client-side PDF download, save a server copy for dashboard
      try {
        fetch("save_cheatsheet.php", { method: "POST",
          headers: { "Content-Type": "application/json" }, body: "{}" });
      } catch(e) { /* silent — client already has their copy */ }
    });

    deepDiveBtnTop?.addEventListener("click", () => {
      if (!latestResult) { alert("Please complete the assessment and reveal your results first."); return; }
      window.location.href = "product.php";
    });

    ctaDeepDiveBtn?.addEventListener("click", () => {
      if (!latestResult) { alert("Please complete the assessment and reveal your results first."); return; }
      window.location.href = "product.php";
    });

    // ── Reset ──────────────────────────────────────────────────────────────────
    document.addEventListener("click", (e) => {
      if(e.target && e.target.id === "resetBtn"){
        form.reset();
        updateProgress();
        errorBox.style.display = "none";
        latestResult = null;
        revealCard.classList.remove("show");
        resultsCard.classList.remove("show");
        window.scrollTo({top:0, behavior:"smooth"});
      }
    });
  </script>
</body>
</html>

</html>