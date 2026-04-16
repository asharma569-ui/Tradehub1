<?php
/**
 * Shared Navbar — include this at top of every page
 * Usage: require_once ROOT . '/includes/navbar.php';
 * Set $active_page before including (e.g. $active_page = 'products';)
 */
if (!isset($active_page)) $active_page = '';
$user = getLoggedInUser();
$is_root = isset($nav_root) ? $nav_root : '../../';
?>
<nav class="navbar-tradehub">
  <a class="brand" href="<?= $is_root ?>index.php">
    <div class="brand-icon">
      <img src="<?= $is_root ?>logo.png" alt="TradeHub">
    </div>
    TradeHub
  </a>

  <div class="nav-search" style="max-width:340px; flex:1; margin:0 16px;">
    <input type="text" placeholder="Search products, suppliers…" id="navbar-search" autocomplete="off">
    <button onclick="doNavSearch()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    </button>
  </div>

  <div class="nav-links">
    <a href="<?= $is_root ?>pages/categoris.php" class="<?= $active_page==='products'?'active':'' ?>">Products</a>
    <a href="<?= $is_root ?>pages/suppliers.php" class="<?= $active_page==='suppliers'?'active':'' ?>">Suppliers</a>
    <a href="<?= $is_root ?>pages/rfq.php"       class="<?= $active_page==='rfq'?'active':'' ?>">Post RFQ</a>
    <a href="<?= $is_root ?>pages/about.php"     class="<?= $active_page==='about'?'active':'' ?>">About</a>
    <a href="<?= $is_root ?>pages/help.php"      class="<?= $active_page==='help'?'active':'' ?>">Help</a>
  </div>

  <div class="nav-actions">
    <?php if ($user): ?>
      <?php if ($user['role'] === 'seller'): ?>
        <a href="<?= $is_root ?>pages/seller/dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
      <?php else: ?>
        <a href="<?= $is_root ?>pages/buyer/dashboard.php" class="btn btn-ghost btn-sm">Dashboard</a>
      <?php endif; ?>
      <a href="<?= $is_root ?>pages/profile.php" class="btn btn-ghost btn-sm">
        <div class="avatar" style="width:28px;height:28px;font-size:12px;"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
        <?= htmlspecialchars(explode(' ',$user['full_name'])[0]) ?>
      </a>
      <a href="<?= $is_root ?>pages/logout.php" class="btn btn-outline btn-sm">Logout</a>
    <?php else: ?>
      <a href="<?= $is_root ?>pages/login.php"  class="btn btn-ghost btn-sm">Log in</a>
      <a href="<?= $is_root ?>pages/signup.php" class="btn btn-primary btn-sm">Get Started</a>
    <?php endif; ?>
  </div>
</nav>
<script>
function doNavSearch() {
  const q = document.getElementById('navbar-search').value.trim();
  if (q) window.location.href = '<?= $is_root ?>pages/categoris.php?q=' + encodeURIComponent(q);
}
document.getElementById('navbar-search').addEventListener('keypress', function(e){
  if(e.key==='Enter') doNavSearch();
});
</script>
