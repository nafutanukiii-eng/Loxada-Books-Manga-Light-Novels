<?php
// Loxada Books — Shopee-style storefront views. Called from index.php: shop_view('product'|'cart'|'checkout'|'orders'|'order').

function shop_csrf_fields(string $action): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="action" value="' . e($action) . '">';
}

function shop_view(string $which): void {
    $fn = 'shop_view_' . $which;
    $fn();
}

/* ------------------------------------------------------------ product page */
function shop_view_product(): void {
    $pdo = db();
    $s = $pdo->prepare('SELECT * FROM products WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $p = $s->fetch();
    $viewer = user();
    if (!$p || ($p['status'] !== 'active' && (($viewer['role'] ?? '') !== 'admin'))) { echo '<p class="empty-state">Title not found.</p>'; return; }

    $sold = (int)$pdo->query('SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.order_status<>"cancelled" AND oi.product_id=' . (int)$p['id'])->fetchColumn();
    $physOk = (float)$p['price'] > 0 && (int)$p['stock'] > 0;
    $digOk = (float)$p['digital_price'] > 0;
    $owned = $viewer && $digOk && owns_digital((int)$viewer['id'], (int)$p['id']);
    $default = $physOk ? 'physical' : ($digOk && !$owned ? 'digital' : '');

    $sid = (int)($p['source_series_id'] ?? 0);
    $as = $pdo->prepare('SELECT * FROM product_digital_assets WHERE product_id=? ORDER BY format'); $as->execute([$p['id']]); $assets = $as->fetchAll();
    $tags = genre_tags($p['genre']);
    ?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a><span>›</span><a href="index.php?page=store">Titles</a><?php foreach (array_slice($tags, 0, 1) as $t): ?><span>›</span><a href="index.php?page=store&amp;genre=<?= urlencode($t) ?>"><?= e($t) ?></a><?php endforeach; ?><span>›</span><b><?= e($p['title']) ?></b></nav>
<form method="post" class="shop-product card" data-shop-product data-phys-price="<?= (float)$p['price'] ?>" data-dig-price="<?= (float)$p['digital_price'] ?>" data-stock="<?= (int)$p['stock'] ?>">
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
  <div class="sp-gallery"><div class="cover big"><?= cover_inner($p['cover_path'], $p['title']) ?></div></div>
  <div class="sp-info">
    <h1 class="sp-title"><span class="fmt-pill"><?= e($p['format']) ?></span><?= e($p['title']) ?></h1>
    <div class="sp-meta"><span><b><?= number_format($sold) ?></b> sold</span><span>By <b><?= e($p['author']) ?></b></span><?php if ($p['publisher']): ?><span><?= e($p['publisher']) ?></span><?php endif; ?></div>
    <div class="sp-price" id="spPrice"><?= money($default === 'digital' ? $p['digital_price'] : ($default === 'physical' ? $p['price'] : max($p['price'], $p['digital_price']))) ?></div>
    <dl class="sp-rows">
      <dt>Shipping</dt><dd id="spShip"><?= $default === 'digital' ? 'Instant digital access once payment is confirmed' : 'Free shipping · Cash on Delivery available' ?></dd>
      <dt>Edition</dt><dd><div class="sp-options">
        <?php if ($physOk): ?><label class="sp-opt"><input type="radio" name="edition" value="physical" <?= $default === 'physical' ? 'checked' : '' ?>><span>Physical · <?= money($p['price']) ?></span></label><?php endif; ?>
        <?php if ($digOk): ?><label class="sp-opt<?= $owned ? ' is-disabled' : '' ?>"><input type="radio" name="edition" value="digital" <?= $default === 'digital' ? 'checked' : '' ?> <?= $owned ? 'disabled' : '' ?>><span>Digital · <?= money($p['digital_price']) ?><?= $owned ? ' (owned)' : '' ?></span></label><?php endif; ?>
        <?php if (!$physOk && !$digOk): ?><span class="muted">Currently unavailable</span><?php endif; ?>
      </div></dd>
      <dt>Quantity</dt><dd><div class="qty-stepper" data-qty><button type="button" data-step="-1" aria-label="Decrease quantity">−</button><input type="number" name="quantity" value="1" min="1" max="<?= max(1, min(50, (int)$p['stock'])) ?>" aria-label="Quantity"><button type="button" data-step="1" aria-label="Increase quantity">+</button></div><span class="sp-stock" id="spStock"><?= $default === 'digital' ? 'Digital copy · 1 per account' : ($physOk ? (int)$p['stock'] . ' pieces available' : '') ?></span></dd>
    </dl>
    <?php if ($owned): ?><div class="notice">You own this digital edition. <?php foreach ($assets as $a): ?><a href="download.php?asset=<?= (int)$a['id'] ?>">Download <?= e($a['format']) ?></a> · <?php endforeach; ?><a href="index.php?page=library">Open library</a></div><?php endif; ?>
    <div class="sp-actions">
      <button type="submit" name="action" value="cart_add" class="btn-cart" <?= $default === '' ? 'disabled' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.5l2 11h10.5l2-8H7"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>Add To Cart</button>
      <button type="submit" name="action" value="buy_now" class="btn-buy" <?= $default === '' ? 'disabled' : '' ?>>Buy Now</button>
      <?php if ($sid): ?><a class="btn-ghost" href="index.php?page=series&amp;id=<?= $sid ?>">Read free chapters</a><?php endif; ?>
    </div>
    <ul class="sp-guarantee"><li>Authentic Loxada Books titles</li><li>Demo payments are confirmed manually by an administrator</li></ul>
  </div>
</form>
<section class="card sp-spec">
  <h2>Product Specifications</h2>
  <dl class="spec-grid">
    <dt>Format</dt><dd><?= e($p['format']) ?></dd>
    <dt>Genre</dt><dd><?php foreach ($tags as $t): ?><a class="tag" href="index.php?page=store&amp;genre=<?= urlencode($t) ?>"><?= e($t) ?></a> <?php endforeach; ?><?= $tags ? '' : '—' ?></dd>
    <dt>Author</dt><dd><?= e($p['author'] ?: '—') ?></dd>
    <dt>Publisher</dt><dd><?= e($p['publisher'] ?: '—') ?></dd>
    <dt>SKU</dt><dd><?= e($p['sku']) ?></dd>
    <?php if ($assets): ?><dt>Digital formats</dt><dd><?= e(implode(', ', array_column($assets, 'format'))) ?></dd><?php endif; ?>
  </dl>
  <h2>Product Description</h2>
  <p class="sp-desc"><?= nl2br(e($p['synopsis'] ?: 'No description yet.')) ?></p>
</section>
<?php $pr=$pdo->prepare("SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status='visible' ORDER BY r.created_at DESC LIMIT 30");$pr->execute([$p['id']]);$productReviews=$pr->fetchAll();$pa=$pdo->prepare("SELECT AVG(rating),COUNT(*) FROM reviews WHERE product_id=? AND status='visible'");$pa->execute([$p['id']]);[$productAvg,$productReviewCount]=$pa->fetch(PDO::FETCH_NUM);?>
<section class="card product-reviews"><h2>Ratings &amp; reviews</h2><p><strong><?=number_format((float)$productAvg,1)?> / 5</strong> · <?= (int)$productReviewCount?> verified reader review<?=((int)$productReviewCount===1?'':'s')?></p><?php foreach($productReviews as $review):?><article class="row"><div><b><?=e($review['name'])?> · <?= (int)$review['rating']?>/5</b><p><?=nl2br(e($review['body']))?></p></div><?php if($viewer&&$viewer['role']==='admin'):?><form method="post"><?=shop_csrf_fields('hide_review')?><input type="hidden" name="review_id" value="<?=$review['id']?>"><button>Hide review</button></form><?php endif;?></article><?php endforeach;?><?php if($viewer&&feature_review_eligible((int)$viewer['id'],null,(int)$p['id'])):?><form method="post" class="review-form"><?=shop_csrf_fields('review_title')?><input type="hidden" name="product_id" value="<?=$p['id']?>"><label>Your rating<select name="rating"><option value="5">5 - Excellent</option><option value="4">4 - Very good</option><option value="3">3 - Good</option><option value="2">2 - Fair</option><option value="1">1 - Poor</option></select></label><label>Your review<textarea name="review_body" maxlength="2000" required></textarea></label><button class="primary">Submit review</button></form><?php elseif(!$viewer):?><p><a href="index.php?page=login">Sign in</a> to review a title you purchased.</p><?php else:?><p class="muted">Purchase this title to leave a verified review.</p><?php endif;?></section>
<?php
}

/* -------------------------------------------------------------------- cart */
function shop_view_cart(): void {
    require_login();
    $rows = cart_rows((int)user()['id']);
    ?>
<div class="page-head"><h1>Shopping Cart</h1></div>
<?php if (!$rows): ?>
<section class="card cart-empty"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.5l2 11h10.5l2-8H7"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg><h2>Your shopping cart is empty</h2><a class="button" href="index.php?page=store">Go Shopping Now</a></section>
<?php return; endif; ?>
<form method="post" id="cartForm"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"></form>
<div class="cart" data-cart>
  <div class="cart-head"><label class="cart-check"><input type="checkbox" data-select-all aria-label="Select all"></label><span>Product</span><span>Unit Price</span><span>Quantity</span><span>Total Price</span><span>Actions</span></div>
  <?php foreach ($rows as $r): $unit = line_unit($r); $line = $unit * (int)$r['quantity']; $problem = line_problem($r); ?>
  <div class="cart-row<?= $problem ? ' is-problem' : '' ?>">
    <label class="cart-check"><input type="checkbox" form="cartForm" name="sel[]" value="<?= (int)$r['cart_id'] ?>" data-line="<?= $problem ? 0 : $line ?>" <?= $problem ? 'disabled' : '' ?> aria-label="Select <?= e($r['title']) ?>"></label>
    <a class="cart-product" href="index.php?page=product&amp;id=<?= (int)$r['id'] ?>"><span class="cart-thumb"><?= cover_inner($r['cover_path'], $r['title']) ?></span><span><b><?= e($r['title']) ?></b><small>Edition: <?= e(ucfirst($r['edition'])) ?></small><?php if ($problem): ?><em class="cart-warn"><?= e($problem) ?></em><?php endif; ?></span></a>
    <span class="cart-unit" data-label="Unit Price"><?= money($unit) ?></span>
    <span data-label="Quantity"><?php if ($r['edition'] === 'digital'): ?><span class="muted">1 (digital)</span><?php else: ?>
      <form method="post" class="qty-stepper"><?= shop_csrf_fields('cart_update') ?><input type="hidden" name="cart_id" value="<?= (int)$r['cart_id'] ?>"><button name="quantity" value="<?= max(1, (int)$r['quantity'] - 1) ?>" aria-label="Decrease quantity">−</button><input value="<?= (int)$r['quantity'] ?>" readonly aria-label="Quantity"><button name="quantity" value="<?= (int)$r['quantity'] + 1 ?>" aria-label="Increase quantity">+</button></form><?php endif; ?></span>
    <span class="cart-total" data-label="Total Price"><?= money($line) ?></span>
    <form method="post" class="cart-del"><?= shop_csrf_fields('cart_remove') ?><input type="hidden" name="cart_id" value="<?= (int)$r['cart_id'] ?>"><button class="link-btn">Delete</button></form>
  </div>
  <?php endforeach; ?>
  <div class="cart-bar">
    <label class="cart-check"><input type="checkbox" data-select-all> <span>Select All (<?= count($rows) ?>)</span></label>
    <button type="submit" form="cartForm" name="action" value="cart_remove_selected" class="link-btn">Delete</button>
    <span class="cart-sum">Total (<b data-count>0</b> item<span data-plural>s</span>): <strong data-total>₱0.00</strong></span>
    <button type="submit" form="cartForm" name="action" value="cart_checkout" class="btn-buy" data-checkout disabled>Check Out</button>
  </div>
</div>
<?php
}

/* ---------------------------------------------------------------- checkout */
function shop_view_checkout(): void {
    require_login();
    $uid = (int)user()['id'];
    $ids = parse_ids($_GET['items'] ?? ($_POST['items'] ?? ''));
    $rows = cart_rows($uid, $ids);
    if (!$ids || !$rows) { echo '<section class="card cart-empty"><h2>Nothing to check out</h2><p class="muted">Select items in your cart first.</p><a class="button" href="index.php?page=cart">Back to cart</a></section>'; return; }
    $hasDigital = (bool)array_filter($rows, function ($r) { return $r['edition'] === 'digital'; });
    $hasPhysical = (bool)array_filter($rows, function ($r) { return $r['edition'] === 'physical'; });
    $last = db()->prepare('SELECT recipient,phone,shipping_address FROM orders WHERE user_id=? AND shipping_address<>"" ORDER BY id DESC LIMIT 1'); $last->execute([$uid]); $prev = $last->fetch() ?: ['recipient' => user()['name'], 'phone' => '', 'shipping_address' => ''];
    $recipient = $_POST['recipient'] ?? $prev['recipient']; $phone = $_POST['phone'] ?? $prev['phone']; $address = $_POST['address'] ?? $prev['shipping_address'];
    $sel = $_POST['payment'] ?? ($hasDigital ? 'GCash (demo)' : 'Cash on Delivery');
    $subtotal = 0; foreach ($rows as $r) $subtotal += line_unit($r) * (int)$r['quantity'];
    ?>
<div class="page-head"><h1>Checkout</h1></div>
<form method="post" class="checkout" data-checkout-form>
  <?= shop_csrf_fields('place_order') ?><input type="hidden" name="items" value="<?= e(implode(',', $ids)) ?>">
  <section class="card co-box"><h2><span class="co-pin">●</span> Delivery Address</h2>
    <?php if ($hasPhysical): ?>
    <div class="co-grid"><label>Full name<input name="recipient" maxlength="160" value="<?= e($recipient) ?>" required></label><label>Phone number<input name="phone" maxlength="40" value="<?= e($phone) ?>" required></label><label class="co-wide">Complete address<textarea name="address" rows="2" maxlength="1000" required><?= e($address) ?></textarea></label></div>
    <?php else: ?><p class="muted">No shipping address needed. Digital items are added to your library after an administrator confirms payment.</p><input type="hidden" name="recipient" value=""><input type="hidden" name="phone" value=""><input type="hidden" name="address" value=""><?php endif; ?>
  </section>
  <section class="card co-box"><h2>Products Ordered</h2>
    <div class="co-items"><div class="co-items-head"><span>Product</span><span>Unit Price</span><span>Qty</span><span>Subtotal</span></div>
    <?php foreach ($rows as $r): $problem = line_problem($r); ?>
      <div class="co-item"><span class="cart-product"><span class="cart-thumb"><?= cover_inner($r['cover_path'], $r['title']) ?></span><span><b><?= e($r['title']) ?></b><small>Edition: <?= e(ucfirst($r['edition'])) ?></small><?php if ($problem): ?><em class="cart-warn"><?= e($problem) ?> — go back and update your cart</em><?php endif; ?></span></span><span data-label="Unit Price"><?= money(line_unit($r)) ?></span><span data-label="Qty"><?= (int)$r['quantity'] ?></span><span data-label="Subtotal"><?= money(line_unit($r) * (int)$r['quantity']) ?></span></div>
    <?php endforeach; ?></div>
  </section>
  <section class="card co-box"><h2>Payment Method</h2>
    <div class="pay-list">
    <?php foreach (SHOP_PAYMENTS as $name => $desc): $disabled = $name === 'Cash on Delivery' && $hasDigital; ?>
      <label class="pay-opt<?= $disabled ? ' is-disabled' : '' ?><?= $sel === $name && !$disabled ? ' is-selected' : '' ?>"><input type="radio" name="payment" value="<?= e($name) ?>" <?= $sel === $name && !$disabled ? 'checked' : '' ?> <?= $disabled ? 'disabled' : '' ?> required><span><b><?= e($name) ?></b><small><?= $disabled ? 'Not available when your order has digital items.' : e($desc) ?></small></span></label>
    <?php endforeach; ?>
    </div>
  </section>
  <section class="card co-box co-summary">
    <dl><dt>Merchandise Subtotal</dt><dd><?= money($subtotal) ?></dd><dt>Shipping Subtotal</dt><dd><?= $hasPhysical ? 'Free' : '—' ?></dd><dt class="co-grand">Total Payment</dt><dd class="co-grand"><?= money($subtotal) ?></dd></dl>
    <p class="muted co-note">Demo payments are not processed online. By placing this order you agree to our demo terms.</p>
    <div class="co-actions"><a class="btn-ghost" href="index.php?page=cart">Back to cart</a><button class="btn-buy" type="submit">Place Order</button></div>
  </section>
</form>
<?php
}

/* ------------------------------------------------------------------ orders */
function shop_order_badge(string $tab): string { return '<span class="ord-status ord-' . e($tab) . '">' . e(strtoupper(order_tab_label($tab))) . '</span>'; }

function shop_order_actions(array $o, string $tab, bool $isAdmin, bool $detail = false): void {
    if ($isAdmin) {
        if ($o['order_status'] === 'cancelled') return; ?>
<form method="post" class="review ord-admin"><?= shop_csrf_fields('admin_order_update') ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><select name="status" aria-label="New status"><option value="paid">Confirm payment</option><option value="processing">Processing</option><option value="packed">Packed</option><option value="shipped">Shipped</option><option value="delivered">Delivered</option><option value="cancelled">Cancel order</option></select><button>Update order</button></form>
<?php   return; }
    $cancellable = in_array($o['payment_status'], ['pending', 'awaiting_cod'], true) && in_array($o['order_status'], ['placed', 'processing', 'packed'], true);
    if ($cancellable): ?><form method="post" onsubmit="return confirm('Cancel this order?')"><?= shop_csrf_fields('cancel_my_order') ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><button class="btn-ghost">Cancel Order</button></form><?php endif;
    if ($tab === 'receive'): ?><form method="post"><?= shop_csrf_fields('confirm_received') ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><button class="btn-buy">Order Received</button></form><?php endif;
    if ($tab === 'completed'): ?><a class="btn-ghost" href="index.php?page=library">My Library</a><?php endif;
    if (!$detail): ?><a class="btn-ghost" href="index.php?page=order&amp;id=<?= (int)$o['id'] ?>">View Details</a><?php endif;
}

function shop_order_items(array $items): void {
    foreach ($items as $it): ?>
  <a class="ord-item" href="index.php?page=product&amp;id=<?= (int)$it['product_id'] ?>"><span class="cart-thumb"><?= cover_inner($it['cover_path'] ?? '', $it['title_snapshot']) ?></span><span class="ord-item-main"><b><?= e($it['title_snapshot']) ?></b><small>Edition: <?= e(ucfirst($it['edition'])) ?></small><small>x<?= (int)$it['quantity'] ?></small></span><span class="ord-item-price"><?= money($it['unit_price']) ?><small>Line total: <?= money((float)$it['unit_price']*(int)$it['quantity']) ?></small></span></a>
<?php endforeach;
}

function shop_view_orders(): void {
    require_login();
    $pdo = db(); $isAdmin = user()['role'] === 'admin';
    $tabs = ['all' => 'All', 'pay' => 'To Pay', 'ship' => 'To Ship', 'receive' => 'To Receive', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $tab = $_GET['tab'] ?? 'all'; if (!isset($tabs[$tab])) $tab = 'all';
    $term = trim((string)($_GET['q'] ?? ''));
    if ($isAdmin) $orders = $pdo->query('SELECT o.*,u.name customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC,o.id DESC LIMIT 300')->fetchAll();
    else { $q = $pdo->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC,id DESC'); $q->execute([user()['id']]); $orders = $q->fetchAll(); }
    $map = order_items_map(array_column($orders, 'id'));
    $counts = array_fill_keys(array_keys($tabs), 0);
    foreach ($orders as &$o) { $o['_tab'] = order_tab($o, $map[$o['id']] ?? []); $counts['all']++; $counts[$o['_tab']]++; } unset($o);
    $shown = array_values(array_filter($orders, function ($o) use ($tab, $term, $map) {
        if ($tab !== 'all' && $o['_tab'] !== $tab) return false;
        if ($term === '') return true;
        $hay = $o['order_number'] . ' ' . ($o['customer'] ?? '');
        foreach ($map[$o['id']] ?? [] as $it) $hay .= ' ' . $it['title_snapshot'];
        return stripos($hay, $term) !== false;
    }));
    ?>
<div class="page-head"><h1><?= $isAdmin ? 'Order management' : 'My Purchases' ?></h1></div>
<nav class="ord-tabs" aria-label="Order status"><?php foreach ($tabs as $k => $label): ?><a class="<?= $tab === $k ? 'is-active' : '' ?>" href="index.php?page=orders&amp;tab=<?= e($k) ?><?= $term !== '' ? '&amp;q=' . urlencode($term) : '' ?>"><?= e($label) ?><?php if ($counts[$k] && $k !== 'all'): ?><span class="ord-count"><?= $counts[$k] ?></span><?php endif; ?></a><?php endforeach; ?></nav>
<form method="get" class="ord-search"><input type="hidden" name="page" value="orders"><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="search" name="q" value="<?= e($term) ?>" placeholder="Search by order number<?= $isAdmin ? ', customer' : '' ?> or product name" aria-label="Search orders"></form>
<?php if (!$shown): ?><section class="card cart-empty"><h2>No orders yet</h2><p class="muted">Orders you place will show up here.</p><a class="button" href="index.php?page=store">Go Shopping Now</a></section><?php endif;
    foreach ($shown as $o): $items = $map[$o['id']] ?? []; ?>
<section class="card ord-card">
  <header class="ord-head"><span><b>Loxada Books</b> · <?= e($o['order_number']) ?><?= $isAdmin ? ' · ' . e($o['customer']) : '' ?></span><?= shop_order_badge($o['_tab']) ?></header>
  <?php shop_order_items($items); ?>
  <footer class="ord-foot"><div class="ord-meta"><small><?= e(date('M j, Y g:i A', strtotime($o['created_at']))) ?> · <?= e($o['payment_method']) ?> · <?= e(str_replace('_', ' ', $o['payment_status'])) ?></small><span class="ord-total">Order Total: <strong><?= money($o['total']) ?></strong></span></div><div class="ord-actions"><?php shop_order_actions($o, $o['_tab'], $isAdmin); ?><a class="btn-ghost" href="index.php?page=order&amp;id=<?= (int)$o['id'] ?>">View details</a><a class="btn-ghost" href="index.php?page=invoice&amp;id=<?= (int)$o['id'] ?>">Print invoice</a></div></footer>
</section>
<?php endforeach;
}

function shop_view_order(): void {
    require_login();
    $pdo = db(); $isAdmin = user()['role'] === 'admin';
    $q = $pdo->prepare('SELECT o.*,u.name customer,u.email customer_email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?'); $q->execute([(int)($_GET['id'] ?? 0)]); $o = $q->fetch();
    if (!$o || (!$isAdmin && (int)$o['user_id'] !== (int)user()['id'])) { echo '<p class="empty-state">Order not found.</p>'; return; }
    $items = order_items_map([$o['id']])[$o['id']] ?? [];
    $tab = order_tab($o, $items);
    $digitalOnly = $items && !array_filter($items, function ($i) { return $i['edition'] !== 'digital'; });
    $paid = $o['payment_status'] === 'paid';
    $steps = $digitalOnly
        ? [['Order Placed', true], ['Payment Confirmed', $paid], ['Added to Library', $paid]]
        : [['Order Placed', true], [$o['payment_status'] === 'awaiting_cod' ? 'Cash on Delivery' : 'Payment Confirmed', $paid || $o['payment_status'] === 'awaiting_cod'], ['Packed', in_array($o['order_status'], ['packed', 'shipped', 'delivered'], true)], ['Shipped', in_array($o['order_status'], ['shipped', 'delivered'], true)], ['Delivered', $o['order_status'] === 'delivered']];
    ?>
<p><a class="back-link" href="index.php?page=orders">‹ <?= $isAdmin ? 'All orders' : 'My Purchases' ?></a></p>
<section class="card ord-card ord-detail">
  <header class="ord-head"><span><b>Order <?= e($o['order_number']) ?></b> · <?= e(date('M j, Y g:i A', strtotime($o['created_at']))) ?></span><?= shop_order_badge($tab) ?></header>
  <?php if ($tab === 'cancelled'): ?><p class="ord-cancelled">This order was cancelled.</p>
  <?php else: ?><ol class="ord-steps"><?php foreach ($steps as [$label, $done]): ?><li class="<?= $done ? 'is-done' : '' ?>"><span class="ord-dot"><?= $done ? '✓' : '' ?></span><span><?= e($label) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
  <?php if ($tab === 'pay'): ?><p class="notice">Waiting for payment confirmation. This is a demo payment, so an administrator confirms it manually.</p><?php endif; ?>
  <div class="ord-cols">
    <div><h3>Delivery</h3><?php if ($digitalOnly): ?><p class="muted">Digital order. No shipping needed.</p><?php else: ?><p><b><?= e($o['recipient']) ?></b><br><?= e($o['phone']) ?><br><?= nl2br(e($o['shipping_address'])) ?></p><?php endif; ?><?php if ($isAdmin): ?><p class="muted">Customer: <?= e($o['customer']) ?> (<?= e($o['customer_email']) ?>)</p><?php endif; ?></div>
    <div><h3>Payment</h3><p><?= e($o['payment_method']) ?><br><span class="muted"><?= e(ucwords(str_replace('_', ' ', $o['payment_status']))) ?></span></p></div>
  </div>
  <?php shop_order_items($items); ?>
  <?php $ev=db()->prepare('SELECT * FROM order_events WHERE order_id=? ORDER BY created_at,id');$ev->execute([$o['id']]);$events=$ev->fetchAll();?><section class="order-timeline"><h3>Order timeline</h3><?php foreach($events as $event):?><p><b><?=e(ucwords(str_replace('_',' ',$event['event'])))?></b> · <?=e(date('M j, Y g:i A',strtotime($event['created_at'])))?><?= $event['note']?' — '.e($event['note']):''?></p><?php endforeach;?></section><p><a href="index.php?page=invoice&amp;id=<?=(int)$o['id']?>">Print invoice</a></p><dl class="co-summary-dl"><dt>Merchandise Subtotal</dt><dd><?= money($o['subtotal']) ?></dd><dt>Shipping Fee</dt><dd><?= (float)$o['shipping_fee'] > 0 ? money($o['shipping_fee']) : 'Free' ?></dd><dt class="co-grand">Order Total</dt><dd class="co-grand"><?= money($o['total']) ?></dd></dl>
  <footer class="ord-foot"><span></span><div class="ord-actions"><?php shop_order_actions($o, $tab, $isAdmin, true); ?></div></footer>
</section>
<?php
}
