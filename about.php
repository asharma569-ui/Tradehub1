<?php
require_once '../check_session.php';
$active_page = 'about';
$nav_root    = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>About — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<?php require_once '../includes/navbar.php'; ?>

<!-- Hero -->
<section style="background:linear-gradient(135deg,#1a40b8,#0f2980);padding:80px 72px;text-align:center;color:#fff;">
  <div class="badge badge-primary" style="margin-bottom:20px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3);color:#fff;">Our Story</div>
  <h1 style="font-size:48px;font-weight:800;margin-bottom:16px;">Connecting the World's<br>B2B Trade</h1>
  <p style="font-size:18px;opacity:.85;max-width:560px;margin:0 auto;">TradeHub was built with one mission: make global B2B commerce as simple and trustworthy as buying locally.</p>
</section>

<div class="page-wrapper" style="padding-top:64px;padding-bottom:80px;">
  <!-- Stats -->
  <div class="grid-4" style="margin-bottom:64px;">
    <?php foreach([['50K+','Verified Buyers'],['12K+','Global Suppliers'],['2.4M+','Products Listed'],['190+','Countries Served']] as [$v,$l]): ?>
    <div style="text-align:center;padding:32px;background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);">
      <div style="font-family:var(--font-head);font-size:40px;font-weight:800;color:var(--primary);"><?= $v ?></div>
      <div style="font-size:14px;color:var(--text-muted);margin-top:6px;"><?= $l ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Mission -->
  <div style="max-width:720px;margin:0 auto;text-align:center;margin-bottom:64px;">
    <div class="section-title">Our Mission</div>
    <p style="font-size:17px;color:var(--text-muted);margin-top:16px;line-height:1.8;">
      We believe that every business — no matter its size or location — should have access to a global marketplace. TradeHub removes barriers between buyers and suppliers, creating a level playing field where quality and trust win.
    </p>
  </div>

  <!-- Values -->
  <div class="grid-3" style="margin-bottom:64px;">
    <?php foreach([['🔒','Trust First','Every supplier is verified. Every transaction is protected.'],['⚡','Speed & Efficiency','From RFQ to delivery — faster than traditional sourcing.'],['🌍','Global Reach','190+ countries, multiple languages, 24/7 support.']] as [$icon,$title,$desc]): ?>
    <div style="padding:32px;background:var(--primary-bg);border-radius:var(--radius-lg);text-align:center;">
      <div style="font-size:40px;margin-bottom:16px;"><?= $icon ?></div>
      <h3 style="font-family:var(--font-head);font-size:20px;margin-bottom:10px;"><?= $title ?></h3>
      <p style="color:var(--text-muted);font-size:15px;margin:0;"><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- CTA -->
  <div style="text-align:center;background:linear-gradient(135deg,var(--primary),var(--primary-dark));padding:56px;border-radius:var(--radius-xl);color:#fff;">
    <h2 style="font-size:32px;margin-bottom:12px;">Ready to grow your business?</h2>
    <p style="opacity:.85;margin-bottom:28px;">Join thousands of businesses already trading on TradeHub.</p>
    <a href="signup.php" class="btn btn-xl" style="background:#fff;color:var(--primary);">Get Started Free</a>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
</body>
</html>
