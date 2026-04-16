<?php
/**
 * Products / Categories Page
 */
require_once '../check_session.php';
require_once '../db_connect.php';

$active_page = 'products';
$nav_root    = '../';

// Filters
$search   = trim($_GET['q']        ?? '');
$category = trim($_GET['category'] ?? '');
$sort     = trim($_GET['sort']     ?? 'newest');
$page_num = max(1, (int)($_GET['page'] ?? 1));
$per_page = 16;
$offset   = ($page_num - 1) * $per_page;

// Build query
$where  = ["p.status = 'active'"];
$params = [];
$types  = '';

if ($search) {
    $where[]  = "(p.product_name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'ss';
}
if ($category) {
    $where[]  = "p.category = ?";
    $params[] = $category;
    $types   .= 's';
}

$whereSQL = implode(' AND ', $where);
$orderSQL = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.product_name ASC',
    default      => 'p.created_at DESC',
};

// Count
$cntSQL  = "SELECT COUNT(*) FROM products p WHERE $whereSQL";
$cntStmt = $conn->prepare($cntSQL);
if ($params) { $cntStmt->bind_param($types, ...$params); }
$cntStmt->execute();
$cntStmt->bind_result($total);
$cntStmt->fetch();
$cntStmt->close();
$total_pages = ceil($total / $per_page);

// Fetch products
$sql  = "SELECT p.*, u.full_name AS seller_name FROM products p
         JOIN users u ON p.seller_id = u.id
         WHERE $whereSQL ORDER BY $orderSQL LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$allParams = array_merge($params, [$per_page, $offset]);
$allTypes  = $types . 'ii';
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Categories for filter
$cats = $conn->query("SELECT DISTINCT category FROM products WHERE status='active' AND category IS NOT NULL ORDER BY category")->fetch_all(MYSQLI_ASSOC);

// Category icons
$catIcons = [
    'Machinery'        => '⚙️',
    'Electronics'      => '⚡',
    'Textiles'         => '🧵',
    'Steel & Metals'   => '🔩',
    'Safety Equipment' => '🦺',
    'Packaging'        => '📦',
    'Green Energy'     => '☀️',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Products<?= $search ? " — $search" : '' ?> — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper" style="padding-top:32px;padding-bottom:64px;">

  <!-- Page header -->
  <div class="page-header">
    <div class="breadcrumb">
      <a href="../index.php">Home</a><span>/</span>
      <a href="categoris.php">Products</a>
      <?php if($category): ?><span>/</span><span><?= htmlspecialchars($category) ?></span><?php endif; ?>
    </div>
    <h1><?= $search ? 'Results for "'.htmlspecialchars($search).'"' : ($category ?: 'All Products') ?></h1>
    <p><?= number_format($total) ?> products found</p>
  </div>

  <!-- Category pills -->
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;">
    <a href="categoris.php" class="btn <?= !$category ? 'btn-primary' : 'btn-ghost' ?> btn-sm">All</a>
    <?php foreach($cats as $c): ?>
      <a href="categoris.php?category=<?= urlencode($c['category']) ?><?= $search ? '&q='.urlencode($search) : '' ?>"
         class="btn <?= $category===$c['category'] ? 'btn-primary' : 'btn-ghost' ?> btn-sm">
        <?= ($catIcons[$c['category']] ?? '📦') . ' ' . htmlspecialchars($c['category']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Filter & sort bar -->
  <div class="filter-bar">
    <form method="GET" style="display:flex;align-items:center;gap:12px;flex:1;flex-wrap:wrap;">
      <?php if($category): ?><input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>"><?php endif; ?>
      <input type="text" name="q" class="form-control" style="max-width:300px;"
             placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
      <select name="sort" class="form-control form-select" style="width:auto;" onchange="this.form.submit()">
        <option value="newest"     <?= $sort==='newest'     ?'selected':'' ?>>Newest First</option>
        <option value="price_asc"  <?= $sort==='price_asc'  ?'selected':'' ?>>Price: Low → High</option>
        <option value="price_desc" <?= $sort==='price_desc' ?'selected':'' ?>>Price: High → Low</option>
        <option value="name"       <?= $sort==='name'       ?'selected':'' ?>>Name A–Z</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if($search||$category): ?>
        <a href="categoris.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php endif; ?>
    </form>
    <span style="font-size:13px;color:var(--text-muted);"><?= $total ?> results</span>
  </div>

  <!-- Products grid -->
  <?php if(empty($products)): ?>
    <div class="empty-state">
      <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
      <h3>No products found</h3>
      <p>Try adjusting your search or browse all categories</p>
      <a href="categoris.php" class="btn btn-primary mt-4">Browse All</a>
    </div>
  <?php else: ?>
    <div class="grid-4">
      <?php foreach($products as $p): ?>
        <div class="product-card">
          <div class="product-img">
            <?php if($p['image_url']): ?>
              <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['product_name']) ?>" style="max-height:160px;object-fit:cover;width:100%;">
            <?php else: ?>
              <span style="font-size:48px;"><?= $catIcons[$p['category']] ?? '📦' ?></span>
            <?php endif; ?>
          </div>
          <div class="product-body">
            <div class="badge badge-gray mb-2" style="font-size:10px;"><?= htmlspecialchars($p['category'] ?? 'General') ?></div>
            <div class="product-name"><?= htmlspecialchars($p['product_name']) ?></div>
            <div class="product-price">$<?= number_format($p['price'], 2) ?></div>
            <div class="product-seller">by <?= htmlspecialchars($p['seller_name']) ?></div>
            <?php if($p['quantity'] > 0): ?>
              <div class="product-meta">
                <span class="tag">Min Qty: <?= $p['quantity'] >= 100 ? number_format($p['quantity']) : '1' ?></span>
                <span class="badge badge-success" style="font-size:10px;">In Stock</span>
              </div>
            <?php endif; ?>
            <div class="flex gap-2 mt-4" style="border-top:1px solid var(--border);padding-top:12px;">
              <a href="rfq.php?product=<?= urlencode($p['product_name']) ?>&category=<?= urlencode($p['category']) ?>"
                 class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">Get Quote</a>
              <a href="suppliers.php" class="btn btn-ghost btn-sm">Seller</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if($total_pages > 1): ?>
      <div class="pagination">
        <?php if($page_num > 1): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page_num-1])) ?>">‹</a>
        <?php endif; ?>
        <?php for($i=1; $i<=$total_pages; $i++): ?>
          <<?= $i===$page_num ? 'span class="active"' : 'a href="?'.http_build_query(array_merge($_GET,['page'=>$i])).'"' ?>>
            <?= $i ?>
          </<?= $i===$page_num ? 'span' : 'a' ?>>
        <?php endfor; ?>
        <?php if($page_num < $total_pages): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page_num+1])) ?>">›</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Footer -->
<?php require_once '../includes/footer.php'; ?>
</body>
</html>
