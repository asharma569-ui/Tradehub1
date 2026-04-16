<?php
/**
 * Suppliers Listing Page
 */
require_once '../check_session.php';
require_once '../db_connect.php';

$active_page = 'suppliers';
$nav_root    = '../';

$search = trim($_GET['q'] ?? '');

$where  = ["u.role = 'seller'"];
$params = [];
$types  = '';

if ($search) {
    $where[]  = "(u.full_name LIKE ? OR p.category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'ss';
}
$whereSQL = implode(' AND ', $where);

// Get sellers with their product stats
$sql = "SELECT u.id, u.full_name, u.created_at,
               COUNT(DISTINCT p.id)       AS product_count,
               COUNT(DISTINCT p.category) AS cat_count,
               GROUP_CONCAT(DISTINCT p.category ORDER BY p.category SEPARATOR ', ') AS categories,
               MIN(p.price) AS min_price, MAX(p.price) AS max_price
        FROM users u
        LEFT JOIN products p ON p.seller_id = u.id AND p.status='active'
        WHERE $whereSQL
        GROUP BY u.id
        ORDER BY product_count DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$sellers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Suppliers — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/global.css">
</head>
<body>
<?php require_once '../includes/navbar.php'; ?>

<div class="page-wrapper" style="padding-top:32px;padding-bottom:64px;">
  <div class="page-header">
    <div class="breadcrumb"><a href="../index.php">Home</a><span>/</span>Suppliers</div>
    <h1>Verified Suppliers</h1>
    <p><?= count($sellers) ?> suppliers ready to fulfill your requirements</p>
  </div>

  <!-- Search -->
  <div class="filter-bar">
    <form method="GET" style="display:flex;gap:12px;flex:1;flex-wrap:wrap;">
      <input type="text" name="q" class="form-control" placeholder="Search by supplier name or category…"
             value="<?= htmlspecialchars($search) ?>" style="max-width:380px;">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if($search): ?><a href="suppliers.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
    </form>
  </div>

  <?php if(empty($sellers)): ?>
    <div class="empty-state">
      <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
      <h3>No suppliers found</h3>
    </div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach($sellers as $i => $s): ?>
        <?php
          $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(explode(' ', $s['full_name']), 0, 2))));
          $colors   = ['#1a56db','#7c3aed','#0891b2','#059669','#dc2626','#d97706'];
          $color    = $colors[$i % count($colors)];
          $years    = (int)date('Y') - (int)date('Y', strtotime($s['created_at']));
          $years    = max(1, $years);
        ?>
        <div class="supplier-card">
          <div class="flex gap-4 items-center">
            <div class="supplier-logo" style="background:<?= $color ?>;">
              <span style="font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;"><?= $initials ?></span>
            </div>
            <div style="flex:1;">
              <div class="flex items-center gap-2">
                <span class="font-semibold" style="font-size:16px;"><?= htmlspecialchars($s['full_name']) ?></span>
                <svg width="16" height="16" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="9" r="8" fill="#1E40AF"/><path d="M5.5 9l2.5 2.5 4.5-4.5" stroke="white" stroke-width="1.8" stroke-linecap="round"/></svg>
              </div>
              <div class="text-sm text-muted mt-1">📍 India</div>
            </div>
          </div>

          <?php if($s['categories']): ?>
            <div class="text-sm text-muted mt-4" style="line-height:1.6;"><?= htmlspecialchars($s['categories']) ?></div>
          <?php else: ?>
            <div class="text-sm text-muted mt-4">No active products yet</div>
          <?php endif; ?>

          <?php if($s['product_count'] > 0): ?>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;">
              <span class="tag"><?= $s['product_count'] ?> Products</span>
              <span class="tag"><?= $s['cat_count'] ?> Categories</span>
              <?php if($s['min_price']): ?>
                <span class="tag">From $<?= number_format($s['min_price'], 0) ?></span>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="flex items-center gap-2 mt-4 pt-4" style="border-top:1px solid var(--border);">
            <span class="supplier-meta">⭐ <?= $years ?> yr<?= $years>1?'s':'' ?></span>
            <span class="divider-v">|</span>
            <span class="badge badge-gold">VERIFIED</span>
            <div style="flex:1;"></div>
            <a href="rfq.php?seller=<?= $s['id'] ?>" class="btn btn-primary btn-sm">Contact</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
</body>
</html>
