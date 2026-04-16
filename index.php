<?php
/**
 * Home Page — TradeHub
 */
require_once 'check_session.php';
require_once 'db_connect.php';
$nav_root    = './';
$active_page = '';
$catIcons    = ['Machinery'=>'⚙️','Electronics'=>'⚡','Textiles'=>'🧵','Steel & Metals'=>'🔩','Safety Equipment'=>'🦺','Packaging'=>'📦','Green Energy'=>'☀️'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>TradeHub — Global B2B Marketplace</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="css/global.css"/>
</head>
<body>
<?php require_once 'includes/navbar.php'; ?>

<div class="page-wrapper">

  <!-- HERO -->
  <section class="hero">
    <div class="hero-badge">
      <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
        <circle cx="7" cy="7" r="6" stroke="rgba(255,255,255,.7)" stroke-width="1.5"/>
        <path d="M4.5 7l2 2 3-3" stroke="rgba(255,255,255,.9)" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
      Trusted by 50,000+ businesses worldwide
    </div>
    <h1>Global B2B Trade<br/>Made Simple</h1>
    <p>Connect with verified suppliers, source quality products, and scale your business with confidence.</p>
    <div class="search-bar" style="max-width:720px;">
      <input type="text" id="hero-search" placeholder="Search for products, suppliers, or categories…"/>
      <select id="hero-cat">
        <option>All Categories</option>
        <option>Machinery</option>
        <option>Electronics</option>
        <option>Textiles</option>
        <option>Steel &amp; Metals</option>
        <option>Safety Equipment</option>
        <option>Packaging</option>
        <option>Green Energy</option>
      </select>
      <button onclick="heroSearch()" style="height:60px;width:100px;border:3px solid white;border-radius:12px;background:rgba(255,255,255,.2);color:#fff;font-weight:700;font-size:15px;cursor:pointer;">Search</button>
    </div>
    <div class="trust-row">
      <span>✓ Verified Suppliers</span><div class="dot"></div>
      <span>✓ Secure Payments</span><div class="dot"></div>
      <span>✓ Trade Assurance</span><div class="dot"></div>
      <span>✓ 190+ Countries</span>
    </div>
  </section>

  <!-- STATS -->
  <div class="stats-row">
    <div class="stat-item"><div class="stat-value">50K+</div><div class="stat-label">Verified Buyers</div></div>
    <div class="stat-item"><div class="stat-value">12K+</div><div class="stat-label">Global Suppliers</div></div>
    <div class="stat-item"><div class="stat-value">2.4M+</div><div class="stat-label">Products Listed</div></div>
    <div class="stat-item"><div class="stat-value">190+</div><div class="stat-label">Countries Served</div></div>
  </div>

  <!-- CATEGORIES -->
  <section class="section-pad">
    <div class="flex justify-between items-center mb-8">
      <div>
        <div class="section-title">Browse by Category</div>
        <div class="section-subtitle">Explore thousands of products across industries</div>
      </div>
      <a href="pages/categoris.php" class="btn btn-outline">View All</a>
    </div>
    <div class="grid-4">
      <?php
      $homeCats = [
        ['Industrial Machinery','⚙️','#FEF3C7','48,200+ products','Machinery'],
        ['Electronics','⚡','#EDE9FE','112,000+ products','Electronics'],
        ['Steel & Metals','🔩','#FEE2E2','34,700+ products','Steel & Metals'],
        ['Textiles & Fabrics','🧵','#E0F2FE','67,300+ products','Textiles'],
        ['Safety Equipment','🦺','#FEF9C3','15,800+ products','Safety Equipment'],
        ['Packaging','📦','#FCE7F3','29,100+ products','Packaging'],
        ['Green Energy','☀️','#DCFCE7','21,500+ products','Green Energy'],
        ['Chemicals','🧪','#F0FDF4','18,400+ products','Chemicals'],
      ];
      foreach($homeCats as [$name,$icon,$bg,$count,$slug]):
      ?>
      <div class="cat-card" onclick="location.href='pages/categoris.php?category=<?= urlencode($slug) ?>'">
        <div class="cat-icon" style="background:<?= $bg ?>;font-size:26px;"><?= $icon ?></div>
        <div class="cat-name"><?= $name ?></div>
        <div class="cat-count"><?= $count ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- FEATURED PRODUCTS from DB -->
  <?php
  $featured = $conn->query("SELECT p.*, u.full_name AS seller_name FROM products p JOIN users u ON u.id=p.seller_id WHERE p.status='active' ORDER BY RAND() LIMIT 8")->fetch_all(MYSQLI_ASSOC);
  if($featured):
  ?>
  <section style="background:var(--bg-soft);padding:72px;">
    <div class="flex justify-between items-center mb-8" style="max-width:1400px;margin:0 auto 32px;">
      <div>
        <div class="section-title">Featured Products</div>
        <div class="section-subtitle">Live listings from verified suppliers</div>
      </div>
      <a href="pages/categoris.php" class="btn btn-outline">Browse All →</a>
    </div>
    <div class="grid-4" style="max-width:1400px;margin:0 auto;">
      <?php foreach($featured as $p): ?>
      <div class="product-card">
        <div class="product-img" style="height:160px;">
          <span style="font-size:52px;"><?= $catIcons[$p['category']] ?? '📦' ?></span>
        </div>
        <div class="product-body">
          <div class="badge badge-gray mb-2" style="font-size:10px;"><?= htmlspecialchars($p['category']??'General') ?></div>
          <div class="product-name"><?= htmlspecialchars($p['product_name']) ?></div>
          <div class="product-price">$<?= number_format($p['price'],2) ?></div>
          <div class="product-seller">by <?= htmlspecialchars($p['seller_name']) ?></div>
          <div class="flex gap-2 mt-4" style="border-top:1px solid var(--border);padding-top:12px;">
            <a href="pages/rfq.php?product=<?= urlencode($p['product_name']) ?>&category=<?= urlencode($p['category']??'') ?>"
               class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">Get Quote</a>
            <a href="pages/categoris.php?category=<?= urlencode($p['category']??'') ?>" class="btn btn-ghost btn-sm">More</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- SUPPLIERS from DB -->
  <?php
  $sellers = $conn->query("SELECT u.id, u.full_name, u.created_at, COUNT(p.id) AS pc, GROUP_CONCAT(DISTINCT p.category ORDER BY p.category SEPARATOR ', ') AS cats FROM users u LEFT JOIN products p ON p.seller_id=u.id AND p.status='active' WHERE u.role='seller' GROUP BY u.id ORDER BY pc DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
  $colors  = ['#1a56db','#7c3aed','#0891b2','#059669','#dc2626','#d97706'];
  ?>
  <section class="section-pad">
    <div class="flex justify-between items-center mb-8">
      <div>
        <div class="section-title">Verified Suppliers</div>
        <div class="section-subtitle">Trusted manufacturers ready to fulfill your orders</div>
      </div>
      <a href="pages/suppliers.php" class="btn btn-outline">All Suppliers</a>
    </div>
    <div class="grid-3">
      <?php foreach($sellers as $i => $s):
        $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(explode(' ',$s['full_name']),0,2))));
        $years    = max(1,(int)date('Y')-(int)date('Y',strtotime($s['created_at'])));
      ?>
      <div class="supplier-card">
        <div class="flex gap-4 items-center">
          <div class="supplier-logo" style="background:<?= $colors[$i%6] ?>;">
            <span style="font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;"><?= $initials ?></span>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <span class="font-semibold" style="font-size:16px;"><?= htmlspecialchars($s['full_name']) ?></span>
              <svg width="16" height="16" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="9" r="8" fill="#1E40AF"/><path d="M5.5 9l2.5 2.5 4.5-4.5" stroke="white" stroke-width="1.8" stroke-linecap="round"/></svg>
            </div>
            <div class="text-sm text-muted mt-1">📍 India</div>
          </div>
        </div>
        <div class="text-sm text-muted mt-4"><?= htmlspecialchars($s['cats'] ?? 'Multiple categories') ?></div>
        <div class="flex items-center gap-2 mt-4 pt-4" style="border-top:1px solid var(--border);">
          <span class="supplier-meta">⭐ <?= $years ?> yr<?= $years>1?'s':'' ?></span>
          <span class="divider-v">|</span>
          <span class="supplier-meta"><?= $s['pc'] ?> products</span>
          <span class="divider-v">|</span>
          <span class="badge badge-gold">VERIFIED</span>
          <div style="flex:1;"></div>
          <a href="pages/rfq.php?seller=<?= $s['id'] ?>" class="btn btn-primary btn-sm">Contact</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- HOW IT WORKS -->
  <section style="background:var(--primary-bg);padding:80px 72px;">
    <div class="text-center mb-8">
      <div class="section-title">How TradeHub Works</div>
      <div class="section-subtitle mt-2">Three simple steps to source globally</div>
    </div>
    <div class="grid-3" style="max-width:900px;margin:0 auto;">
      <?php foreach([
        ['1. Post Your RFQ','Describe what you need and get matched with qualified suppliers instantly.'],
        ['2. Compare Quotes','Receive competitive quotes and choose the best supplier for your needs.'],
        ['3. Trade Securely','Complete transactions with full trade assurance and buyer protection.'],
      ] as [$title,$desc]): ?>
      <div class="text-center">
        <div style="width:64px;height:64px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div class="font-bold" style="font-size:16px;margin-bottom:8px;"><?= $title ?></div>
        <div class="text-sm text-muted"><?= $desc ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-8">
      <a href="pages/rfq.php" class="btn btn-primary btn-lg">Post Your First RFQ — It's Free</a>
    </div>
  </section>

  <!-- CTA -->
  <?php if(!isLoggedIn()): ?>
  <section style="background:linear-gradient(135deg,#ff6b00,#e05000);padding:60px 72px;text-align:center;color:#fff;">
    <h2 style="font-size:32px;margin-bottom:12px;">Ready to Start Trading?</h2>
    <p style="opacity:.9;margin-bottom:28px;font-size:17px;">Join 50,000+ businesses already sourcing on TradeHub.</p>
    <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
      <a href="pages/signup.php" class="btn btn-xl" style="background:#fff;color:#e05000;">Start as Buyer</a>
      <a href="pages/signup.php" class="btn btn-xl" style="background:rgba(255,255,255,.15);color:#fff;border:2px solid rgba(255,255,255,.4);">List as Supplier</a>
    </div>
  </section>
  <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function heroSearch() {
  const q   = document.getElementById('hero-search').value.trim();
  const cat = document.getElementById('hero-cat').value;
  let url = 'pages/categoris.php?';
  if(q)   url += 'q=' + encodeURIComponent(q) + '&';
  if(cat && cat !== 'All Categories') url += 'category=' + encodeURIComponent(cat);
  window.location.href = url;
}
document.getElementById('hero-search').addEventListener('keypress', e => { if(e.key==='Enter') heroSearch(); });
</script>
</body>
</html>
