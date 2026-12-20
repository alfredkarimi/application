<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config.php';

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

$error = '';
$action = (string)($_GET['action'] ?? '');

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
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

$loggedIn = !empty($_SESSION['admin_logged_in']);
$flash = '';
$hasStatus = false;
if ($loggedIn) {
    try { $pdo->query('SELECT status FROM applications LIMIT 1'); $hasStatus = true; } catch (Throwable $e) { $hasStatus = false; }
}

if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $ref = trim((string)($_POST['reference_no'] ?? ''));
    $status = trim((string)($_POST['status'] ?? ''));
    $allowed = ['Pending', 'Approved', 'Rejected'];
    if (!$hasStatus) {
        $_SESSION['flash'] = 'Status column is missing. Run the ALTER TABLE commands in database.sql first.';
    } elseif ($ref !== '' && in_array($status, $allowed, true)) {
        $stmt = $pdo->prepare('UPDATE applications SET status = :status, reviewed_at = CASE WHEN :status2 = "Pending" THEN NULL ELSE CURRENT_TIMESTAMP END WHERE reference_no = :ref');
        $stmt->execute([':status' => $status, ':status2' => $status, ':ref' => $ref]);
        $_SESSION['flash'] = "Application {$ref} marked as {$status}.";
    } else {
        $_SESSION['flash'] = 'Invalid status update request.';
    }
    header('Location: admin.php');
    exit;
}
if ($loggedIn && isset($_SESSION['flash'])) { $flash = (string)$_SESSION['flash']; unset($_SESSION['flash']); }

if ($loggedIn && $action === 'export') {
    $select = $hasStatus
        ? 'SELECT reference_no, full_name, email, phone, application_date, location, ward, institution, admission_number, status, reviewed_at, national_id_file, voters_card_file, created_at FROM applications ORDER BY created_at DESC, id DESC'
        : 'SELECT reference_no, full_name, email, phone, application_date, location, ward, institution, admission_number, national_id_file, voters_card_file, created_at FROM applications ORDER BY created_at DESC, id DESC';
    $stmt = $pdo->query($select);
    $rows = $stmt->fetchAll();
    $filename = 'mukure_bursary_applications_' . date('Y-m-d_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
    echo '<html><head><meta charset="UTF-8"><style>';
    echo 'table{border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:11pt;}';
    echo 'th,td{border:1px solid #999;padding:6px 8px;vertical-align:top;}';
    echo 'th{background:#163a5c;color:#ffffff;font-weight:bold;} tr:nth-child(even){background:#f5f8fb;}';
    echo '</style></head><body>';
    echo '<h3>Mukure Ward Bursary Applications</h3>';
    echo '<p>Exported: ' . h(date('Y-m-d H:i:s')) . '</p>';
    echo '<table><thead><tr>';
    $headers = $hasStatus
        ? ['Reference No', 'Full Name', 'Email', 'Phone', 'Application Date', 'Location', 'Ward', 'Institution', 'Admission Number', 'Status', 'Reviewed At', 'National ID File', 'Voter Card File', 'Submitted At']
        : ['Reference No', 'Full Name', 'Email', 'Phone', 'Application Date', 'Location', 'Ward', 'Institution', 'Admission Number', 'National ID File', 'Voter Card File', 'Submitted At'];
    foreach ($headers as $col) echo '<th>' . h($col) . '</th>';
    echo '</tr></thead><tbody>';
    $keys = $hasStatus
        ? ['reference_no','full_name','email','phone','application_date','location','ward','institution','admission_number','status','reviewed_at','national_id_file','voters_card_file','created_at']
        : ['reference_no','full_name','email','phone','application_date','location','ward','institution','admission_number','national_id_file','voters_card_file','created_at'];
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($keys as $k) {
            $val = (string)($r[$k] ?? '');
            // prevent Excel formula injection
            if ($val !== '' && preg_match('/^[=\+\-@]/', $val)) $val = "'" . $val;
            echo '<td>' . h($val) . '</td>';
        }
        echo '</tr>';
    }
    if (!$rows) echo '<tr><td colspan="' . count($headers) . '">No applications found.</td></tr>';
    echo '</tbody></table></body></html>';
    exit;
}

