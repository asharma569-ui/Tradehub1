<?php
/**
 * Login Page
 */
require_once '../check_session.php';
require_once '../auth.php';
require_once '../db_connect.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getLoggedInUser();
    header('Location: ' . ($user['role'] === 'seller' ? 'seller/dashboard.php' : 'buyer/dashboard.php'));
    exit();
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    $result = loginUser($conn, $email, $password);

    if ($result['success']) {
        setUserSession($result['user']);
        $redirect = $_GET['redirect'] ?? '';
        if (!$redirect) {
            $redirect = $result['user']['role'] === 'seller'
                ? 'seller/dashboard.php'
                : 'buyer/dashboard.php';
        }
        header('Location: ' . $redirect);
        exit();
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">
      <img src="../logo.png" alt="TradeHub" style="width:32px;height:32px;object-fit:contain;">
      TradeHub
    </div>

    <h2 class="auth-title">Welcome back</h2>
    <p class="auth-sub">Sign in to your account to continue</p>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@company.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between;">
          Password
          <a href="#" style="font-size:12px;font-weight:400;">Forgot password?</a>
        </label>
        <div style="position:relative;">
          <input type="password" name="password" id="pwd" class="form-control" placeholder="••••••••" required>
          <button type="button" onclick="togglePwd()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">Sign In</button>
    </form>

    <div class="divider">or</div>

    <div style="text-align:center;font-size:14px;color:var(--text-muted);">
      Don't have an account? <a href="signup.php" style="font-weight:600;">Create one free</a>
    </div>

    <div style="margin-top:24px;padding:16px;background:var(--bg-soft);border-radius:var(--radius);font-size:13px;color:var(--text-muted);">
      <strong style="color:var(--text);">Test credentials:</strong><br>
      Seller: seller1@tradehub.com / password<br>
      Buyer: buyer1@tradehub.com / password
    </div>
  </div>
</div>
<script>
function togglePwd() {
  const p = document.getElementById('pwd');
  p.type = p.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
