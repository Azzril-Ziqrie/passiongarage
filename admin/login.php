<?php
require_once __DIR__ . '/_auth.php';

ddAdminStartSession();
$next  = ddAdminSafeNext($_GET['next'] ?? $_POST['next'] ?? '');
$error = '';

if (ddAdminIsLoggedIn()) { header('Location: ' . $next); exit; }

if (empty($_SESSION['login_csrf'])) $_SESSION['login_csrf'] = bin2hex(random_bytes(16));

// Belum ada password admin di database → halaman ini menjadi form "Create password".
$setupMode = ddAdminCurrentHash() === '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals((string)$_SESSION['login_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Session expired. Please try again.';
        $_SESSION['login_csrf'] = bin2hex(random_bytes(16));
    } elseif ($setupMode) {
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($new) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (strlen($new) > 72) {
            $error = 'Password must be 72 characters or fewer.';
        } elseif ($new !== $confirm) {
            $error = 'Password and confirmation do not match.';
        } elseif (ddAdminCurrentHash(true) !== '') {
            // Password sudah dibuat orang lain di sela waktu: kembali ke form login biasa.
            $setupMode = false;
            $error = 'An admin password already exists. Please sign in.';
        } else {
            $saveError = ddAdminSetPassword($new);
            if ($saveError === null) {
                ddAdminLoginOk();
                header('Location: ' . $next);
                exit;
            }
            $error = $saveError;
        }
    } else {
        $hash = ddAdminCurrentHash();
        if ($hash !== '' && password_verify((string)($_POST['password'] ?? ''), $hash)) {
            ddAdminClearFailures();
            ddAdminLoginOk();
            header('Location: ' . $next);
            exit;
        }
        usleep(500000); // perlambat tebak-tebakan
        $error = 'Incorrect password.';
    }
}

$host      = $_SERVER['HTTP_HOST'] ?? '';
$isLocal   = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) === 1;
$warnHttps = !ddAdminIsHttps() && !$isLocal;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title><?= $setupMode ? 'Create password' : 'Sign in' ?> — <?= htmlspecialchars(BRAND_NAME) ?> Admin</title>
  <style>
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;padding:20px}
    .box{width:100%;max-width:360px;border:1px solid #d8d5ce;background:#faf9f5;padding:34px 30px}
    .logo{display:block;height:46px;margin:0 auto 22px}
    .eyebrow{font-size:12px;text-transform:uppercase;letter-spacing:.7px;text-align:center;margin-bottom:22px}
    label{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;color:#333}
    input[type=password]{width:100%;height:46px;border:1px solid #d8d5ce;background:#fff;padding:0 14px;font-size:14px;outline:none}
    input[type=password]:focus{border-color:#111}
    button{width:100%;height:48px;margin-top:16px;border:1px solid #111;background:#111;color:#fff;text-transform:uppercase;font-size:12px;letter-spacing:.6px;cursor:pointer}
    button:hover{background:#000}
    .err{margin-bottom:16px;padding:12px 14px;background:#fff;border:1px solid #c0392b;color:#c0392b;font-size:13px}
    .warn{margin-top:16px;font-size:12px;color:#7a5b00;background:#fff8e1;border:1px solid #f0d98c;padding:10px 12px;line-height:1.5}
    .hint{margin:0 0 18px;font-size:13px;line-height:1.5;color:#444}
    .field + .field{margin-top:14px}
  </style>
  <link rel="stylesheet" href="admin-theme.css?v=1">
</head>
<body>
  <form class="box" method="POST" action="login.php" autocomplete="off">
    <div class="brand"><span class="brand__name"><?= htmlspecialchars(BRAND_NAME) ?></span></div>
    <?php if ($error !== ''): ?><div class="err" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= htmlspecialchars((string)$_SESSION['login_csrf']) ?>">
    <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">
<?php if ($setupMode): ?>
    <p class="hint">No admin password has been set yet. Create one now to secure the dashboard.</p>
    <div class="field">
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" autofocus required>
    </div>
    <div class="field">
      <label for="confirm_password">Confirm password</label>
      <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
    </div>
    <button type="submit">Create password</button>
<?php else: ?>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autofocus required>
    <button type="submit">Sign in</button>
<?php endif; ?>
    <?php if ($warnHttps): ?><div class="warn">This connection is not HTTPS. Open the admin over https:// so the password is encrypted.</div><?php endif; ?>
  </form>
</body>
</html>