$applications = [];
$total = 0;
$approved = 0;
$pending = 0;
if ($loggedIn) {
    $total = (int)$pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn();
    if ($hasStatus) {
        $approved = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'Approved'")->fetchColumn();
        $pending = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'Pending' OR status IS NULL OR status = ''")->fetchColumn();
        $stmt = $pdo->query('SELECT reference_no, full_name, email, phone, application_date, location, ward, institution, admission_number, status, reviewed_at, national_id_file, voters_card_file, created_at FROM applications ORDER BY created_at DESC, id DESC LIMIT 500');
    } else {
        $pending = $total;
        $stmt = $pdo->query("SELECT reference_no, full_name, email, phone, application_date, location, ward, institution, admission_number, 'Pending' AS status, NULL AS reviewed_at, national_id_file, voters_card_file, created_at FROM applications ORDER BY created_at DESC, id DESC LIMIT 500");
    }
    $applications = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#163a5c">
  <title>Admin Panel | Mukure Ward Bursary</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="index.css">
  <style>
    .admin-shell{max-width:1280px;margin:0 auto;padding:32px 24px 40px}
    .admin-top{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:24px}
    .admin-top h1{margin:0 0 6px;font-size:clamp(28px,4vw,38px);color:var(--navy);letter-spacing:-.6px}
    .admin-top p{margin:0;color:var(--ink-soft)}
    .admin-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    .btn{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:10px;border:1px solid transparent;font:inherit;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;transition:.18s ease}
    .btn-primary{background:linear-gradient(180deg,#1f4f78,#163a5c);color:#fff;box-shadow:0 6px 16px rgba(22,58,92,.18)}
    .btn-primary:hover{filter:brightness(1.04);transform:translateY(-1px)}
    .btn-ghost{background:#fff;color:var(--navy);border-color:#cfdbe6}
    .btn-ghost:hover{background:#f6f9fc}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px}
    .stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px;box-shadow:var(--shadow)}
    .stat-label{display:block;font-size:12px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:#6b7d90;margin-bottom:6px}
    .stat-value{font-size:30px;font-weight:700;color:var(--navy);line-height:1}
    .table-card{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);overflow:hidden}
    .table-head{padding:20px 24px;border-bottom:1px solid var(--line-light);display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap}
    .table-head h2{margin:0;font-size:18px;color:var(--navy)}
    .table-head p{margin:4px 0 0;font-size:13px;color:var(--ink-soft)}
    .table-wrap{overflow:auto}
    table{width:100%;border-collapse:collapse;min-width:1100px}
    th,td{padding:12px 14px;text-align:left;font-size:13px;border-bottom:1px solid #e8eef4;vertical-align:top}
    th{background:#f6f9fc;color:#3a5168;font-weight:700;position:sticky;top:0;white-space:nowrap}
    tr:hover td{background:#fafcfe}
    .ref{font-weight:700;color:var(--navy);white-space:nowrap}
    .muted{color:#7a8a9a}
    .empty{padding:40px 24px;text-align:center;color:var(--ink-soft)}
    .login-wrap{max-width:480px;margin:48px auto 0}
    .login-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:30px;box-shadow:var(--shadow)}
    .login-card h1{margin:0 0 8px;font-size:28px;color:var(--navy)}
    .login-card p{margin:0 0 24px;color:var(--ink-soft);font-size:14px}
    .login-card .field{margin-bottom:16px}
    .login-card .btn-primary{width:100%;justify-content:center;margin-top:8px}
    .alert{padding:12px 14px;border-radius:10px;background:#fdeeee;color:#a83f3f;border:1px solid #f2cdcd;font-size:14px;margin-bottom:18px}
    .flash{padding:12px 14px;border-radius:10px;background:#ecf7f2;color:#1f7a57;border:1px solid #cde8d9;font-size:14px;margin-bottom:18px}
    .status-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
    .status-pending{background:#fff6df;color:#9a6700;border:1px solid #f2dfae}
    .status-approved{background:#eaf7f1;color:#1f7a57;border:1px solid #cde8d9}
    .status-rejected{background:#fdeeee;color:#b54848;border:1px solid #f2cdcd}
    .row-actions{display:flex;gap:8px;flex-wrap:wrap}
    .inline-form{margin:0}
    .btn-mini{border:1px solid transparent;border-radius:7px;padding:7px 10px;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
    .btn-approve{background:#eaf7f1;color:#1f7a57;border-color:#bfe0cd}
    .btn-approve:hover{background:#dff1e8}
    .btn-reject{background:#fff5f5;color:#b54848;border-color:#efcdcd}
    .btn-reject:hover{background:#fdecec}
    .admin-note{margin-top:14px;font-size:12px;color:#728397;line-height:1.7}
    @media (max-width:700px){.admin-shell{padding:24px 16px}.admin-top{flex-direction:column}.admin-actions{width:100%}.admin-actions .btn{flex:1;justify-content:center}}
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
        <strong>Bursary Admin Panel</strong>
        <span class="header-subtitle">Review and export applicant records</span>
      </div>
      <?php if ($loggedIn): ?>
        <span class="secure-label"><span class="secure-dot"></span> Signed in as <?php echo h((string)($_SESSION['admin_user'] ?? 'admin')); ?></span>
      <?php else: ?>
        <span class="secure-label"><span class="secure-dot"></span> Administrator access</span>
      <?php endif; ?>
    </div>
  </header>

  <main class="admin-shell">
    <?php if (!$loggedIn): ?>
      <div class="login-wrap">
        <div class="login-card">
          <p class="eyebrow intro-eyebrow" style="margin:0 0 10px">ADMINISTRATOR</p>
          <h1>Sign in</h1>
          <p>Sign in to view bursary applicants and export records to Excel.</p>
          <?php if ($error): ?><div class="alert"><?php echo h($error); ?></div><?php endif; ?>
          <form method="post" action="admin.php" autocomplete="off">
            <div class="field">
              <label for="username">Username <span>*</span></label>
              <input type="text" id="username" name="username" required autocomplete="username">
            </div>
            <div class="field">
              <label for="password">Password <span>*</span></label>
              <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" name="login" value="1" class="btn btn-primary">Sign in to admin panel</button>
          </form>
          <p class="admin-note">Default starter login is set in <code>config.php</code>. Change the username and password hash before using this on a live server.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="admin-top">
        <div>
          <p class="eyebrow intro-eyebrow" style="margin:0 0 10px">APPLICATIONS</p>
          <h1>Applicant records</h1>
          <p>View submitted bursary applications and export them as an Excel-compatible file.</p>
        </div>
        <div class="admin-actions">
          <a class="btn btn-primary" href="admin.php?action=export">Export to Excel</a>
          <a class="btn btn-ghost" href="index.html">Open application form</a>
          <a class="btn btn-ghost" href="admin.php?action=logout">Log out</a>
        </div>
      </div>

      <?php if ($flash): ?><div class="flash"><?php echo h($flash); ?></div><?php endif; ?>

      <div class="stats">
        <div class="stat">
          <span class="stat-label">Total applications</span>
          <div class="stat-value"><?php echo number_format($total); ?></div>
        </div>
        <div class="stat">
          <span class="stat-label">Pending</span>
          <div class="stat-value"><?php echo number_format($pending); ?></div>
        </div>
        <div class="stat">
          <span class="stat-label">Approved</span>
          <div class="stat-value"><?php echo number_format($approved); ?></div>
        </div>
        <div class="stat">
          <span class="stat-label">Showing</span>
          <div class="stat-value"><?php echo number_format(count($applications)); ?></div>
        </div>
      </div>

      <div class="table-card">
        <div class="table-head">
          <div>
            <h2>Submitted applications</h2>
            <p>Review applicant details and approve or reject. Most recent submissions appear first.</p>
          </div>
        </div>
        <div class="table-wrap">
          <?php if (!$applications): ?>
            <div class="empty">No applications have been submitted yet.</div>
          <?php else: ?>
            <table>
              <thead>
                <tr>
                  <th>Reference</th>
                  <th>Full name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Date</th>
                  <th>Location</th>
                  <th>Ward</th>
                  <th>Institution</th>
                  <th>Admission No.</th>
                  <th>Status</th>
                  <th>Action</th>
                  <th>Submitted</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($applications as $a): ?>
                  <?php $status = (string)($a['status'] ?: 'Pending'); $slug = strtolower($status); ?>
                  <tr>
                    <td class="ref"><?php echo h((string)$a['reference_no']); ?></td>
                    <td><?php echo h((string)$a['full_name']); ?></td>
                    <td><?php echo h((string)$a['email']); ?></td>
                    <td><?php echo h((string)$a['phone']); ?></td>
                    <td><?php echo h((string)$a['application_date']); ?></td>
                    <td><?php echo h((string)$a['location']); ?></td>
                    <td><?php echo h((string)$a['ward']); ?></td>
                    <td><?php echo h((string)$a['institution']); ?></td>
                    <td><?php echo h((string)$a['admission_number']); ?></td>
                    <td><span class="status-pill status-<?php echo h($slug); ?>"><?php echo h($status); ?></span></td>
                    <td>
                      <div class="row-actions">
                        <form method="post" action="admin.php" class="inline-form">
                          <input type="hidden" name="reference_no" value="<?php echo h((string)$a['reference_no']); ?>">
                          <input type="hidden" name="status" value="Approved">
                          <button type="submit" name="update_status" value="1" class="btn-mini btn-approve">Approve</button>
                        </form>
                        <form method="post" action="admin.php" class="inline-form">
                          <input type="hidden" name="reference_no" value="<?php echo h((string)$a['reference_no']); ?>">
                          <input type="hidden" name="status" value="Rejected">
                          <button type="submit" name="update_status" value="1" class="btn-mini btn-reject">Reject</button>
                        </form>
                      </div>
                    </td>
                    <td><?php echo h((string)$a['created_at']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
