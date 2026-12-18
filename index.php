<?php
require_once __DIR__ . '/app/protect.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/model.php';

$errors = [];
$generated_link = '';
$success_message = '';
$old = [
  'company' => '',
  'email' => '',
  'meeting_code' => '',
  'tz' => 'Africa/Lagos',
  'start' => '',
  'end' => '',
];

function h($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $old['company'] = trim((string) ($_POST['company'] ?? ''));
  $old['email'] = trim((string) ($_POST['email'] ?? ''));
  $old['meeting_code'] = trim((string) ($_POST['meeting_code'] ?? ''));
  $old['tz'] = trim((string) ($_POST['tz'] ?? ''));
  $old['start'] = trim((string) ($_POST['start'] ?? ''));
  $old['end'] = trim((string) ($_POST['end'] ?? ''));
  $masterkey = (string) ($_POST['masterkey'] ?? '');

  if ($old['company'] === '') {
    $errors[] = 'Company name is required.';
  }

  if ($old['email'] === '') {
    $errors[] = 'Company email is required.';
  } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Company email is not valid.';
  }

  if ($old['meeting_code'] === '') {
    $errors[] = 'Meeting code is required.';
  }

  if ($old['tz'] === '') {
    $errors[] = 'Timezone is required.';
  } else {
    try {
      new DateTimeZone($old['tz']);
    } catch (Exception $e) {
      $errors[] = 'Selected timezone is not valid.';
    }
  }

  if ($old['start'] === '') {
    $errors[] = 'Start date/time is required.';
  }

  if ($old['end'] === '') {
    $errors[] = 'End date/time is required.';
  }

  $startDt = null;
  $endDt = null;

  if ($old['start'] !== '') {
    $startDt = DateTime::createFromFormat('Y-m-d\TH:i', $old['start']);
    if (!$startDt) {
      $startDt = DateTime::createFromFormat('Y-m-d\TH:i:s', $old['start']);
    }
    if (!$startDt) {
      $errors[] = 'Start date/time format is invalid.';
    }
  }

  if ($old['end'] !== '') {
    $endDt = DateTime::createFromFormat('Y-m-d\TH:i', $old['end']);
    if (!$endDt) {
      $endDt = DateTime::createFromFormat('Y-m-d\TH:i:s', $old['end']);
    }
    if (!$endDt) {
      $errors[] = 'End date/time format is invalid.';
    }
  }

  if ($startDt && $endDt) {
    if ($endDt <= $startDt) {
      $errors[] = 'End date/time must be after the start date/time.';
    } else {
      $diffSeconds = $endDt->getTimestamp() - $startDt->getTimestamp();
      if ($diffSeconds < 30 * 60) {
        $errors[] = 'End date/time must be at least 30 minutes after the start date/time.';
      }
    }
  }

  if ($masterkey === '') {
    $errors[] = 'Master key is required.';
  } elseif (!hash_equals((string) $master_key, $masterkey)) {
    $errors[] = 'Invalid Master Key.';
  }

  if (!$errors) {
    $result = create_meeting($old);
    if (!empty($result['ok'])) {
      $generated_link = (string) $result['link'];
      $success_message = 'Meeting link generated successfully.';
    } else {
      $errors[] = 'Unable to generate meeting link. Please try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title> Enterprises — Generate Meeting Link</title>
  <link rel="icon" type="image/png" href="https://.com/custom/logo2.jpg" />
  <meta name="theme-color" content="#0B0F1A" />
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
  <style>
    :root {
      --bg: #0B0F1A;
      --card: #121a2b;
      --muted: #8ea8ff;
      --text: #eaf0ff;
      --accent: #3898EC;
      --accent-2: #6bc1ff;
      --ok: #36c98e;
      --warn: #ffb24d;
      --danger: #ff5c77;
      --ring: rgba(56, 152, 236, 0.35);
    }

    * {
      box-sizing: border-box
    }

    html,
    body {
      height: 100%
    }

    body {
      margin: 0;
      font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans";
      background:
        radial-gradient(1200px 600px at 80% -10%, rgba(56, 152, 236, .18), transparent 60%),
        radial-gradient(900px 500px at -10% 20%, rgba(107, 193, 255, .10), transparent 60%),
        linear-gradient(180deg, #0b1020 0%, #0B0F1A 40%);
      color: var(--text);
    }

    .header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 50;
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px 18px;
      background: rgba(9, 13, 25, 0.7);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .logo {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      display: grid;
      place-items: center;
      animation: floaty 3.5s ease-in-out infinite;
      background: none;
    }

    .logo svg {
      width: 100%;
      height: 100%
    }

    .title {
      margin: 0;
      font-weight: 800;
      letter-spacing: .08em;
      text-transform: uppercase;
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      text-align: center;
      font-size: 14px;
      color: var(--text);
    }

    .title .strong {
      color: var(--accent);
    }

    .wrap {
      min-height: 100%;
      display: flex;
      flex-direction: column;
    }

    .main {
      flex: 1;
      display: grid;
      place-items: center;
      padding: 120px 16px 48px;
    }

    .card {
      width: 100%;
      max-width: 820px;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.02), rgba(255, 255, 255, 0.01));
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.05);
      padding: 28px;
      position: relative;
      overflow: hidden;
    }

    .glow {
      position: absolute;
      inset: auto auto -120px -120px;
      width: 320px;
      height: 320px;
      border-radius: 50%;
      background: radial-gradient(closest-side, rgba(56, 152, 236, .25), transparent 70%);
      filter: blur(28px);
      animation: drift 10s ease-in-out infinite;
      pointer-events: none;
    }

    .center-logo {
      margin: 8px auto 20px;
      width: 120px;
      height: 120px;
      border-radius: 28px;
      display: grid;
      place-items: center;
      background: linear-gradient(135deg, rgba(56, 152, 236, .18), rgba(56, 152, 236, .06));
      border: 1px solid rgba(56, 152, 236, .45);
      box-shadow: inset 0 0 40px rgba(56, 152, 236, .25), 0 12px 30px rgba(56, 152, 236, .15);
      position: relative;
      overflow: hidden;
      animation: pulse 2.8s ease-in-out infinite;
    }

    .center-logo::after {
      content: "";
      position: absolute;
      inset: -2px;
      background: conic-gradient(from 0deg, rgba(56, 152, 236, .0), rgba(56, 152, 236, .45), rgba(56, 152, 236, .0) 60%);
      filter: blur(18px);
      animation: spin 8s linear infinite;
      opacity: .6;
    }

    .center-logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .grid {
      display: grid;
      gap: 14px;
      grid-template-columns: 1fr 1fr;
    }

    @media (max-width:740px) {
      .grid {
        grid-template-columns: 1fr;
      }
    }

    label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      color: #b9c8ff;
      margin: 2px 2px 6px;
    }

    .input {
      width: 100%;
      padding: 14px;
      background: rgba(255, 255, 255, 0.03);
      color: var(--text);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 12px;
      outline: none;
      transition: .2s border, .2s box-shadow, .2s transform;
    }

    .input::placeholder {
      color: #90a4d4;
    }

    .input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 6px var(--ring);
      transform: translateY(-1px);
    }

    .row {
      display: flex;
      gap: 10px;
      align-items: center;
      margin-top: 8px;
    }

    .readonly {
      flex: 1;
      padding: 14px;
      background: rgba(56, 152, 236, 0.06);
      border: 1px dashed rgba(56, 152, 236, 0.45);
      color: #d8ecff;
      border-radius: 12px;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Courier New", monospace;
      overflow: auto;
      white-space: nowrap;
      min-height: 52px;
      display: flex;
      align-items: center;
    }

    .btn,
    .copy {
      border: 0;
      cursor: pointer;
      border-radius: 12px;
      font-weight: 800;
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      padding: 14px 16px;
      box-shadow: 0 10px 22px rgba(56, 152, 236, 0.25);
      transition: transform .12s ease, box-shadow .12s ease, filter .2s ease;
    }

    .btn {
      color: #081121;
    }

    .btn:disabled {
      opacity: .6;
      filter: saturate(.5);
      cursor: not-allowed;
    }

    .btn:hover:not(:disabled),
    .copy:hover {
      transform: translateY(-1px);
      box-shadow: 0 14px 28px rgba(56, 152, 236, 0.35);
    }

    .copy {
      display: grid;
      place-items: center;
      width: 52px;
      height: 52px;
      padding: 0;
      position: relative;
      color: #fff;
    }

    .copy svg {
      width: 22px;
      height: 22px;
      display: block;
    }

    .tip {
      position: absolute;
      bottom: 60px;
      left: 50%;
      transform: translateX(-50%);
      background: #0f1b33;
      color: #d5e6ff;
      padding: 6px 10px;
      border-radius: 8px;
      font-size: 12px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.35);
      opacity: 0;
      pointer-events: none;
      transition: .18s ease;
      white-space: nowrap;
    }

    .copy.show .tip {
      opacity: 1;
    }

    .actions {
      margin-top: 18px;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      align-items: center;
      justify-content: flex-end;
    }

    .note {
      font-size: 12px;
      color: #9bb0ff;
      margin-top: 6px;
    }

    .muted {
      color: #9ab0da;
    }

    .footer {
      text-align: center;
      padding: 24px;
      font-size: 12px;
      color: #9ab0da;
      opacity: .9;
    }

    .alert {
      border-radius: 12px;
      padding: 12px 14px;
      margin: 8px 0 14px;
      font-size: 14px;
      border: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(255, 255, 255, 0.04);
    }

    .alert-danger {
      border-color: rgba(255, 92, 119, .35);
      background: rgba(255, 92, 119, .08);
      color: #ffd5dd;
    }

    .alert-ok {
      border-color: rgba(54, 201, 142, .35);
      background: rgba(54, 201, 142, .08);
      color: #d5ffef;
    }

    /* ===============================
   TOM SELECT DARK THEME OVERRIDE
=============================== */

    .ts-control {
      background: rgba(255, 255, 255, 0.03) !important;
      border: 1px solid rgba(255, 255, 255, 0.12) !important;
      color: var(--text) !important;
    }

    .ts-control input {
      color: var(--text) !important;
    }

    .ts-dropdown {
      background: var(--card) !important;
      border: 1px solid rgba(255, 255, 255, 0.08) !important;
      color: var(--text) !important;
    }

    .ts-dropdown .option {
      background: transparent !important;
      color: var(--text) !important;
    }

    .ts-dropdown .option.active {
      background: rgba(56, 152, 236, 0.25) !important;
      color: white !important;
    }

    .ts-dropdown .optgroup-header {
      color: var(--muted) !important;
      background: rgba(255, 255, 255, 0.02) !important;
    }

    .ts-dropdown .no-results {
      color: var(--muted) !important;
    }

    .ts-control.focus {
      border-color: var(--accent) !important;
      box-shadow: 0 0 0 6px var(--ring) !important;
    }
  </style>
    <meta name="robots" content="noindex,nofollow">
    <meta name="GPTBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="ChatGPT-User" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="CCBot/AI" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Google-Extended" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="ClaudeBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="anthropic-ai" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="PerplexityBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="YouBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="NeevaBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Bravebot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Bytespider" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="TikTokBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Amazonbot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Applebot-Extended" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Meta-ExternalAgent" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Diffbot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="DataForSeoBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="PetalBot-SEO" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SistrixCrawler" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SEOkicks-Robot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SerpstatBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="ZoominfoBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="TurnitinBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SeekportBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="MauiBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Linguee Bot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="PaperLiBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="FlipboardProxy" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Embedly" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Slackbot-LinkExpanding" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Discordbot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="TelegramBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="WhatsApp" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SkypeUriPreview" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Viber" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Snapchat" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Pinterestbot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Quora Link Preview" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Redditbot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="LineBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="KakaoBot" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Nuzzel" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Outbrain" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Taboola" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="MJ12bot-Extended" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="AhrefsSiteAudit" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SEMRushBot-SA" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="SiteimproveCrawler" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="OnCrawl" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="Deepcrawl" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
       <meta name="OAI-SearchBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Perplexity-User" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Cohere-AI" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Cohere-Training-Data-Crawler" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="CommonCrawl" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Meta-ExternalFetcher" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="SeekrBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="MeltwaterBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="ImagesiftBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Gaisbot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="OmgiliBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="BLEXBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="DotBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="MojeekBot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Qwantify" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Exabot" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Sogou Spider" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="Baiduspider" content="noindex,nofollow,noarchive,nosnippet">
    <meta name="YandexBot" content="noindex,nofollow,noarchive,nosnippet">
