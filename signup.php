<?php
/**
 * Signup Page
 */
require_once '../check_session.php';
require_once '../auth.php';
require_once '../db_connect.php';

if (isLoggedIn()) {
    $u = getLoggedInUser();
    header('Location: ' . ($u['role']==='seller' ? 'seller/dashboard.php' : 'buyer/dashboard.php'));
    exit();
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName  = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = trim($_POST['password']  ?? '');
    $confirm   = trim($_POST['confirm']   ?? '');
    $role      = trim($_POST['role']      ?? '');

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser($conn, $fullName, $email, $password, $role);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign Up — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card" style="max-width:520px;">
    <div class="auth-logo">
      <img src="../logo.png" alt="TradeHub" style="width:32px;height:32px;object-fit:contain;">
      TradeHub
    </div>

    <h2 class="auth-title">Create your account</h2>
    <p class="auth-sub">Join 50,000+ businesses on TradeHub</p>

    <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?> <a href="login.php">Login now →</a></div><?php endif; ?>

    <!-- Role selector -->
    <div class="role-toggle" id="roleToggle">
      <div class="role-btn <?= ($_POST['role']??'buyer')==='buyer' ? 'active' : '' ?>" onclick="selectRole('buyer')">
        <div class="role-icon">🛒</div>
        <div class="role-label">I'm a Buyer</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">Source products</div>
      </div>
      <div class="role-btn <?= ($_POST['role']??'')==='seller' ? 'active' : '' ?>" onclick="selectRole('seller')">
        <div class="role-icon">🏭</div>
        <div class="role-label">I'm a Seller</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">Grow your business</div>
      </div>
    </div>

    <form method="POST" novalidate>
      <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($_POST['role']??'buyer') ?>">

      <div class="grid-2" style="gap:16px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" placeholder="John Smith"
                 value="<?= htmlspecialchars($_POST['full_name']??'') ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="you@company.com"
                 value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
        </div>
      </div>

      <div class="grid-2" style="gap:16px;margin-top:16px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          <div class="form-hint">Min 8 chars, upper, lower, number, special</div>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm" class="form-control" placeholder="••••••••" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:24px;">Create Account</button>
    </form>

    <div style="text-align:center;font-size:14px;color:var(--text-muted);margin-top:20px;">
      Already have an account? <a href="login.php" style="font-weight:600;">Sign in</a>
    </div>

    <div style="text-align:center;font-size:12px;color:var(--text-light);margin-top:16px;">
      By creating an account you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
    </div>
  </div>
</div>
<script>
function selectRole(role) {
  document.getElementById('roleInput').value = role;
  document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
  event.currentTarget.classList.add('active');
}
</script>
</body>
</html>
