<?php
/**
 * Seller Dashboard
 */
require_once '../../check_session.php';
require_once '../../db_connect.php';

// Auth guard
if (!isLoggedIn() || !isSeller()) {
    header('Location: ../../pages/login.php');
    exit();
}

$user     = getLoggedInUser();
$seller_id = $user['id'];
$active_page = '';
$nav_root    = '../../';

// ── Stats ──
$stats = [];

// Total products
$r = $conn->prepare("SELECT COUNT(*) FROM products WHERE seller_id=?");
$r->bind_param('i', $seller_id); $r->execute(); $r->bind_result($v); $r->fetch(); $stats['total_products'] = $v; $r->close();

// Active products
$r = $conn->prepare("SELECT COUNT(*) FROM products WHERE seller_id=? AND status='active'");
$r->bind_param('i', $seller_id); $r->execute(); $r->bind_result($v); $r->fetch(); $stats['active_products'] = $v; $r->close();

// Total orders (orders containing seller's products)
$r = $conn->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id WHERE p.seller_id=?");
$r->bind_param('i', $seller_id); $r->execute(); $r->bind_result($v); $r->fetch(); $stats['total_orders'] = $v; $r->close();

// Total revenue
$r = $conn->prepare("SELECT COALESCE(SUM(oi.quantity*oi.unit_price),0) FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE p.seller_id=?");
$r->bind_param('i', $seller_id); $r->execute(); $r->bind_result($v); $r->fetch(); $stats['revenue'] = $v; $r->close();

// Open RFQs
$r = $conn->prepare("SELECT COUNT(*) FROM rfqs WHERE seller_id=? AND status='open'");
$r->bind_param('i', $seller_id); $r->execute(); $r->bind_result($v); $r->fetch(); $stats['open_rfqs'] = $v; $r->close();
// Also count unassigned open RFQs (visible to all sellers)
$r = $conn->prepare("SELECT COUNT(*) FROM rfqs WHERE seller_id IS NULL AND status='open'");
$r->execute(); $r->bind_result($v); $r->fetch(); $stats['global_rfqs'] = $v; $r->close();

// ── Recent products ──
$stmt = $conn->prepare("SELECT * FROM products WHERE seller_id=? ORDER BY created_at DESC LIMIT 6");
$stmt->bind_param('i', $seller_id); $stmt->execute();
$recent_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Recent orders ──
$stmt = $conn->prepare("SELECT DISTINCT o.*, u.full_name AS buyer_name FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id JOIN users u ON u.id=o.buyer_id WHERE p.seller_id=? ORDER BY o.created_at DESC LIMIT 5");
$stmt->bind_param('i', $seller_id); $stmt->execute();
$recent_orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Recent RFQs ──
$stmt = $conn->prepare("SELECT * FROM rfqs WHERE (seller_id=? OR seller_id IS NULL) AND status='open' ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param('i', $seller_id); $stmt->execute();
$recent_rfqs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Handle Add Product POST ──
$add_error = '';
$add_success = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='add_product') {
    $pname = trim($_POST['product_name'] ?? '');
    $pdesc = trim($_POST['description']  ?? '');
    $pcat  = trim($_POST['category']     ?? '');
    $pprice= (float)($_POST['price']     ?? 0);
    $pqty  = (int)($_POST['quantity']    ?? 0);
    $psku  = trim($_POST['sku']          ?? '');
    $pstat = $_POST['status'] === 'active' ? 'active' : 'draft';

    if (!$pname || !$pprice) {
        $add_error = 'Product name and price are required.';
    } else {
        $s = $conn->prepare("INSERT INTO products (seller_id,product_name,description,category,price,quantity,sku,status) VALUES (?,?,?,?,?,?,?,?)");
        $s->bind_param('issssdis', $seller_id, $pname, $pdesc, $pcat, $pprice, $pqty, $psku, $pstat);
        if ($s->execute()) { $add_success = "Product '$pname' added successfully!"; }
        else                { $add_error   = 'Database error. Please try again.'; }
        $s->close();
        // Refresh products
        $stmt = $conn->prepare("SELECT * FROM products WHERE seller_id=? ORDER BY created_at DESC LIMIT 6");
        $stmt->bind_param('i', $seller_id); $stmt->execute();
        $recent_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// ── Handle status toggle ──
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='toggle_status') {
    $pid    = (int)($_POST['product_id'] ?? 0);
    $newSt  = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
    $s = $conn->prepare("UPDATE products SET status=? WHERE id=? AND seller_id=?");
    $s->bind_param('sii', $newSt, $pid, $seller_id); $s->execute(); $s->close();
    header('Location: dashboard.php?msg=updated'); exit();
}
// ── Handle delete ──
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='delete_product') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $s   = $conn->prepare("DELETE FROM products WHERE id=? AND seller_id=?");
    $s->bind_param('ii', $pid, $seller_id); $s->execute(); $s->close();
    header('Location: dashboard.php?msg=deleted'); exit();
}