</head>

<body>
  <div class="wrap">
    <header class="header">
      <div class="brand">
        <div class="logo" aria-label="Logo">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="2" y="2" width="20" height="20" rx="6" fill="#3898EC" />
            <path d="M8 7h8a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1z" fill="white" opacity=".9" />
            <circle cx="12" cy="12" r="3" fill="#3898EC" />
          </svg>
        </div>
      </div>
      <h1 class="title"><span class="strong"></span> ENTERPRISES</h1>
    </header>

    <main class="main">
      <section class="card">

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $error): ?>
          • <?php echo h($error); ?><br>
          <?php endforeach; ?>
        </div>
        <?php elseif ($success_message !== ''): ?>
        <div class="alert alert-ok">
          • <?php echo h($success_message); ?><br>
        </div>
        <?php endif; ?>

        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="c7a1269ebaf391064c957934217358f5">

          <div class="grid">
            <div>
              <label for="company">Company Name</label>
              <input id="company" name="company" class="input" required value="<?php echo h($old['company']); ?>">
            </div>
            <div>
              <label for="email">Company Email</label>
              <input id="email" name="email" class="input" required value="<?php echo h($old['email']); ?>">
            </div>
          </div>

          <div style="margin-top:12px;">
            <label for="meeting_code">Meeting Code</label>
            <input id="meeting_code" name="meeting_code" class="input" required value="<?php echo h($old['meeting_code']); ?>">
          </div>

          <div class="grid" style="margin-top:12px;">
            <div>
              <label for="tz">Timezone (organizer)</label>

              <select id="tz" name="tz" class="input tz-select" required data-posted="<?php echo $_SERVER['REQUEST_METHOD'] === 'POST' ? '1' : '0'; ?>" data-tz="<?php echo h($old['tz']); ?>">

                <optgroup label="Common timezones">
                  <option value='UTC'<?php echo $old['tz'] === 'UTC' ? ' selected' : ''; ?>>(UTC+00:00) UTC</option>
                  <option value='Africa/Lagos'<?php echo $old['tz'] === 'Africa/Lagos' ? ' selected' : ''; ?>>(UTC+01:00) Africa/Lagos</option>
                  <option value='Europe/London'<?php echo $old['tz'] === 'Europe/London' ? ' selected' : ''; ?>>(UTC+00:00) Europe/London</option>
                  <option value='Europe/Berlin'<?php echo $old['tz'] === 'Europe/Berlin' ? ' selected' : ''; ?>>(UTC+01:00) Europe/Berlin</option>
                  <option value='America/New_York'<?php echo $old['tz'] === 'America/New_York' ? ' selected' : ''; ?>>(UTC-05:00) America/New_York</option>
                  <option value='Asia/Dubai'<?php echo $old['tz'] === 'Asia/Dubai' ? ' selected' : ''; ?>>(UTC+04:00) Asia/Dubai</option>
                  <option value='Asia/Tokyo'<?php echo $old['tz'] === 'Asia/Tokyo' ? ' selected' : ''; ?>>(UTC+09:00) Asia/Tokyo</option>
                </optgroup>

                <optgroup label="All timezones">
                  <option value="Etc/GMT+12">
                    (UTC-12:00) Etc/GMT+12 </option>
                  <option value="Etc/GMT+11">
                    (UTC-11:00) Etc/GMT+11 </option>
                  <option value="Pacific/Midway">
                    (UTC-11:00) Pacific/Midway </option>
                  <option value="Pacific/Niue">
                    (UTC-11:00) Pacific/Niue </option>
                  <option value="Pacific/Pago_Pago">
                    (UTC-11:00) Pacific/Pago_Pago </option>
                  <option value="Pacific/Samoa">
                    (UTC-11:00) Pacific/Samoa </option>
                  <option value="America/Adak">
                    (UTC-10:00) America/Adak </option>
                  <option value="America/Atka">
                    (UTC-10:00) America/Atka </option>
                  <option value="Etc/GMT+10">
                    (UTC-10:00) Etc/GMT+10 </option>
                  <option value="HST">
                    (UTC-10:00) HST </option>
                  <option value="Pacific/Honolulu">
                    (UTC-10:00) Pacific/Honolulu </option>
                  <option value="Pacific/Johnston">
                    (UTC-10:00) Pacific/Johnston </option>
                  <option value="Pacific/Rarotonga">
                    (UTC-10:00) Pacific/Rarotonga </option>
                  <option value="Pacific/Tahiti">
                    (UTC-10:00) Pacific/Tahiti </option>
                  <option value="Pacific/Marquesas">
                    (UTC-09:30) Pacific/Marquesas </option>
                  <option value="America/Anchorage">
                    (UTC-09:00) America/Anchorage </option>
                  <option value="America/Juneau">
                    (UTC-09:00) America/Juneau </option>
                  <option value="America/Metlakatla">
                    (UTC-09:00) America/Metlakatla </option>
                  <option value="America/Nome">
                    (UTC-09:00) America/Nome </option>
                  <option value="America/Sitka">
                    (UTC-09:00) America/Sitka </option>
                  <option value="America/Yakutat">
                    (UTC-09:00) America/Yakutat </option>
                  <option value="Etc/GMT+9">
                    (UTC-09:00) Etc/GMT+9 </option>
                  <option value="Pacific/Gambier">
                    (UTC-09:00) Pacific/Gambier </option>
                  <option value="America/Ensenada">
                    (UTC-08:00) America/Ensenada </option>
                  <option value="America/Los_Angeles">
                    (UTC-08:00) America/Los_Angeles </option>
                  <option value="America/Santa_Isabel">
                    (UTC-08:00) America/Santa_Isabel </option>
                  <option value="America/Tijuana">
                    (UTC-08:00) America/Tijuana </option>
                  <option value="Etc/GMT+8">
                    (UTC-08:00) Etc/GMT+8 </option>
                  <option value="Pacific/Pitcairn">
                    (UTC-08:00) Pacific/Pitcairn </option>
                  <option value="PST8PDT">
                    (UTC-08:00) PST8PDT </option>
                  <option value="America/Boise">
                    (UTC-07:00) America/Boise </option>
                  <option value="America/Cambridge_Bay">
                    (UTC-07:00) America/Cambridge_Bay </option>
                  <option value="America/Ciudad_Juarez">
                    (UTC-07:00) America/Ciudad_Juarez </option>
                  <option value="America/Creston">
                    (UTC-07:00) America/Creston </option>
                  <option value="America/Dawson">
                    (UTC-07:00) America/Dawson </option>
                  <option value="America/Dawson_Creek">
                    (UTC-07:00) America/Dawson_Creek </option>
                  <option value="America/Denver">
                    (UTC-07:00) America/Denver </option>
                  <option value="America/Fort_Nelson">
                    (UTC-07:00) America/Fort_Nelson </option>
                  <option value="America/Hermosillo">
                    (UTC-07:00) America/Hermosillo </option>
                  <option value="America/Mazatlan">
                    (UTC-07:00) America/Mazatlan </option>
                  <option value="America/Phoenix">
                    (UTC-07:00) America/Phoenix </option>
                  <option value="America/Shiprock">
                    (UTC-07:00) America/Shiprock </option>
                  <option value="America/Vancouver">
                    (UTC-07:00) America/Vancouver </option>
                  <option value="America/Whitehorse">
                    (UTC-07:00) America/Whitehorse </option>
                  <option value="Etc/GMT+7">
                    (UTC-07:00) Etc/GMT+7 </option>
                  <option value="MST">
                    (UTC-07:00) MST </option>
                  <option value="MST7MDT">
                    (UTC-07:00) MST7MDT </option>
                  <option value="America/Bahia_Banderas">
                    (UTC-06:00) America/Bahia_Banderas </option>
                  <option value="America/Belize">
                    (UTC-06:00) America/Belize </option>
                  <option value="America/Chicago">
                    (UTC-06:00) America/Chicago </option>
                  <option value="America/Chihuahua">
                    (UTC-06:00) America/Chihuahua </option>
                  <option value="America/Costa_Rica">
                    (UTC-06:00) America/Costa_Rica </option>
                  <option value="America/Edmonton">
                    (UTC-06:00) America/Edmonton </option>
                  <option value="America/El_Salvador">
                    (UTC-06:00) America/El_Salvador </option>
                  <option value="America/Guatemala">
                    (UTC-06:00) America/Guatemala </option>
                  <option value="America/Indiana/Knox">
                    (UTC-06:00) America/Indiana/Knox </option>
                  <option value="America/Indiana/Tell_City">
                    (UTC-06:00) America/Indiana/Tell_City </option>
                  <option value="America/Inuvik">
                    (UTC-06:00) America/Inuvik </option>
                  <option value="America/Managua">
                    (UTC-06:00) America/Managua </option>
                  <option value="America/Matamoros">
                    (UTC-06:00) America/Matamoros </option>
                  <option value="America/Menominee">
                    (UTC-06:00) America/Menominee </option>
                  <option value="America/Merida">
                    (UTC-06:00) America/Merida </option>
                  <option value="America/Mexico_City">
                    (UTC-06:00) America/Mexico_City </option>
                  <option value="America/Monterrey">
                    (UTC-06:00) America/Monterrey </option>
                  <option value="America/North_Dakota/Beulah">
                    (UTC-06:00) America/North_Dakota/Beulah </option>
                  <option value="America/North_Dakota/Center">
                    (UTC-06:00) America/North_Dakota/Center </option>
                  <option value="America/North_Dakota/New_Salem">
                    (UTC-06:00) America/North_Dakota/New_Salem </option>
                  <option value="America/Ojinaga">
                    (UTC-06:00) America/Ojinaga </option>
                  <option value="America/Rankin_Inlet">
                    (UTC-06:00) America/Rankin_Inlet </option>
                  <option value="America/Regina">
                    (UTC-06:00) America/Regina </option>
                  <option value="America/Resolute">
                    (UTC-06:00) America/Resolute </option>
                  <option value="America/Swift_Current">
                    (UTC-06:00) America/Swift_Current </option>
                  <option value="America/Tegucigalpa">
                    (UTC-06:00) America/Tegucigalpa </option>
                  <option value="America/Yellowknife">
                    (UTC-06:00) America/Yellowknife </option>
                  <option value="CST6CDT">
                    (UTC-06:00) CST6CDT </option>
                  <option value="Etc/GMT+6">
                    (UTC-06:00) Etc/GMT+6 </option>
                  <option value="Pacific/Galapagos">
                    (UTC-06:00) Pacific/Galapagos </option>
                  <option value="America/Atikokan">
                    (UTC-05:00) America/Atikokan </option>
                  <option value="America/Bogota">
                    (UTC-05:00) America/Bogota </option>
                  <option value="America/Cancun">
                    (UTC-05:00) America/Cancun </option>
                  <option value="America/Cayman">
                    (UTC-05:00) America/Cayman </option>
                  <option value="America/Coral_Harbour">
                    (UTC-05:00) America/Coral_Harbour </option>
                  <option value="America/Detroit">
                    (UTC-05:00) America/Detroit </option>
                  <option value="America/Eirunepe">
                    (UTC-05:00) America/Eirunepe </option>
                  <option value="America/Grand_Turk">
                    (UTC-05:00) America/Grand_Turk </option>
                  <option value="America/Guayaquil">
                    (UTC-05:00) America/Guayaquil </option>
                  <option value="America/Havana">
                    (UTC-05:00) America/Havana </option>
                  <option value="America/Indiana/Indianapolis">
                    (UTC-05:00) America/Indiana/Indianapolis </option>
                  <option value="America/Indiana/Marengo">
                    (UTC-05:00) America/Indiana/Marengo </option>
                  <option value="America/Indiana/Petersburg">
                    (UTC-05:00) America/Indiana/Petersburg </option>
                  <option value="America/Indiana/Vevay">
                    (UTC-05:00) America/Indiana/Vevay </option>
                  <option value="America/Indiana/Vincennes">
                    (UTC-05:00) America/Indiana/Vincennes </option>
                  <option value="America/Indiana/Winamac">
                    (UTC-05:00) America/Indiana/Winamac </option>
                  <option value="America/Iqaluit">
                    (UTC-05:00) America/Iqaluit </option>
                  <option value="America/Jamaica">
                    (UTC-05:00) America/Jamaica </option>
                  <option value="America/Kentucky/Louisville">
                    (UTC-05:00) America/Kentucky/Louisville </option>
                  <option value="America/Kentucky/Monticello">
                    (UTC-05:00) America/Kentucky/Monticello </option>
                  <option value="America/Lima">
                    (UTC-05:00) America/Lima </option>
                  <option value="America/Montreal">
                    (UTC-05:00) America/Montreal </option>
                  <option value="America/Nassau">
                    (UTC-05:00) America/Nassau </option>
                  <option value="America/New_York">
                    (UTC-05:00) America/New_York </option>
                  <option value="America/Nipigon">
                    (UTC-05:00) America/Nipigon </option>
                  <option value="America/Panama">
                    (UTC-05:00) America/Panama </option>
                  <option value="America/Pangnirtung">
                    (UTC-05:00) America/Pangnirtung </option>
                  <option value="America/Port-au-Prince">
                    (UTC-05:00) America/Port-au-Prince </option>
                  <option value="America/Porto_Acre">
                    (UTC-05:00) America/Porto_Acre </option>
                  <option value="America/Rainy_River">
                    (UTC-05:00) America/Rainy_River </option>
                  <option value="America/Rio_Branco">
                    (UTC-05:00) America/Rio_Branco </option>
                  <option value="America/Thunder_Bay">
                    (UTC-05:00) America/Thunder_Bay </option>
                  <option value="America/Toronto">
                    (UTC-05:00) America/Toronto </option>
                  <option value="America/Winnipeg">
                    (UTC-05:00) America/Winnipeg </option>
                  <option value="EST">
                    (UTC-05:00) EST </option>
                  <option value="EST5EDT">
                    (UTC-05:00) EST5EDT </option>
                  <option value="Etc/GMT+5">
                    (UTC-05:00) Etc/GMT+5 </option>
                  <option value="Pacific/Easter">
                    (UTC-05:00) Pacific/Easter </option>
                  <option value="America/Anguilla">
                    (UTC-04:00) America/Anguilla </option>
                  <option value="America/Antigua">
                    (UTC-04:00) America/Antigua </option>
                  <option value="America/Aruba">
                    (UTC-04:00) America/Aruba </option>
                  <option value="America/Barbados">
                    (UTC-04:00) America/Barbados </option>
                  <option value="America/Blanc-Sablon">
                    (UTC-04:00) America/Blanc-Sablon </option>
                  <option value="America/Boa_Vista">
                    (UTC-04:00) America/Boa_Vista </option>
                  <option value="America/Campo_Grande">
                    (UTC-04:00) America/Campo_Grande </option>
                  <option value="America/Caracas">
                    (UTC-04:00) America/Caracas </option>
                  <option value="America/Cuiaba">
                    (UTC-04:00) America/Cuiaba </option>
                  <option value="America/Curacao">
                    (UTC-04:00) America/Curacao </option>
                  <option value="America/Dominica">
                    (UTC-04:00) America/Dominica </option>
                  <option value="America/Glace_Bay">
                    (UTC-04:00) America/Glace_Bay </option>
                  <option value="America/Goose_Bay">
                    (UTC-04:00) America/Goose_Bay </option>
                  <option value="America/Grenada">
                    (UTC-04:00) America/Grenada </option>
                  <option value="America/Guadeloupe">
                    (UTC-04:00) America/Guadeloupe </option>
                  <option value="America/Guyana">
                    (UTC-04:00) America/Guyana </option>
                  <option value="America/Halifax">
                    (UTC-04:00) America/Halifax </option>
                  <option value="America/Kralendijk">
                    (UTC-04:00) America/Kralendijk </option>
                  <option value="America/La_Paz">
                    (UTC-04:00) America/La_Paz </option>
                  <option value="America/Lower_Princes">
                    (UTC-04:00) America/Lower_Princes </option>
                  <option value="America/Manaus">
                    (UTC-04:00) America/Manaus </option>
                  <option value="America/Marigot">
                    (UTC-04:00) America/Marigot </option>
                  <option value="America/Martinique">
                    (UTC-04:00) America/Martinique </option>
                  <option value="America/Moncton">
                    (UTC-04:00) America/Moncton </option>
                  <option value="America/Montserrat">
                    (UTC-04:00) America/Montserrat </option>
                  <option value="America/Port_of_Spain">
                    (UTC-04:00) America/Port_of_Spain </option>
                  <option value="America/Porto_Velho">
                    (UTC-04:00) America/Porto_Velho </option>
                  <option value="America/Puerto_Rico">
                    (UTC-04:00) America/Puerto_Rico </option>
                  <option value="America/Santo_Domingo">
                    (UTC-04:00) America/Santo_Domingo </option>
                  <option value="America/St_Barthelemy">
                    (UTC-04:00) America/St_Barthelemy </option>
                  <option value="America/St_Kitts">
                    (UTC-04:00) America/St_Kitts </option>
                  <option value="America/St_Lucia">
                    (UTC-04:00) America/St_Lucia </option>
                  <option value="America/St_Thomas">
                    (UTC-04:00) America/St_Thomas </option>
                  <option value="America/St_Vincent">
                    (UTC-04:00) America/St_Vincent </option>
                  <option value="America/Thule">
                    (UTC-04:00) America/Thule </option>
                  <option value="America/Tortola">
                    (UTC-04:00) America/Tortola </option>
                  <option value="America/Virgin">
                    (UTC-04:00) America/Virgin </option>
                  <option value="Atlantic/Bermuda">
                    (UTC-04:00) Atlantic/Bermuda </option>
                  <option value="Etc/GMT+4">
                    (UTC-04:00) Etc/GMT+4 </option>
                  <option value="America/St_Johns">
                    (UTC-03:30) America/St_Johns </option>
                  <option value="America/Araguaina">
                    (UTC-03:00) America/Araguaina </option>
                  <option value="America/Argentina/Buenos_Aires">
                    (UTC-03:00) America/Argentina/Buenos_Aires </option>
                  <option value="America/Argentina/Catamarca">
                    (UTC-03:00) America/Argentina/Catamarca </option>
                  <option value="America/Argentina/Cordoba">
                    (UTC-03:00) America/Argentina/Cordoba </option>
                  <option value="America/Argentina/Jujuy">
                    (UTC-03:00) America/Argentina/Jujuy </option>
                  <option value="America/Argentina/La_Rioja">
                    (UTC-03:00) America/Argentina/La_Rioja </option>
                  <option value="America/Argentina/Mendoza">
                    (UTC-03:00) America/Argentina/Mendoza </option>
                  <option value="America/Argentina/Rio_Gallegos">
                    (UTC-03:00) America/Argentina/Rio_Gallegos </option>
                  <option value="America/Argentina/Salta">
                    (UTC-03:00) America/Argentina/Salta </option>
                  <option value="America/Argentina/San_Juan">
                    (UTC-03:00) America/Argentina/San_Juan </option>
                  <option value="America/Argentina/San_Luis">
                    (UTC-03:00) America/Argentina/San_Luis </option>
                  <option value="America/Argentina/Tucuman">
                    (UTC-03:00) America/Argentina/Tucuman </option>
                  <option value="America/Argentina/Ushuaia">
                    (UTC-03:00) America/Argentina/Ushuaia </option>
                  <option value="America/Asuncion">
                    (UTC-03:00) America/Asuncion </option>
                  <option value="America/Bahia">
                    (UTC-03:00) America/Bahia </option>
                  <option value="America/Belem">
                    (UTC-03:00) America/Belem </option>
                  <option value="America/Cayenne">
                    (UTC-03:00) America/Cayenne </option>
                  <option value="America/Coyhaique">
                    (UTC-03:00) America/Coyhaique </option>
                  <option value="America/Fortaleza">
                    (UTC-03:00) America/Fortaleza </option>
                  <option value="America/Maceio">
                    (UTC-03:00) America/Maceio </option>
                  <option value="America/Miquelon">
                    (UTC-03:00) America/Miquelon </option>
                  <option value="America/Montevideo">
                    (UTC-03:00) America/Montevideo </option>
                  <option value="America/Paramaribo">
                    (UTC-03:00) America/Paramaribo </option>
                  <option value="America/Punta_Arenas">
                    (UTC-03:00) America/Punta_Arenas </option>
                  <option value="America/Recife">
                    (UTC-03:00) America/Recife </option>
                  <option value="America/Santarem">
                    (UTC-03:00) America/Santarem </option>
                  <option value="America/Santiago">
                    (UTC-03:00) America/Santiago </option>
                  <option value="America/Sao_Paulo">
                    (UTC-03:00) America/Sao_Paulo </option>
                  <option value="Antarctica/Palmer">
                    (UTC-03:00) Antarctica/Palmer </option>
                  <option value="Antarctica/Rothera">
                    (UTC-03:00) Antarctica/Rothera </option>
                  <option value="Atlantic/Stanley">
                    (UTC-03:00) Atlantic/Stanley </option>
                  <option value="Etc/GMT+3">
                    (UTC-03:00) Etc/GMT+3 </option>
                  <option value="America/Noronha">
                    (UTC-02:00) America/Noronha </option>
                  <option value="America/Nuuk">
                    (UTC-02:00) America/Nuuk </option>
                  <option value="America/Scoresbysund">
                    (UTC-02:00) America/Scoresbysund </option>
                  <option value="Atlantic/South_Georgia">
                    (UTC-02:00) Atlantic/South_Georgia </option>
                  <option value="Etc/GMT+2">
                    (UTC-02:00) Etc/GMT+2 </option>
                  <option value="Atlantic/Azores">
                    (UTC-01:00) Atlantic/Azores </option>
                  <option value="Atlantic/Cape_Verde">
                    (UTC-01:00) Atlantic/Cape_Verde </option>
                  <option value="Etc/GMT+1">
                    (UTC-01:00) Etc/GMT+1 </option>
                  <option value="Africa/Abidjan">
                    (UTC+00:00) Africa/Abidjan </option>
                  <option value="Africa/Accra">
                    (UTC+00:00) Africa/Accra </option>
                  <option value="Africa/Bamako">
                    (UTC+00:00) Africa/Bamako </option>
                  <option value="Africa/Banjul">
                    (UTC+00:00) Africa/Banjul </option>
                  <option value="Africa/Bissau">
                    (UTC+00:00) Africa/Bissau </option>
                  <option value="Africa/Casablanca">
                    (UTC+00:00) Africa/Casablanca </option>
                  <option value="Africa/Conakry">
                    (UTC+00:00) Africa/Conakry </option>
                  <option value="Africa/Dakar">
                    (UTC+00:00) Africa/Dakar </option>
                  <option value="Africa/El_Aaiun">
                    (UTC+00:00) Africa/El_Aaiun </option>
                  <option value="Africa/Freetown">
                    (UTC+00:00) Africa/Freetown </option>
                  <option value="Africa/Lome">
                    (UTC+00:00) Africa/Lome </option>
                  <option value="Africa/Monrovia">
                    (UTC+00:00) Africa/Monrovia </option>
                  <option value="Africa/Nouakchott">
                    (UTC+00:00) Africa/Nouakchott </option>
                  <option value="Africa/Ouagadougou">
                    (UTC+00:00) Africa/Ouagadougou </option>
                  <option value="Africa/Sao_Tome">
                    (UTC+00:00) Africa/Sao_Tome </option>
                  <option value="Africa/Timbuktu">
                    (UTC+00:00) Africa/Timbuktu </option>
                  <option value="America/Danmarkshavn">
                    (UTC+00:00) America/Danmarkshavn </option>
                  <option value="Antarctica/Troll">
                    (UTC+00:00) Antarctica/Troll </option>
                  <option value="Atlantic/Canary">
                    (UTC+00:00) Atlantic/Canary </option>
                  <option value="Atlantic/Faroe">
                    (UTC+00:00) Atlantic/Faroe </option>
                  <option value="Atlantic/Madeira">
                    (UTC+00:00) Atlantic/Madeira </option>
                  <option value="Atlantic/Reykjavik">
                    (UTC+00:00) Atlantic/Reykjavik </option>
                  <option value="Atlantic/St_Helena">
                    (UTC+00:00) Atlantic/St_Helena </option>
                  <option value="Etc/GMT">
                    (UTC+00:00) Etc/GMT </option>
                  <option value="Etc/GMT+0">
                    (UTC+00:00) Etc/GMT+0 </option>
                  <option value="Etc/GMT-0">
                    (UTC+00:00) Etc/GMT-0 </option>
                  <option value="Etc/GMT0">
                    (UTC+00:00) Etc/GMT0 </option>
                  <option value="Etc/Greenwich">
                    (UTC+00:00) Etc/Greenwich </option>
                  <option value="Etc/UCT">
                    (UTC+00:00) Etc/UCT </option>
                  <option value="Etc/Universal">
                    (UTC+00:00) Etc/Universal </option>
                  <option value="Etc/UTC">
                    (UTC+00:00) Etc/UTC </option>
                  <option value="Etc/Zulu">
                    (UTC+00:00) Etc/Zulu </option>
                  <option value="Europe/Belfast">
                    (UTC+00:00) Europe/Belfast </option>
                  <option value="Europe/Dublin">
                    (UTC+00:00) Europe/Dublin </option>
                  <option value="Europe/Guernsey">
                    (UTC+00:00) Europe/Guernsey </option>
                  <option value="Europe/Isle_of_Man">
                    (UTC+00:00) Europe/Isle_of_Man </option>
                  <option value="Europe/Jersey">
                    (UTC+00:00) Europe/Jersey </option>
                  <option value="Europe/Lisbon">
                    (UTC+00:00) Europe/Lisbon </option>
                  <option value="Europe/London">
                    (UTC+00:00) Europe/London </option>
                  <option value="Factory">
                    (UTC+00:00) Factory </option>
                  <option value="GMT">
                    (UTC+00:00) GMT </option>
                  <option value="UTC">
                    (UTC+00:00) UTC </option>
                  <option value="WET">
                    (UTC+00:00) WET </option>
                  <option value="Africa/Algiers">
                    (UTC+01:00) Africa/Algiers </option>
                  <option value="Africa/Bangui">
                    (UTC+01:00) Africa/Bangui </option>
                  <option value="Africa/Brazzaville">
                    (UTC+01:00) Africa/Brazzaville </option>
                  <option value="Africa/Ceuta">
                    (UTC+01:00) Africa/Ceuta </option>
                  <option value="Africa/Douala">
                    (UTC+01:00) Africa/Douala </option>
                  <option value="Africa/Kinshasa">
                    (UTC+01:00) Africa/Kinshasa </option>
                  <option value="Africa/Lagos"<?php echo $old['tz'] === 'Africa/Lagos' ? ' selected' : ''; ?>>
                    (UTC+01:00) Africa/Lagos </option>
                  <option value="Africa/Libreville">
                    (UTC+01:00) Africa/Libreville </option>
                  <option value="Africa/Luanda">
                    (UTC+01:00) Africa/Luanda </option>
                  <option value="Africa/Malabo">
                    (UTC+01:00) Africa/Malabo </option>
                  <option value="Africa/Ndjamena">
                    (UTC+01:00) Africa/Ndjamena </option>
                  <option value="Africa/Niamey">
                    (UTC+01:00) Africa/Niamey </option>
                  <option value="Africa/Porto-Novo">
                    (UTC+01:00) Africa/Porto-Novo </option>
                  <option value="Africa/Tunis">
                    (UTC+01:00) Africa/Tunis </option>
                  <option value="Arctic/Longyearbyen">
                    (UTC+01:00) Arctic/Longyearbyen </option>
                  <option value="Atlantic/Jan_Mayen">
                    (UTC+01:00) Atlantic/Jan_Mayen </option>
                  <option value="CET">
                    (UTC+01:00) CET </option>
                  <option value="Etc/GMT-1">
                    (UTC+01:00) Etc/GMT-1 </option>
                  <option value="Europe/Amsterdam">
                    (UTC+01:00) Europe/Amsterdam </option>
                  <option value="Europe/Andorra">
                    (UTC+01:00) Europe/Andorra </option>
                  <option value="Europe/Belgrade">
                    (UTC+01:00) Europe/Belgrade </option>
                  <option value="Europe/Berlin">
                    (UTC+01:00) Europe/Berlin </option>
                  <option value="Europe/Bratislava">
                    (UTC+01:00) Europe/Bratislava </option>
                  <option value="Europe/Brussels">
                    (UTC+01:00) Europe/Brussels </option>
                  <option value="Europe/Budapest">
                    (UTC+01:00) Europe/Budapest </option>
                  <option value="Europe/Busingen">
                    (UTC+01:00) Europe/Busingen </option>
                  <option value="Europe/Copenhagen">
                    (UTC+01:00) Europe/Copenhagen </option>
                  <option value="Europe/Gibraltar">
                    (UTC+01:00) Europe/Gibraltar </option>
                  <option value="Europe/Ljubljana">
                    (UTC+01:00) Europe/Ljubljana </option>
                  <option value="Europe/Luxembourg">
                    (UTC+01:00) Europe/Luxembourg </option>
                  <option value="Europe/Madrid">
                    (UTC+01:00) Europe/Madrid </option>
                  <option value="Europe/Malta">
                    (UTC+01:00) Europe/Malta </option>
                  <option value="Europe/Monaco">
                    (UTC+01:00) Europe/Monaco </option>
                  <option value="Europe/Oslo">
                    (UTC+01:00) Europe/Oslo </option>
                  <option value="Europe/Paris">
                    (UTC+01:00) Europe/Paris </option>
                  <option value="Europe/Podgorica">
                    (UTC+01:00) Europe/Podgorica </option>
                  <option value="Europe/Prague">
                    (UTC+01:00) Europe/Prague </option>
                  <option value="Europe/Rome">
                    (UTC+01:00) Europe/Rome </option>
                  <option value="Europe/San_Marino">
                    (UTC+01:00) Europe/San_Marino </option>
                  <option value="Europe/Sarajevo">
                    (UTC+01:00) Europe/Sarajevo </option>
                  <option value="Europe/Skopje">
                    (UTC+01:00) Europe/Skopje </option>
                  <option value="Europe/Stockholm">
                    (UTC+01:00) Europe/Stockholm </option>
                  <option value="Europe/Tirane">
                    (UTC+01:00) Europe/Tirane </option>
                  <option value="Europe/Vaduz">
                    (UTC+01:00) Europe/Vaduz </option>
                  <option value="Europe/Vatican">
                    (UTC+01:00) Europe/Vatican </option>
                  <option value="Europe/Vienna">
                    (UTC+01:00) Europe/Vienna </option>
                  <option value="Europe/Warsaw">
                    (UTC+01:00) Europe/Warsaw </option>
                  <option value="Europe/Zagreb">
                    (UTC+01:00) Europe/Zagreb </option>
                  <option value="Europe/Zurich">
                    (UTC+01:00) Europe/Zurich </option>
                  <option value="localtime">
                    (UTC+01:00) localtime </option>
                  <option value="MET">
                    (UTC+01:00) MET </option>
                  <option value="Africa/Blantyre">
                    (UTC+02:00) Africa/Blantyre </option>
                  <option value="Africa/Bujumbura">
                    (UTC+02:00) Africa/Bujumbura </option>
                  <option value="Africa/Cairo">
                    (UTC+02:00) Africa/Cairo </option>
                  <option value="Africa/Gaborone">
                    (UTC+02:00) Africa/Gaborone </option>
                  <option value="Africa/Harare">
                    (UTC+02:00) Africa/Harare </option>
                  <option value="Africa/Johannesburg">
                    (UTC+02:00) Africa/Johannesburg </option>
                  <option value="Africa/Juba">
                    (UTC+02:00) Africa/Juba </option>
                  <option value="Africa/Khartoum">
                    (UTC+02:00) Africa/Khartoum </option>
                  <option value="Africa/Kigali">
                    (UTC+02:00) Africa/Kigali </option>
                  <option value="Africa/Lubumbashi">
                    (UTC+02:00) Africa/Lubumbashi </option>
                  <option value="Africa/Lusaka">
                    (UTC+02:00) Africa/Lusaka </option>
                  <option value="Africa/Maputo">
                    (UTC+02:00) Africa/Maputo </option>
                  <option value="Africa/Maseru">
                    (UTC+02:00) Africa/Maseru </option>
                  <option value="Africa/Mbabane">
                    (UTC+02:00) Africa/Mbabane </option>
                  <option value="Africa/Tripoli">
                    (UTC+02:00) Africa/Tripoli </option>
                  <option value="Africa/Windhoek">
                    (UTC+02:00) Africa/Windhoek </option>
                  <option value="Asia/Beirut">
                    (UTC+02:00) Asia/Beirut </option>
                  <option value="Asia/Famagusta">
                    (UTC+02:00) Asia/Famagusta </option>
                  <option value="Asia/Gaza">
                    (UTC+02:00) Asia/Gaza </option>
                  <option value="Asia/Hebron">
                    (UTC+02:00) Asia/Hebron </option>
                  <option value="Asia/Jerusalem">
                    (UTC+02:00) Asia/Jerusalem </option>
                  <option value="Asia/Nicosia">
                    (UTC+02:00) Asia/Nicosia </option>
                  <option value="Asia/Tel_Aviv">
                    (UTC+02:00) Asia/Tel_Aviv </option>
                  <option value="EET">
                    (UTC+02:00) EET </option>
                  <option value="Etc/GMT-2">
                    (UTC+02:00) Etc/GMT-2 </option>
                  <option value="Europe/Athens">
                    (UTC+02:00) Europe/Athens </option>
                  <option value="Europe/Bucharest">
                    (UTC+02:00) Europe/Bucharest </option>
                  <option value="Europe/Chisinau">
                    (UTC+02:00) Europe/Chisinau </option>
                  <option value="Europe/Helsinki">
                    (UTC+02:00) Europe/Helsinki </option>
                  <option value="Europe/Kaliningrad">
                    (UTC+02:00) Europe/Kaliningrad </option>
                  <option value="Europe/Kyiv">
                    (UTC+02:00) Europe/Kyiv </option>
                  <option value="Europe/Mariehamn">
                    (UTC+02:00) Europe/Mariehamn </option>
                  <option value="Europe/Nicosia">
                    (UTC+02:00) Europe/Nicosia </option>
                  <option value="Europe/Riga">
                    (UTC+02:00) Europe/Riga </option>
                  <option value="Europe/Sofia">
                    (UTC+02:00) Europe/Sofia </option>
                  <option value="Europe/Tallinn">
                    (UTC+02:00) Europe/Tallinn </option>
                  <option value="Europe/Tiraspol">
                    (UTC+02:00) Europe/Tiraspol </option>
                  <option value="Europe/Vilnius">
                    (UTC+02:00) Europe/Vilnius </option>
                  <option value="Africa/Addis_Ababa">
                    (UTC+03:00) Africa/Addis_Ababa </option>
                  <option value="Africa/Asmara">
                    (UTC+03:00) Africa/Asmara </option>
                  <option value="Africa/Dar_es_Salaam">
                    (UTC+03:00) Africa/Dar_es_Salaam </option>
                  <option value="Africa/Djibouti">
                    (UTC+03:00) Africa/Djibouti </option>
                  <option value="Africa/Kampala">
                    (UTC+03:00) Africa/Kampala </option>
                  <option value="Africa/Mogadishu">
                    (UTC+03:00) Africa/Mogadishu </option>
                  <option value="Africa/Nairobi">
                    (UTC+03:00) Africa/Nairobi </option>
                  <option value="Antarctica/Syowa">
                    (UTC+03:00) Antarctica/Syowa </option>
                  <option value="Asia/Aden">
                    (UTC+03:00) Asia/Aden </option>
                  <option value="Asia/Amman">
                    (UTC+03:00) Asia/Amman </option>
                  <option value="Asia/Baghdad">
                    (UTC+03:00) Asia/Baghdad </option>
                  <option value="Asia/Bahrain">
                    (UTC+03:00) Asia/Bahrain </option>
                  <option value="Asia/Damascus">
                    (UTC+03:00) Asia/Damascus </option>
                  <option value="Asia/Istanbul">
                    (UTC+03:00) Asia/Istanbul </option>
                  <option value="Asia/Kuwait">
                    (UTC+03:00) Asia/Kuwait </option>
                  <option value="Asia/Qatar">
                    (UTC+03:00) Asia/Qatar </option>
                  <option value="Asia/Riyadh">
                    (UTC+03:00) Asia/Riyadh </option>
                  <option value="Etc/GMT-3">
                    (UTC+03:00) Etc/GMT-3 </option>
                  <option value="Europe/Istanbul">
                    (UTC+03:00) Europe/Istanbul </option>
                  <option value="Europe/Kirov">
                    (UTC+03:00) Europe/Kirov </option>
                  <option value="Europe/Minsk">
                    (UTC+03:00) Europe/Minsk </option>
                  <option value="Europe/Moscow">
                    (UTC+03:00) Europe/Moscow </option>
                  <option value="Europe/Simferopol">
                    (UTC+03:00) Europe/Simferopol </option>
                  <option value="Europe/Volgograd">
                    (UTC+03:00) Europe/Volgograd </option>
                  <option value="Indian/Antananarivo">
                    (UTC+03:00) Indian/Antananarivo </option>
                  <option value="Indian/Comoro">
                    (UTC+03:00) Indian/Comoro </option>
                  <option value="Indian/Mayotte">
                    (UTC+03:00) Indian/Mayotte </option>
                  <option value="Asia/Tehran">
                    (UTC+03:30) Asia/Tehran </option>
                  <option value="Asia/Baku">
                    (UTC+04:00) Asia/Baku </option>
                  <option value="Asia/Dubai">
                    (UTC+04:00) Asia/Dubai </option>
                  <option value="Asia/Muscat">
                    (UTC+04:00) Asia/Muscat </option>
                  <option value="Asia/Tbilisi">
                    (UTC+04:00) Asia/Tbilisi </option>
                  <option value="Asia/Yerevan">
                    (UTC+04:00) Asia/Yerevan </option>
                  <option value="Etc/GMT-4">
                    (UTC+04:00) Etc/GMT-4 </option>
                  <option value="Europe/Astrakhan">
                    (UTC+04:00) Europe/Astrakhan </option>
                  <option value="Europe/Samara">
                    (UTC+04:00) Europe/Samara </option>
                  <option value="Europe/Saratov">
                    (UTC+04:00) Europe/Saratov </option>
                  <option value="Europe/Ulyanovsk">
                    (UTC+04:00) Europe/Ulyanovsk </option>
                  <option value="Indian/Mahe">
                    (UTC+04:00) Indian/Mahe </option>
                  <option value="Indian/Mauritius">
                    (UTC+04:00) Indian/Mauritius </option>
                  <option value="Indian/Reunion">
                    (UTC+04:00) Indian/Reunion </option>
                  <option value="Asia/Kabul">
                    (UTC+04:30) Asia/Kabul </option>
                  <option value="Antarctica/Mawson">
                    (UTC+05:00) Antarctica/Mawson </option>
                  <option value="Antarctica/Vostok">
                    (UTC+05:00) Antarctica/Vostok </option>
                  <option value="Asia/Almaty">
                    (UTC+05:00) Asia/Almaty </option>
                  <option value="Asia/Aqtau">
                    (UTC+05:00) Asia/Aqtau </option>
                  <option value="Asia/Aqtobe">
                    (UTC+05:00) Asia/Aqtobe </option>
                  <option value="Asia/Ashgabat">
                    (UTC+05:00) Asia/Ashgabat </option>
                  <option value="Asia/Atyrau">
                    (UTC+05:00) Asia/Atyrau </option>
                  <option value="Asia/Dushanbe">
                    (UTC+05:00) Asia/Dushanbe </option>
                  <option value="Asia/Karachi">
                    (UTC+05:00) Asia/Karachi </option>
                  <option value="Asia/Oral">
                    (UTC+05:00) Asia/Oral </option>
                  <option value="Asia/Qostanay">
                    (UTC+05:00) Asia/Qostanay </option>
                  <option value="Asia/Qyzylorda">
                    (UTC+05:00) Asia/Qyzylorda </option>
                  <option value="Asia/Samarkand">
                    (UTC+05:00) Asia/Samarkand </option>
                  <option value="Asia/Tashkent">
                    (UTC+05:00) Asia/Tashkent </option>
                  <option value="Asia/Yekaterinburg">
                    (UTC+05:00) Asia/Yekaterinburg </option>
                  <option value="Etc/GMT-5">
                    (UTC+05:00) Etc/GMT-5 </option>
                  <option value="Indian/Kerguelen">
                    (UTC+05:00) Indian/Kerguelen </option>
                  <option value="Indian/Maldives">
                    (UTC+05:00) Indian/Maldives </option>
                  <option value="Asia/Colombo">
                    (UTC+05:30) Asia/Colombo </option>
                  <option value="Asia/Kolkata">
                    (UTC+05:30) Asia/Kolkata </option>
                  <option value="Asia/Kathmandu">
                    (UTC+05:45) Asia/Kathmandu </option>
                  <option value="Asia/Bishkek">
                    (UTC+06:00) Asia/Bishkek </option>
                  <option value="Asia/Dhaka">
                    (UTC+06:00) Asia/Dhaka </option>
                  <option value="Asia/Kashgar">
                    (UTC+06:00) Asia/Kashgar </option>
                  <option value="Asia/Omsk">
                    (UTC+06:00) Asia/Omsk </option>
                  <option value="Asia/Thimphu">
                    (UTC+06:00) Asia/Thimphu </option>
                  <option value="Asia/Urumqi">
                    (UTC+06:00) Asia/Urumqi </option>
                  <option value="Etc/GMT-6">
                    (UTC+06:00) Etc/GMT-6 </option>
                  <option value="Indian/Chagos">
                    (UTC+06:00) Indian/Chagos </option>
                  <option value="Asia/Yangon">
                    (UTC+06:30) Asia/Yangon </option>
                  <option value="Indian/Cocos">
                    (UTC+06:30) Indian/Cocos </option>
                  <option value="Antarctica/Davis">
                    (UTC+07:00) Antarctica/Davis </option>
                  <option value="Asia/Bangkok">
                    (UTC+07:00) Asia/Bangkok </option>
                  <option value="Asia/Barnaul">
                    (UTC+07:00) Asia/Barnaul </option>
                  <option value="Asia/Ho_Chi_Minh">
                    (UTC+07:00) Asia/Ho_Chi_Minh </option>
                  <option value="Asia/Hovd">
                    (UTC+07:00) Asia/Hovd </option>
                  <option value="Asia/Jakarta">
                    (UTC+07:00) Asia/Jakarta </option>
                  <option value="Asia/Krasnoyarsk">
                    (UTC+07:00) Asia/Krasnoyarsk </option>
                  <option value="Asia/Novokuznetsk">
                    (UTC+07:00) Asia/Novokuznetsk </option>
                  <option value="Asia/Novosibirsk">
                    (UTC+07:00) Asia/Novosibirsk </option>
                  <option value="Asia/Phnom_Penh">
                    (UTC+07:00) Asia/Phnom_Penh </option>
                  <option value="Asia/Pontianak">
                    (UTC+07:00) Asia/Pontianak </option>
                  <option value="Asia/Tomsk">
                    (UTC+07:00) Asia/Tomsk </option>
                  <option value="Asia/Vientiane">
                    (UTC+07:00) Asia/Vientiane </option>
                  <option value="Etc/GMT-7">
                    (UTC+07:00) Etc/GMT-7 </option>
                  <option value="Indian/Christmas">
                    (UTC+07:00) Indian/Christmas </option>
                  <option value="Antarctica/Casey">
                    (UTC+08:00) Antarctica/Casey </option>
                  <option value="Asia/Brunei">
                    (UTC+08:00) Asia/Brunei </option>
                  <option value="Asia/Choibalsan">
                    (UTC+08:00) Asia/Choibalsan </option>
                  <option value="Asia/Chongqing">
                    (UTC+08:00) Asia/Chongqing </option>
                  <option value="Asia/Harbin">
                    (UTC+08:00) Asia/Harbin </option>
                  <option value="Asia/Hong_Kong">
                    (UTC+08:00) Asia/Hong_Kong </option>
                  <option value="Asia/Irkutsk">
                    (UTC+08:00) Asia/Irkutsk </option>
                  <option value="Asia/Kuala_Lumpur">
                    (UTC+08:00) Asia/Kuala_Lumpur </option>
                  <option value="Asia/Kuching">
                    (UTC+08:00) Asia/Kuching </option>
                  <option value="Asia/Macau">
                    (UTC+08:00) Asia/Macau </option>
                  <option value="Asia/Makassar">
                    (UTC+08:00) Asia/Makassar </option>
                  <option value="Asia/Manila">
                    (UTC+08:00) Asia/Manila </option>
                  <option value="Asia/Shanghai">
                    (UTC+08:00) Asia/Shanghai </option>
                  <option value="Asia/Singapore">
                    (UTC+08:00) Asia/Singapore </option>
                  <option value="Asia/Taipei">
                    (UTC+08:00) Asia/Taipei </option>
                  <option value="Asia/Ulaanbaatar">
                    (UTC+08:00) Asia/Ulaanbaatar </option>
                  <option value="Australia/Perth">
                    (UTC+08:00) Australia/Perth </option>
                  <option value="Etc/GMT-8">
                    (UTC+08:00) Etc/GMT-8 </option>
                  <option value="Australia/Eucla">
                    (UTC+08:45) Australia/Eucla </option>
                  <option value="Asia/Chita">
                    (UTC+09:00) Asia/Chita </option>
                  <option value="Asia/Dili">
                    (UTC+09:00) Asia/Dili </option>
                  <option value="Asia/Jayapura">
                    (UTC+09:00) Asia/Jayapura </option>
                  <option value="Asia/Khandyga">
                    (UTC+09:00) Asia/Khandyga </option>
                  <option value="Asia/Pyongyang">
                    (UTC+09:00) Asia/Pyongyang </option>
                  <option value="Asia/Seoul">
                    (UTC+09:00) Asia/Seoul </option>
                  <option value="Asia/Tokyo">
                    (UTC+09:00) Asia/Tokyo </option>
                  <option value="Asia/Yakutsk">
                    (UTC+09:00) Asia/Yakutsk </option>
                  <option value="Etc/GMT-9">
                    (UTC+09:00) Etc/GMT-9 </option>
                  <option value="Pacific/Palau">
                    (UTC+09:00) Pacific/Palau </option>
                  <option value="Australia/Darwin">
                    (UTC+09:30) Australia/Darwin </option>
                  <option value="Antarctica/DumontDUrville">
                    (UTC+10:00) Antarctica/DumontDUrville </option>
                  <option value="Asia/Ust-Nera">
                    (UTC+10:00) Asia/Ust-Nera </option>
                  <option value="Asia/Vladivostok">
                    (UTC+10:00) Asia/Vladivostok </option>
                  <option value="Australia/Brisbane">
                    (UTC+10:00) Australia/Brisbane </option>
                  <option value="Australia/Lindeman">
                    (UTC+10:00) Australia/Lindeman </option>
                  <option value="Etc/GMT-10">
                    (UTC+10:00) Etc/GMT-10 </option>
                  <option value="Pacific/Chuuk">
                    (UTC+10:00) Pacific/Chuuk </option>
                  <option value="Pacific/Guam">
                    (UTC+10:00) Pacific/Guam </option>
                  <option value="Pacific/Port_Moresby">
                    (UTC+10:00) Pacific/Port_Moresby </option>
                  <option value="Pacific/Saipan">
                    (UTC+10:00) Pacific/Saipan </option>
                  <option value="Pacific/Yap">
                    (UTC+10:00) Pacific/Yap </option>
                  <option value="Australia/Adelaide">
                    (UTC+10:30) Australia/Adelaide </option>
                  <option value="Australia/Broken_Hill">
                    (UTC+10:30) Australia/Broken_Hill </option>
                  <option value="Australia/Yancowinna">
                    (UTC+10:30) Australia/Yancowinna </option>
                  <option value="Antarctica/Macquarie">
                    (UTC+11:00) Antarctica/Macquarie </option>
                  <option value="Asia/Magadan">
                    (UTC+11:00) Asia/Magadan </option>
                  <option value="Asia/Sakhalin">
                    (UTC+11:00) Asia/Sakhalin </option>
                  <option value="Asia/Srednekolymsk">
                    (UTC+11:00) Asia/Srednekolymsk </option>
                  <option value="Australia/Canberra">
                    (UTC+11:00) Australia/Canberra </option>
                  <option value="Australia/Currie">
                    (UTC+11:00) Australia/Currie </option>
                  <option value="Australia/Hobart">
                    (UTC+11:00) Australia/Hobart </option>
                  <option value="Australia/Lord_Howe">
                    (UTC+11:00) Australia/Lord_Howe </option>
                  <option value="Australia/Melbourne">
                    (UTC+11:00) Australia/Melbourne </option>
                  <option value="Australia/Sydney">
                    (UTC+11:00) Australia/Sydney </option>
                  <option value="Etc/GMT-11">
                    (UTC+11:00) Etc/GMT-11 </option>
                  <option value="Pacific/Bougainville">
                    (UTC+11:00) Pacific/Bougainville </option>
                  <option value="Pacific/Efate">
                    (UTC+11:00) Pacific/Efate </option>
                  <option value="Pacific/Guadalcanal">
                    (UTC+11:00) Pacific/Guadalcanal </option>
                  <option value="Pacific/Kosrae">
                    (UTC+11:00) Pacific/Kosrae </option>
                  <option value="Pacific/Noumea">
                    (UTC+11:00) Pacific/Noumea </option>
                  <option value="Pacific/Pohnpei">
                    (UTC+11:00) Pacific/Pohnpei </option>
                  <option value="Asia/Anadyr">
                    (UTC+12:00) Asia/Anadyr </option>
                  <option value="Asia/Kamchatka">
                    (UTC+12:00) Asia/Kamchatka </option>
                  <option value="Etc/GMT-12">
                    (UTC+12:00) Etc/GMT-12 </option>
                  <option value="Pacific/Fiji">
                    (UTC+12:00) Pacific/Fiji </option>
                  <option value="Pacific/Funafuti">
                    (UTC+12:00) Pacific/Funafuti </option>
                  <option value="Pacific/Kwajalein">
                    (UTC+12:00) Pacific/Kwajalein </option>
                  <option value="Pacific/Majuro">
                    (UTC+12:00) Pacific/Majuro </option>
                  <option value="Pacific/Nauru">
                    (UTC+12:00) Pacific/Nauru </option>
                  <option value="Pacific/Norfolk">
                    (UTC+12:00) Pacific/Norfolk </option>
                  <option value="Pacific/Tarawa">
                    (UTC+12:00) Pacific/Tarawa </option>
                  <option value="Pacific/Wake">
                    (UTC+12:00) Pacific/Wake </option>
                  <option value="Pacific/Wallis">
                    (UTC+12:00) Pacific/Wallis </option>
                  <option value="Antarctica/McMurdo">
                    (UTC+13:00) Antarctica/McMurdo </option>
                  <option value="Etc/GMT-13">
                    (UTC+13:00) Etc/GMT-13 </option>
                  <option value="Pacific/Apia">
                    (UTC+13:00) Pacific/Apia </option>
                  <option value="Pacific/Auckland">
                    (UTC+13:00) Pacific/Auckland </option>
                  <option value="Pacific/Fakaofo">
                    (UTC+13:00) Pacific/Fakaofo </option>
                  <option value="Pacific/Kanton">
                    (UTC+13:00) Pacific/Kanton </option>
                  <option value="Pacific/Tongatapu">
                    (UTC+13:00) Pacific/Tongatapu </option>
                  <option value="Pacific/Chatham">
                    (UTC+13:45) Pacific/Chatham </option>
                  <option value="Etc/GMT-14">
                    (UTC+14:00) Etc/GMT-14 </option>
                  <option value="Pacific/Kiritimati">
                    (UTC+14:00) Pacific/Kiritimati </option>
                </optgroup>

              </select>

              <!-- ✅ Live timezone preview -->
              <div id="tzPreview" class="note" style="margin-top:6px;"></div>
            </div>


            <div>
              <label for="start">Start (local to selected timezone)</label>
              <input id="start" name="start" class="input" type="datetime-local" required value="<?php echo h($old['start']); ?>" />
            </div>

            <div>
              <label for="end">End (local to selected timezone)</label>
              <input id="end" name="end" class="input" type="datetime-local" required value="<?php echo h($old['end']); ?>" />
            </div>
          </div>

          <!-- ADDED MASTER KEY FIELD -->
          <div style="margin-top:12px;">
            <label for="masterkey">Master Key</label>
            <input id="masterkey" name="masterkey" class="input" type="password" placeholder="Enter master key"
              required />
          </div>

          <div class="note">
            Times are securely converted to UTC and signed into the link. The link only works inside the defined window.
            <br>The generated link keeps backward compatibility with existing <span class="muted">requestID</span>
            decoders.
          </div>

          <div class="row" style="margin-top:12px;">
            <div id="link" class="readonly" aria-live="polite" title="Generated link will appear here"><?php echo h($generated_link); ?>
            </div>
            <button type="button" class="copy" id="copyBtn" aria-label="Copy">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="currentColor"
                  d="M8 8a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-7a2 2 0 0 1-2-2V8Zm-3 3h1v6a3 3 0 0 0 3 3h6v1H9a4 4 0 0 1-4-4v-6Z" />
              </svg>
              <span class="tip" id="tip">Copied</span>
            </button>
          </div>


          <div class="actions">
            <button id="gen" class="btn" type="submit">GENERATE LINK</button>
          </div>
        </form>
      </section>
    </main>

    <footer class="footer">© 2026 <a href="/cdn-cgi/l/email-protection" class="__cf_email__"
        data-cfemail="e6838897938f949f9083948f809fa6818b878f8ac885898b"></a> Enterprises. All
      rights reserved.</footer>
  </div>

  <script data-cfasync="false" src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>
  <script>
    const $ = (q, el = document) => el.querySelector(q);

    function showTip(btn) {
      btn.classList.add('show');
      setTimeout(() => btn.classList.remove('show'), 900);
    }

    /* ===============================
       COPY GENERATED LINK
    =============================== */
    const out = $('#link');
    const copy = $('#copyBtn');

    if (copy) {
      copy.addEventListener('click', async () => {
        const text = (out?.textContent || '').trim();
        if (!text) return;

        try {
          await navigator.clipboard.writeText(text);
          showTip(copy);
        } catch {
          const ta = document.createElement('textarea');
          ta.value = text;
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          ta.remove();
          showTip(copy);
        }
      });
    }

    /* ===============================
       AUTO DETECT USER TIMEZONE
    =============================== */
    (function () {
      const sel = $('#tz');
      if (!sel) return;

      const posted = sel.getAttribute('data-posted') === '1';
      const postedTz = sel.getAttribute('data-tz') || '';

      if (posted) {
        if (postedTz && sel.querySelector(`option[value="${postedTz}"]`)) {
          sel.value = postedTz;
        }
        return;
      }

      try {
        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz && sel.querySelector(`option[value="${tz}"]`)) {
          sel.value = tz;
        }
      } catch { }
    })();

    /* ===============================
       ELITE TIMEZONE SEARCH + PREVIEW
    =============================== */
    (function () {

      const tzSelect = document.getElementById('tz');
      if (!tzSelect) return;

      const ts = new TomSelect(tzSelect, {
        create: false,
        sortField: [{ field: "text", direction: "asc" }],
        maxOptions: 500,
        searchField: ["text", "value"],
        placeholder: "Search timezone, city or UTC offset..."
      });

      const preview = document.getElementById("tzPreview");

      function updatePreview() {
        const tz = tzSelect.value;
        if (!tz || !preview) return;

        try {
          const now = new Date().toLocaleString(undefined, {
            timeZone: tz,
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
          });

          preview.textContent =
            "Current time in selected timezone: " + now;
        } catch {
          preview.textContent = "";
        }
      }

      tzSelect.addEventListener('change', updatePreview);

      setTimeout(updatePreview, 100);

    })();

    /* ===============================
       DEBUG DETECTOR (YOUR ORIGINAL)
    =============================== */
    (function () {
      let o = false;
      const t0 = performance.now();

      const check = () => {
        const t = performance.now();
        if (t - t0 > 200 && !o) {
          o = true;
        }
      };

      setInterval(() => {
        debugger;
        check();
      }, 1500);
    })();
  </script>

</body>

</html>