<?php
/**
 * Shared Footer
 * Set $nav_root before including (default: '../../')
 */
$root = $nav_root ?? '../../';
?>
<footer class="footer">
  <div class="footer-grid">
    <div>
      <div class="brand" style="color:white;text-decoration:none;">
        <div class="brand-icon">
          <img src="<?= $root ?>logo.png" alt="TradeHub" style="filter:brightness(10);">
        </div>
        TradeHub
      </div>
      <div class="footer-brand">The world's leading B2B marketplace connecting buyers and suppliers across 190+ countries with verified, trust-based trade.</div>
    </div>
    <div>
      <h4>Platform</h4>
      <ul>
        <li><a href="<?= $root ?>pages/categoris.php">Browse Products</a></li>
        <li><a href="<?= $root ?>pages/suppliers.php">Find Suppliers</a></li>
        <li><a href="<?= $root ?>pages/rfq.php">Post RFQ</a></li>
        <li><a href="<?= $root ?>pages/signup.php">Sell on TradeHub</a></li>
      </ul>
    </div>
    <div>
      <h4>Company</h4>
      <ul>
        <li><a href="<?= $root ?>pages/about.php">About Us</a></li>
        <li><a href="<?= $root ?>pages/help.php">Help Center</a></li>
        <li><a href="#">Careers</a></li>
        <li><a href="#">Blog</a></li>
      </ul>
    </div>
    <div>
      <h4>Legal</h4>
      <ul>
        <li><a href="#">Privacy Policy</a></li>
        <li><a href="#">Terms of Service</a></li>
        <li><a href="#">Cookie Policy</a></li>
        <li><a href="#">Compliance</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© <?= date('Y') ?> TradeHub Technologies Ltd. All rights reserved.</span>
    <span>Made with ❤️ for global trade</span>
  </div>
</footer>