$statusColors = ['pending'=>'warning','processing'=>'primary','shipped'=>'info','delivered'=>'success','cancelled'=>'danger'];
$catsList = ['Machinery','Electronics','Textiles','Steel & Metals','Safety Equipment','Packaging','Green Energy','Other'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Seller Dashboard — TradeHub</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../../css/global.css">
  <style>
    .tab-nav { display:flex; gap:4px; border-bottom:2px solid var(--border); margin-bottom:28px; }
    .tab-nav button { padding:10px 20px; background:none; border:none; font-family:var(--font-body); font-size:14px; font-weight:500; color:var(--text-muted); cursor:pointer; border-bottom:3px solid transparent; margin-bottom:-2px; transition:all .15s; }
    .tab-nav button.active { color:var(--primary); border-bottom-color:var(--primary); font-weight:600; }
    .tab-pane { display:none; } .tab-pane.active { display:block; }
    .product-row { display:grid; grid-template-columns:1fr auto auto auto; gap:16px; align-items:center; padding:14px 0; border-bottom:1px solid var(--border); }
    .product-row:last-child { border-bottom:none; }
  </style>
</head>
<body>
<?php require_once '../../includes/navbar.php'; ?>

<div class="dashboard-layout">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div style="padding:20px 20px 16px;">
      <div class="flex items-center gap-3">
        <div class="avatar" style="width:44px;height:44px;font-size:17px;background:var(--primary);"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
        <div>
          <div style="font-weight:700;font-size:15px;"><?= htmlspecialchars($user['full_name']) ?></div>
          <div class="badge badge-accent" style="font-size:10px;">Seller</div>
        </div>
      </div>
    </div>
    <div class="separator" style="margin:0 0 8px;"></div>
    <div class="sidebar-section">
      <div class="sidebar-label">Main</div>
      <a href="#" class="sidebar-link active" onclick="showTab('overview');return false;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
        Overview
      </a>
      <a href="#" class="sidebar-link" onclick="showTab('products');return false;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
        My Products
        <span class="badge badge-primary" style="margin-left:auto;"><?= $stats['total_products'] ?></span>
      </a>
      <a href="#" class="sidebar-link" onclick="showTab('orders');return false;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        Orders
        <span class="badge badge-primary" style="margin-left:auto;"><?= $stats['total_orders'] ?></span>
      </a>
      <a href="#" class="sidebar-link" onclick="showTab('rfqs');return false;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        RFQ Inbox
        <span class="badge badge-danger" style="margin-left:auto;"><?= $stats['open_rfqs'] + $stats['global_rfqs'] ?></span>
      </a>
      <a href="#" class="sidebar-link" onclick="showTab('add_product');return false;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        Add Product
      </a>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label">Account</div>
      <a href="../profile.php" class="sidebar-link">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Profile
      </a>
      <a href="../logout.php" class="sidebar-link" style="color:var(--danger);">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
      </a>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main-content">
    <?php if(isset($_GET['msg'])): ?>
      <div class="alert alert-success">
        <?= $_GET['msg']==='deleted' ? '✓ Product deleted.' : '✓ Product status updated.' ?>
      </div>
    <?php endif; ?>
    <?php if($add_success): ?><div class="alert alert-success"><?= htmlspecialchars($add_success) ?></div><?php endif; ?>
    <?php if($add_error):   ?><div class="alert alert-danger"><?= htmlspecialchars($add_error)   ?></div><?php endif; ?>

    <!-- ═══ OVERVIEW ═══ -->
    <div class="tab-pane active" id="tab-overview">
      <div class="page-header">
        <h1>Welcome back, <?= htmlspecialchars(explode(' ',$user['full_name'])[0]) ?> 👋</h1>
        <p>Here's what's happening with your store today.</p>
      </div>

      <!-- Stat cards -->
      <div class="grid-4" style="margin-bottom:28px;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#e8effd;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
          </div>
          <div class="stat-info">
            <div class="stat-num"><?= $stats['active_products'] ?></div>
            <div class="stat-label">Active Products</div>
            <div class="stat-change"><?= $stats['total_products'] ?> total listed</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#dcfce7;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div class="stat-info">
            <div class="stat-num"><?= $stats['total_orders'] ?></div>
            <div class="stat-label">Total Orders</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef3c7;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--warning)" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
          </div>
          <div class="stat-info">
            <div class="stat-num">$<?= number_format($stats['revenue'], 0) ?></div>
            <div class="stat-label">Total Revenue</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fee2e2;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          </div>
          <div class="stat-info">
            <div class="stat-num"><?= $stats['open_rfqs'] + $stats['global_rfqs'] ?></div>
            <div class="stat-label">Open RFQs</div>
            <div class="stat-change" style="color:var(--danger);">Needs attention</div>
          </div>
        </div>
      </div>

      <div class="grid-2" style="gap:24px;">
        <!-- Recent products -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Recent Products</div>
            <button onclick="showTab('products')" class="btn btn-ghost btn-sm">View All</button>
          </div>
          <?php foreach(array_slice($recent_products,0,4) as $p): ?>
            <div class="product-row">
              <div>
                <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($p['product_name']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($p['category'] ?? '—') ?> · $<?= number_format($p['price'],2) ?></div>
              </div>
              <span class="badge badge-<?= $p['status']==='active'?'success':($p['status']==='draft'?'gray':'warning') ?>"><?= $p['status'] ?></span>
              <span style="font-size:13px;color:var(--text-muted);">Qty: <?= $p['quantity'] ?></span>
            </div>
          <?php endforeach; ?>
          <?php if(empty($recent_products)): ?>
            <div class="empty-state" style="padding:30px;"><p>No products yet. <a href="#" onclick="showTab('add_product')">Add your first →</a></p></div>
          <?php endif; ?>
        </div>

        <!-- Recent RFQs -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Latest RFQs</div>
            <button onclick="showTab('rfqs')" class="btn btn-ghost btn-sm">View All</button>
          </div>
          <?php foreach($recent_rfqs as $rfq): ?>
            <div style="padding:12px 0;border-bottom:1px solid var(--border);">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                  <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($rfq['product_name']) ?></div>
                  <div style="font-size:12px;color:var(--text-muted);">by <?= htmlspecialchars($rfq['buyer_name']) ?> · Qty: <?= htmlspecialchars($rfq['quantity']) ?> <?= htmlspecialchars($rfq['unit']) ?></div>
                </div>
                <span class="badge badge-<?= $rfq['status']==='open'?'success':($rfq['status']==='responded'?'warning':'gray') ?>"><?= $rfq['status'] ?></span>
              </div>
              <?php if($rfq['target_price']): ?>
                <div style="font-size:12px;color:var(--primary);margin-top:4px;">Target: <?= htmlspecialchars($rfq['target_price']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if(empty($recent_rfqs)): ?>
            <div class="empty-state" style="padding:30px;"><p>No open RFQs right now.</p></div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ═══ PRODUCTS ═══ -->
    <div class="tab-pane" id="tab-products">
      <div class="page-header flex justify-between items-center">
        <div>
          <h1>My Products</h1>
          <p><?= $stats['active_products'] ?> active · <?= $stats['total_products'] ?> total</p>
        </div>
        <button onclick="showTab('add_product')" class="btn btn-primary">+ Add Product</button>
      </div>

      <?php
      $stmt2 = $conn->prepare("SELECT * FROM products WHERE seller_id=? ORDER BY created_at DESC");
      $stmt2->bind_param('i', $seller_id); $stmt2->execute();
      $all_products = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC); $stmt2->close();
      ?>

      <div class="card" style="padding:0;">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($all_products as $p): ?>
              <tr>
                <td>
                  <div style="font-weight:600;"><?= htmlspecialchars($p['product_name']) ?></div>
                  <?php if($p['sku']): ?><div style="font-size:12px;color:var(--text-muted);">SKU: <?= htmlspecialchars($p['sku']) ?></div><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($p['category'] ?? '—') ?></td>
                <td><strong>$<?= number_format($p['price'],2) ?></strong></td>
                <td><?= $p['quantity'] ?> units</td>
                <td>
                  <span class="badge badge-<?= $p['status']==='active'?'success':($p['status']==='draft'?'gray':'warning') ?>">
                    <?= ucfirst($p['status']) ?>
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:8px;">
                    <form method="POST" style="margin:0;">
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                      <input type="hidden" name="new_status" value="<?= $p['status']==='active'?'inactive':'active' ?>">
                      <button type="submit" class="btn btn-ghost btn-sm"><?= $p['status']==='active'?'Deactivate':'Activate' ?></button>
                    </form>
                    <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this product?');">
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($all_products)): ?>
              <tr><td colspan="6"><div class="empty-state"><p>No products yet. <a href="#" onclick="showTab('add_product')">Add your first →</a></p></div></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ═══ ORDERS ═══ -->
    <div class="tab-pane" id="tab-orders">
      <div class="page-header">
        <h1>Orders</h1>
        <p>Orders containing your products</p>
      </div>

      <?php
      $stmt3 = $conn->prepare("SELECT DISTINCT o.*, u.full_name AS buyer_name, u.email AS buyer_email FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id JOIN users u ON u.id=o.buyer_id WHERE p.seller_id=? ORDER BY o.created_at DESC");
      $stmt3->bind_param('i', $seller_id); $stmt3->execute();
      $all_orders = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC); $stmt3->close();
      ?>

      <div class="card" style="padding:0;">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>Order #</th><th>Buyer</th><th>Amount</th><th>Status</th><th>Date</th><th>Notes</th></tr>
            </thead>
            <tbody>
              <?php foreach($all_orders as $o): ?>
              <tr>
                <td><strong>#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
                <td>
                  <div style="font-weight:600;"><?= htmlspecialchars($o['buyer_name']) ?></div>
                  <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($o['buyer_email']) ?></div>
                </td>
                <td><strong>$<?= number_format($o['total_amount'],2) ?></strong></td>
                <td><span class="badge badge-<?= $statusColors[$o['status']] ?? 'gray' ?>"><?= ucfirst($o['status']) ?></span></td>
                <td style="font-size:13px;color:var(--text-muted);"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                <td style="font-size:13px;max-width:200px;"><?= htmlspecialchars($o['notes'] ?? '—') ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($all_orders)): ?>
              <tr><td colspan="6"><div class="empty-state"><p>No orders yet.</p></div></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ═══ RFQs ═══ -->
    <div class="tab-pane" id="tab-rfqs">
      <div class="page-header">
        <h1>RFQ Inbox</h1>
        <p>Open requests from buyers — respond to win business</p>
      </div>

      <?php
      $stmt4 = $conn->prepare("SELECT * FROM rfqs WHERE (seller_id=? OR seller_id IS NULL) ORDER BY status='open' DESC, created_at DESC");
      $stmt4->bind_param('i', $seller_id); $stmt4->execute();
      $all_rfqs = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC); $stmt4->close();
      ?>

      <?php if(empty($all_rfqs)): ?>
        <div class="empty-state card"><p>No RFQs to display.</p></div>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
          <?php foreach($all_rfqs as $rfq): ?>
          <div class="card" style="border-left:4px solid <?= $rfq['status']==='open'?'var(--primary)':($rfq['status']==='responded'?'var(--warning)':'var(--border)') ?>;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
              <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                  <span style="font-family:var(--font-head);font-size:16px;font-weight:700;"><?= htmlspecialchars($rfq['product_name']) ?></span>
                  <span class="badge badge-<?= $rfq['status']==='open'?'success':($rfq['status']==='responded'?'warning':'gray') ?>"><?= $rfq['status'] ?></span>
                  <?php if(!$rfq['seller_id']): ?><span class="badge badge-primary" style="font-size:10px;">OPEN TO ALL</span><?php endif; ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:16px;font-size:13px;color:var(--text-muted);">
                  <span>👤 <?= htmlspecialchars($rfq['buyer_name']) ?><?= $rfq['buyer_company'] ? ' · '.htmlspecialchars($rfq['buyer_company']) : '' ?></span>
                  <span>📦 Qty: <?= htmlspecialchars($rfq['quantity']) ?> <?= htmlspecialchars($rfq['unit']) ?></span>
                  <?php if($rfq['target_price']): ?><span>💰 Target: <?= htmlspecialchars($rfq['target_price']) ?></span><?php endif; ?>
                  <?php if($rfq['destination']): ?><span>📍 <?= htmlspecialchars($rfq['destination']) ?></span><?php endif; ?>
                  <?php if($rfq['category']): ?><span>🏷️ <?= htmlspecialchars($rfq['category']) ?></span><?php endif; ?>
                </div>
                <?php if($rfq['description']): ?>
                  <div style="margin-top:10px;font-size:14px;color:var(--text);background:var(--bg-soft);padding:10px 14px;border-radius:var(--radius);line-height:1.6;">
                    <?= nl2br(htmlspecialchars($rfq['description'])) ?>
                  </div>
                <?php endif; ?>
              </div>
              <div style="text-align:right;flex-shrink:0;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;"><?= date('d M Y', strtotime($rfq['created_at'])) ?></div>
                <?php if($rfq['status'] === 'open'): ?>
                  <a href="mailto:<?= htmlspecialchars($rfq['buyer_email']) ?>?subject=Re: RFQ for <?= urlencode($rfq['product_name']) ?>&body=Dear <?= urlencode($rfq['buyer_name']) ?>,%0A%0AThank you for your RFQ. We are pleased to provide a quotation for <?= urlencode($rfq['product_name']) ?>.%0A%0AQuantity: <?= urlencode($rfq['quantity']) ?> <?= urlencode($rfq['unit']) ?>%0AUnit Price: $%0ATotal: $%0ADelivery: %0A%0APlease find our detailed offer attached.%0A%0AKind regards,%0A<?= urlencode($user['full_name']) ?>"
                     class="btn btn-primary btn-sm">Reply via Email</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ═══ ADD PRODUCT ═══ -->
    <div class="tab-pane" id="tab-add_product">
      <div class="page-header">
        <h1>Add New Product</h1>
        <p>List a product to start receiving orders and RFQ inquiries</p>
      </div>
      <div class="card" style="max-width:800px;">
        <form method="POST">
          <input type="hidden" name="action" value="add_product">

          <div class="form-group">
            <label class="form-label">Product Name <span style="color:var(--danger);">*</span></label>
            <input type="text" name="product_name" class="form-control" placeholder="e.g. Industrial Hydraulic Pump 50HP" required>
          </div>

          <div class="grid-3" style="gap:16px;">
            <div class="form-group">
              <label class="form-label">Category</label>
              <select name="category" class="form-control form-select">
                <option value="">Select Category</option>
                <?php foreach($catsList as $c): ?>
                  <option value="<?= $c ?>"><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Price (USD) <span style="color:var(--danger);">*</span></label>
              <input type="number" name="price" class="form-control" placeholder="0.00" step="0.01" min="0" required>
            </div>
            <div class="form-group">
              <label class="form-label">Available Quantity</label>
              <input type="number" name="quantity" class="form-control" placeholder="0" min="0">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">SKU / Product Code</label>
            <input type="text" name="sku" class="form-control" placeholder="e.g. HYD-PUMP-50HP">
          </div>

          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="5" placeholder="Detailed product specifications, certifications, use cases…"></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Listing Status</label>
            <select name="status" class="form-control form-select">
              <option value="active">Active — Visible to buyers</option>
              <option value="draft">Draft — Hidden</option>
            </select>
          </div>

          <div style="display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary btn-lg">Publish Product</button>
            <button type="reset" class="btn btn-ghost btn-lg">Clear</button>
          </div>
        </form>
      </div>
    </div>

  </main>
</div>

<?php require_once '../../includes/footer.php'; ?>

<script>
function showTab(name) {
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
  const pane = document.getElementById('tab-' + name);
  if (pane) pane.classList.add('active');
  document.querySelectorAll('.sidebar-link').forEach(l => {
    if (l.getAttribute('onclick') && l.getAttribute('onclick').includes("'" + name + "'")) {
      l.classList.add('active');
    }
  });
}
</script>
</body>
</html>
