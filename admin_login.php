<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config.php';

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $okUser = hash_equals(ADMIN_USERNAME, $user);
    $okPass = defined('ADMIN_PASSWORD_HASH') && password_verify($pass, ADMIN_PASSWORD_HASH);
    if ($okUser && $okPass) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $user;
        header('Location: admin.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#163a5c">
  <title>Admin Login | Mukure Ward Bursary</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="index.css">
  <style>
    .admin-shell{max-width:1280px;margin:0 auto;padding:32px 24px 40px}
    .login-wrap{max-width:480px;margin:48px auto 0}
    .login-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:30px;box-shadow:var(--shadow)}
    .login-card h1{margin:0 0 8px;font-size:28px;color:var(--navy)}
    .login-card p{margin:0 0 24px;color:var(--ink-soft);font-size:14px}
    .login-card .field{margin-bottom:16px}
    .login-card .btn-primary{width:100%;justify-content:center;margin-top:8px}
    .btn{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:10px;border:1px solid transparent;font:inherit;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;transition:.18s ease}
    .btn-primary{background:linear-gradient(180deg,#1f4f78,#163a5c);color:#fff;box-shadow:0 6px 16px rgba(22,58,92,.18)}
    .btn-primary:hover{filter:brightness(1.04);transform:translateY(-1px)}
    .alert{padding:12px 14px;border-radius:10px;background:#fdeeee;color:#a83f3f;border:1px solid #f2cdcd;font-size:14px;margin-bottom:18px}
    .admin-note{margin-top:14px;font-size:12px;color:#728397;line-height:1.7}
    .back-link{display:inline-flex;align-items:center;gap:8px;margin-bottom:18px;color:#5f7083;font-size:13px;font-weight:600;text-decoration:none}
    .back-link:hover{color:var(--navy)}
    @media (max-width:700px){.admin-shell{padding:24px 16px}}
  </style>
</head>
<body>
  <div class="page-bg" aria-hidden="true"></div>
  <header class="site-header">
    <div class="header-inner">
      <div class="brand-mark" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 0 2.5 2 6 2s6-2 6-2v-5"/></svg>
      </div>
      <div class="brand-copy">
        <span class="eyebrow">MUKURE WARD</span>
        <strong>Admin Login</strong>
        <span class="header-subtitle">Sign in to manage bursary applications</span>
      </div>
      <span class="secure-label"><span class="secure-dot"></span> Administrator access</span>
    </div>
  </header>

  <main class="admin-shell">
    <div class="login-wrap">
      <a class="back-link" href="index.html">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back to application form
      </a>
      <div class="login-card">
        <p class="eyebrow intro-eyebrow" style="margin:0 0 10px">ADMINISTRATOR</p>
        <h1>Sign in</h1>
        <p>Sign in to view applicant details, approve applications, and export records.</p>
        <?php if ($error): ?><div class="alert"><?php echo h($error); ?></div><?php endif; ?>
        <form method="post" action="admin_login.php" autocomplete="off">
          <div class="field">
            <label for="username">Username <span>*</span></label>
            <input type="text" id="username" name="username" required autocomplete="username" value="<?php echo h((string)($_POST['username'] ?? '')); ?>">
          </div>
          <div class="field">
            <label for="password">Password <span>*</span></label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
          </div>
          <button type="submit" class="btn btn-primary">Sign in to dashboard</button>
        </form>
        <p class="admin-note">Default starter login is set in <code>config.php</code>. Change the username and password hash before using this on a live server.</p>
      </div>
    </div>
  </main>
</body>
</html>
