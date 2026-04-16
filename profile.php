<?php
/**
 * Profile Page — Buyer & Seller
 */
require_once '../check_session.php';
require_once '../db_connect.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user     = getLoggedInUser();
$nav_root = '../';
$success  = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']    ?? '');

    if (!$fullName || !$email) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        // Check email taken by someone else
        $s = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $s->bind_param('si', $email, $user['id']); $s->execute(); $s->store_result();
        if ($s->num_rows > 0) {
            $error = 'That email is already in use.';
        } else {
            $upd = $conn->prepare("UPDATE users SET full_name=?, email=? WHERE id=?");
            $upd->bind_param('ssi', $fullName, $email, $user['id']);
            if ($upd->execute()) {
                // Update session
                $_SESSION['user_name']  = $fullName;
                $_SESSION['user_email'] = $email;
                $user = getLoggedInUser();
                $success = 'Profile updated successfully!';
            } else {
                $error = 'Update failed. Please try again.';
            }
            $upd->close();
        }
        $s->close();
    }

    // Password change
    if (!$error && !empty($_POST['new_password'])) {
        require_once '../auth.php';
        $cur  = $_POST['current_password'] ?? '';
        $newp = $_POST['new_password']     ?? '';
        $conf = $_POST['confirm_password'] ?? '';

        $s = $conn->prepare("SELECT password FROM users WHERE id=?");
        $s->bind_param('i', $user['id']); $s->execute(); $s->bind_result($hashed); $s->fetch(); $s->close();

        if (!password_verify($cur, $hashed)) {
            $error = 'Current password is incorrect.';
        } elseif ($newp !== $conf) {
            $error = 'New passwords do not match.';
        } elseif (!validatePassword($newp)) {
            $error = 'New password must be 8+ chars with upper, lower, number, and special character.';
        } else {
            $newHash = password_hash($newp, PASSWORD_DEFAULT);
            $u = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $u->bind_param('si', $newHash, $user['id']); $u->execute(); $u->close();
            $success .= ' Password changed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profile — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<?php require_once '../includes/navbar.php'; ?>

<div style="background:var(--bg-soft);min-height:calc(100vh - 64px);padding:40px 0 80px;">
  <div class="container" style="max-width:720px;">
    <div class="page-header">
      <div class="breadcrumb"><a href="../index.php">Home</a><span>/</span>Profile</div>
      <h1>Account Settings</h1>
    </div>

    <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error)   ?></div><?php endif; ?>

    <!-- Profile card -->
    <div class="card" style="margin-bottom:20px;">
      <div style="display:flex;align-items:center;gap:20px;margin-bottom:28px;">
        <div class="avatar" style="width:72px;height:72px;font-size:28px;background:<?= $user['role']==='seller'?'var(--accent)':'var(--primary)' ?>;">
          <?= strtoupper(substr($user['full_name'],0,1)) ?>
        </div>
        <div>
          <div style="font-family:var(--font-head);font-size:22px;font-weight:700;"><?= htmlspecialchars($user['full_name']) ?></div>
          <div style="font-size:14px;color:var(--text-muted);"><?= htmlspecialchars($user['email']) ?></div>
          <span class="badge badge-<?= $user['role']==='seller'?'accent':'primary' ?> mt-1"><?= ucfirst($user['role']) ?></span>
        </div>
      </div>

      <form method="POST">
        <div class="grid-2" style="gap:16px;">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
        </div>

        <div class="separator"></div>
        <h4 style="font-family:var(--font-head);font-size:16px;margin-bottom:16px;">Change Password <span style="font-size:13px;font-weight:400;color:var(--text-muted);">(leave blank to keep current)</span></h4>

        <div class="grid-3" style="gap:16px;">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" placeholder="••••••••">
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="••••••••">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••">
          </div>
        </div>

        <div style="display:flex;gap:12px;align-items:center;">
          <button type="submit" class="btn btn-primary">Save Changes</button>
          <a href="<?= $user['role']==='seller' ? 'seller/dashboard.php' : 'buyer/dashboard.php' ?>" class="btn btn-ghost">Back to Dashboard</a>
        </div>
      </form>
    </div>

    <!-- Danger zone -->
    <div class="card" style="border-color:var(--danger);">
      <h4 style="font-family:var(--font-head);font-size:16px;color:var(--danger);margin-bottom:8px;">Danger Zone</h4>
      <p style="font-size:14px;color:var(--text-muted);margin-bottom:16px;">Once you delete your account, there is no going back. Please be certain.</p>
      <button onclick="alert('Account deletion is not available in demo mode.')" class="btn btn-danger btn-sm">Delete Account</button>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
</body>
</html>
