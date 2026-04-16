<?php
/**
 * Buyer RFQ Manager — pages/buyer/rfq.php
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

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['rfq_id'];
    $s  = $conn->prepare("DELETE FROM rfqs WHERE id=? AND buyer_id=?");
    $s->bind_param('ii', $id, $buyer_id); $s->execute(); $s->close();
    header('Location: rfq.php?msg=deleted'); exit();
}

$filter = $_GET['status'] ?? '';
$where  = ['buyer_id = ?'];
$params = [$buyer_id];
$types  = 'i';
if ($filter) { $where[] = 'status = ?'; $params[] = $filter; $types .= 's'; }

$sql  = "SELECT * FROM rfqs WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rfqs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My RFQs — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../../css/global.css">
</head>
<body>
<?php require_once '../../includes/navbar.php'; ?>

<div style="background:var(--bg-soft);min-height:calc(100vh - 64px);padding:40px 0 80px;">
  <div class="container">
    <div class="page-header flex justify-between items-center">
      <div>
        <div class="breadcrumb"><a href="../../index.php">Home</a><span>/</span><a href="dashboard.php">Dashboard</a><span>/</span>My RFQs</div>
        <h1>My RFQs</h1>
        <p><?= count($rfqs) ?> quotation requests</p>
      </div>
      <a href="../rfq.php" class="btn btn-primary">+ Post New RFQ</a>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
      <div class="alert alert-success">RFQ deleted successfully.</div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="filter-bar">
      <span style="font-size:13px;font-weight:600;">Filter:</span>
      <?php foreach([''=> 'All', 'open'=>'Open', 'responded'=>'Responded', 'closed'=>'Closed'] as $val=>$label): ?>
        <a href="rfq.php?status=<?= $val ?>" class="btn <?= $filter===$val?'btn-primary':'btn-ghost' ?> btn-sm"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <?php if(empty($rfqs)): ?>
      <div class="empty-state card">
        <h3>No RFQs found</h3>
        <p>Post your first RFQ to get quotes from suppliers.</p>
        <a href="../rfq.php" class="btn btn-primary mt-4">Post RFQ</a>
      </div>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach($rfqs as $rfq): ?>
        <div class="card" style="border-left:4px solid <?= $rfq['status']==='open'?'var(--success)':($rfq['status']==='responded'?'var(--warning)':'var(--border)') ?>;">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div style="flex:1;">
              <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-family:var(--font-head);font-size:17px;font-weight:700;"><?= htmlspecialchars($rfq['product_name']) ?></span>
                <span class="badge badge-<?= $rfq['status']==='open'?'success':($rfq['status']==='responded'?'warning':'gray') ?>"><?= ucfirst($rfq['status']) ?></span>
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:16px;font-size:13px;color:var(--text-muted);">
                <span>📦 <?= htmlspecialchars($rfq['quantity']) ?> <?= htmlspecialchars($rfq['unit']) ?></span>
                <?php if($rfq['category']): ?><span>🏷️ <?= htmlspecialchars($rfq['category']) ?></span><?php endif; ?>
                <?php if($rfq['target_price']): ?><span>💰 Target: <?= htmlspecialchars($rfq['target_price']) ?></span><?php endif; ?>
                <?php if($rfq['destination']): ?><span>📍 <?= htmlspecialchars($rfq['destination']) ?></span><?php endif; ?>
                <span>🗓️ <?= date('d M Y', strtotime($rfq['created_at'])) ?></span>
              </div>
              <?php if($rfq['description']): ?>
                <div style="margin-top:10px;font-size:13px;color:var(--text-muted);background:var(--bg-soft);padding:10px 14px;border-radius:var(--radius);">
                  <?= nl2br(htmlspecialchars(substr($rfq['description'],0,200))) ?><?= strlen($rfq['description'])>200?'…':'' ?>
                </div>
              <?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;flex-shrink:0;">
              <form method="POST" onsubmit="return confirm('Delete this RFQ?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="rfq_id" value="<?= $rfq['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
</body>
</html>
