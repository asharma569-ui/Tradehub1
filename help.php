<?php
require_once '../check_session.php';
$active_page = 'help';
$nav_root    = '../';

$faqs = [
  ['How do I post an RFQ?', 'Click "Post RFQ" in the navbar or go to rfq.php. Fill in your product name, quantity, and requirements. Suppliers will respond within 24 hours.'],
  ['How are suppliers verified?', 'All suppliers go through our verification process including business registration check, product quality audit, and identity verification before being listed.'],
  ['Is TradeHub free for buyers?', 'Yes! Posting RFQs, browsing products, and contacting suppliers are all free for buyers. We only charge suppliers a listing fee.'],
  ['What is trade assurance?', 'Trade Assurance protects your payment until you confirm delivery. If a supplier fails to deliver as agreed, we\'ll refund your payment.'],
  ['How do I register as a seller?', 'Click "Get Started" → select "I\'m a Seller" → fill in your details. After registration you can add products and respond to RFQs immediately.'],
  ['What payment methods are accepted?', 'We support bank wire transfer, Letter of Credit (LC), and major payment processors. All payments go through our secure escrow system.'],
  ['How long does shipping take?', 'Shipping times depend on the supplier\'s location and your chosen shipping method. Most suppliers offer air freight (3–7 days) and sea freight (15–45 days).'],
  ['Can I cancel an order?', 'Orders can be cancelled before the supplier ships. Contact the supplier first, then raise a dispute through your dashboard if needed.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Help Center — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
  <style>
    .faq-item { border:1.5px solid var(--border); border-radius:var(--radius); margin-bottom:12px; overflow:hidden; }
    .faq-q { padding:18px 20px; font-weight:600; cursor:pointer; display:flex; justify-content:space-between; align-items:center; background:#fff; }
    .faq-q:hover { background:var(--bg-soft); }
    .faq-a { padding:0 20px; max-height:0; overflow:hidden; transition:max-height .3s ease, padding .3s ease; font-size:14px; color:var(--text-muted); line-height:1.7; background:#fff; }
    .faq-a.open { max-height:300px; padding:0 20px 18px; }
  </style>
</head>
<body>
<?php require_once '../includes/navbar.php'; ?>

<section style="background:linear-gradient(135deg,var(--primary-bg),#e8effd);padding:56px 72px;text-align:center;">
  <h1 style="font-size:36px;font-weight:800;margin-bottom:12px;">Help Center</h1>
  <p style="font-size:17px;color:var(--text-muted);max-width:500px;margin:0 auto 28px;">Find answers to common questions, or contact our support team.</p>
  <div style="display:flex;max-width:480px;margin:0 auto;background:#fff;border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow);">
    <input type="text" placeholder="Search help articles…" style="flex:1;padding:14px 18px;border:none;font-size:15px;font-family:var(--font-body);outline:none;">
    <button class="btn btn-primary" style="border-radius:0;">Search</button>
  </div>
</section>

<div class="page-wrapper" style="padding-top:56px;padding-bottom:80px;">
  <div style="display:grid;grid-template-columns:1fr 300px;gap:40px;align-items:start;">
    <div>
      <!-- Categories -->
      <div class="grid-3" style="gap:16px;margin-bottom:40px;">
        <?php foreach([['🛒','Buying','Orders, payments, RFQs'],['🏭','Selling','Listings, products, payouts'],['🔒','Trust & Safety','Verification, disputes'],['💳','Payments','Methods, escrow, refunds'],['📦','Shipping','Freight, tracking, delivery'],['👤','Account','Profile, passwords, billing']] as [$i,$t,$d]): ?>
        <div style="padding:20px;background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);text-align:center;cursor:pointer;transition:all .15s;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
          <div style="font-size:28px;margin-bottom:8px;"><?= $i ?></div>
          <div style="font-weight:600;font-size:14px;"><?= $t ?></div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= $d ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- FAQ -->
      <div class="section-title" style="margin-bottom:20px;">Frequently Asked Questions</div>
      <?php foreach($faqs as $i => [$q,$a]): ?>
      <div class="faq-item">
        <div class="faq-q" onclick="toggleFaq(<?= $i ?>)">
          <?= htmlspecialchars($q) ?>
          <span id="arrow-<?= $i ?>">▼</span>
        </div>
        <div class="faq-a" id="faq-<?= $i ?>">
          <?= htmlspecialchars($a) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Contact sidebar -->
    <div>
      <div class="card" style="margin-bottom:16px;">
        <h4 style="font-family:var(--font-head);margin-bottom:14px;">Contact Support</h4>
        <div style="display:flex;gap:12px;margin-bottom:12px;align-items:flex-start;">
          <span style="font-size:20px;">📧</span>
          <div>
            <div style="font-weight:600;font-size:14px;">Email Support</div>
            <div style="font-size:13px;color:var(--text-muted);">support@tradehub.com</div>
            <div style="font-size:12px;color:var(--text-muted);">Replies within 24 hours</div>
          </div>
        </div>
        <div style="display:flex;gap:12px;margin-bottom:12px;align-items:flex-start;">
          <span style="font-size:20px;">💬</span>
          <div>
            <div style="font-weight:600;font-size:14px;">Live Chat</div>
            <div style="font-size:13px;color:var(--text-muted);">Mon–Fri, 9am–6pm IST</div>
          </div>
        </div>
        <div style="display:flex;gap:12px;align-items:flex-start;">
          <span style="font-size:20px;">📞</span>
          <div>
            <div style="font-weight:600;font-size:14px;">Phone</div>
            <div style="font-size:13px;color:var(--text-muted);">+91 1800-123-4567</div>
            <div style="font-size:12px;color:var(--text-muted);">Toll-free · Mon–Sat</div>
          </div>
        </div>
      </div>

      <div class="card" style="background:var(--primary-bg);">
        <h4 style="font-family:var(--font-head);margin-bottom:10px;">Quick Links</h4>
        <?php foreach(['Post an RFQ'=>'rfq.php','Browse Products'=>'categoris.php','Find Suppliers'=>'suppliers.php','Create Account'=>'signup.php','My Dashboard'=>'buyer/dashboard.php'] as $label=>$link): ?>
          <a href="<?= $link ?>" style="display:block;font-size:14px;padding:6px 0;color:var(--primary);">→ <?= $label ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
<script>
function toggleFaq(i) {
  const el = document.getElementById('faq-'+i);
  const ar = document.getElementById('arrow-'+i);
  el.classList.toggle('open');
  ar.textContent = el.classList.contains('open') ? '▲' : '▼';
}
</script>
</body>
</html>
