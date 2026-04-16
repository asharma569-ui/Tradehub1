<?php
/**
 * Buyer Orders — pages/buyer/orders.php
 */
require_once '../../check_session.php';
require_once '../../db_connect.php';

if (!isLoggedIn() || !isBuyer()) {
    header('Location: ../../pages/login.php');
    exit();
}

$user     = getLoggedInUser();
$buyer_id = $user['id'];
$nav_root = '../../';
$filter   = $_GET['status'] ?? '';

$where  = ['o.buyer_id = ?'];
$params = [$buyer_id];
$types  = 'i';
if ($filter) { $where[] = 'o.status = ?'; $params[] = $filter; $types .= 's'; }

$sql  = "SELECT o.*, GROUP_CONCAT(p.product_name SEPARATOR ', ') AS product_names
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.id
         LEFT JOIN products p    ON p.id = oi.product_id
         WHERE " . implode(' AND ', $where) . "
         GROUP BY o.id ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$statusColors = ['pending'=>'warning','processing'=>'primary','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Orders — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../../css/global.css">
</head>
<body>
<?php require_once '../../includes/navbar.php'; ?>

<div style="background:var(--bg-soft);min-height:calc(100vh - 64px);padding:40px 0 80px;">
  <div class="container">
    <div class="page-header">
      <div class="breadcrumb"><a href="../../index.php">Home</a><span>/</span><a href="dashboard.php">Dashboard</a><span>/</span>Orders</div>
      <h1>My Orders</h1>
      <p><?= count($orders) ?> orders found</p>
    </div>

    <!-- Filter -->
    <div class="filter-bar">
      <span style="font-size:13px;font-weight:600;">Status:</span>
      <?php foreach([''=> 'All','pending'=>'Pending','processing'=>'Processing','shipped'=>'Shipped','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $val=>$label): ?>
        <a href="orders.php?status=<?= $val ?>" class="btn <?= $filter===$val?'btn-primary':'btn-ghost' ?> btn-sm"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card" style="padding:0;">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Order #</th><th>Products</th><th>Total</th><th>Status</th><th>Notes</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php foreach($orders as $o): ?>
            <tr>
              <td><strong>#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
              <td style="font-size:13px;max-width:250px;"><?= htmlspecialchars($o['product_names']??'—') ?></td>
              <td><strong>$<?= number_format($o['total_amount'],2) ?></strong></td>
              <td><span class="badge badge-<?= $statusColors[$o['status']]??'gray' ?>"><?= ucfirst($o['status']) ?></span></td>
              <td style="font-size:13px;max-width:200px;color:var(--text-muted);"><?= htmlspecialchars($o['notes']??'—') ?></td>
              <td style="font-size:13px;color:var(--text-muted);"><?= date('d M Y',strtotime($o['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($orders)): ?>
            <tr><td colspan="6">
              <div class="empty-state" style="padding:40px;">
                <h3>No orders yet</h3>
                <p>Browse products and request a quote to get started.</p>
                <a href="../categoris.php" class="btn btn-primary mt-4">Browse Products</a>
              </div>
            </td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
</body>
</html>
