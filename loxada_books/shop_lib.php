<?php
// Loxada Books — shopping flow (cart, checkout, order tracking) + genre helpers.
// Loaded by index.php. Uses db(), user(), log_action(), record_inventory(), grant_order_library(), post_text() from there.

const SHOP_PAYMENTS = [
    'Cash on Delivery'     => 'Pay in cash when your order arrives. Physical items only.',
    'GCash (demo)'         => 'Demo payment. An administrator confirms it manually.',
    'Bank transfer (demo)' => 'Demo payment. An administrator confirms it manually.',
];

/* ------------------------------------------------------------------ genres */

/** Split a free-text genre ("Action Fantasy", "Science Fiction / Light Novel") into clean single tags. */
function genre_tags($raw): array {
    static $cache = [];
    $raw = trim((string)$raw);
    if ($raw === '') return [];
    if (isset($cache[$raw])) return $cache[$raw];
    $vocab = ['Slice of Life','Science Fiction','Sci-Fi','Light Novel','Martial Arts','Post-Apocalyptic','School Life','Action','Adventure','Fantasy','Cyberpunk','Romance','Comedy','Supernatural','Sports','Game','Drama','Horror','Mystery','Thriller','Isekai','Mecha','Historical','Psychological','Magic'];
    usort($vocab, function ($a, $b) { return strlen($b) <=> strlen($a); });
    $alias = ['sci-fi' => 'Science Fiction'];
    $tags = [];
    foreach (preg_split('/\s*[\/,|;]\s*/', $raw) as $part) {
        $part = trim($part);
        if ($part === '') continue;
        $rest = $part; $found = [];
        while ($rest !== '') {
            $hit = null;
            foreach ($vocab as $v) {
                if (preg_match('/^' . preg_quote($v, '/') . '(?=\s|$)\s*/i', $rest, $m)) { $hit = $v; $rest = ltrim(substr($rest, strlen($m[0]))); break; }
            }
            if ($hit === null) { $found = []; break; }
            $found[] = $hit;
        }
        if (!$found) $found = [$part];
        foreach ($found as $f) { $f = $alias[strtolower($f)] ?? $f; $tags[$f] = true; }
    }
    return $cache[$raw] = array_keys($tags);
}

/** True when a product belongs to the selected genre (or format such as "Light Novel"). */
function genre_matches(array $p, string $sel): bool {
    if ($sel === '') return true;
    if (strcasecmp((string)($p['format'] ?? ''), $sel) === 0) return true;
    if (strcasecmp((string)($p['genre'] ?? ''), $sel) === 0) return true;
    foreach (genre_tags($p['genre'] ?? '') as $t) if (strcasecmp($t, $sel) === 0) return true;
    return false;
}

/** Lowest sellable price of a product (so digital-only titles do not show ₱0.00). */
function price_from(array $p): float {
    $c = [];
    if ((float)$p['price'] > 0 && (int)$p['stock'] > 0) $c[] = (float)$p['price'];
    if ((float)$p['digital_price'] > 0) $c[] = (float)$p['digital_price'];
    if (!$c && (float)$p['price'] > 0) $c[] = (float)$p['price'];
    return $c ? min($c) : 0.0;
}

/* -------------------------------------------------------------------- cart */

function parse_ids($s): array { return array_values(array_unique(array_filter(array_map('intval', preg_split('/[,\s]+/', (string)$s))))); }

function cart_count(): int {
    if (!user()) return 0;
    try { $q = db()->prepare('SELECT COUNT(*) FROM cart_items WHERE user_id=?'); $q->execute([user()['id']]); return (int)$q->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}

function cart_rows(int $uid, ?array $ids = null): array {
    $sql = 'SELECT ci.id cart_id,ci.edition,ci.quantity,p.* FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.user_id=?';
    $args = [$uid];
    if ($ids !== null) {
        if (!$ids) return [];
        $sql .= ' AND ci.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $args = array_merge($args, $ids);
    }
    $q = db()->prepare($sql . ' ORDER BY ci.id DESC');
    $q->execute($args);
    return $q->fetchAll();
}

function line_unit(array $r): float { return $r['edition'] === 'digital' ? (float)$r['digital_price'] : (float)$r['price']; }

/** Returns '' when the cart line can be bought, otherwise a short reason. */
function line_problem(array $r): string {
    if (($r['status'] ?? '') !== 'active') return 'No longer available';
    if (line_unit($r) <= 0) return 'Edition unavailable';
    if ($r['edition'] === 'physical' && (int)$r['stock'] < 1) return 'Out of stock';
    if ($r['edition'] === 'physical' && (int)$r['quantity'] > (int)$r['stock']) return 'Only ' . (int)$r['stock'] . ' left';
    return '';
}

function owns_digital(int $uid, int $pid): bool {
    $q = db()->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.product_id=? AND oi.edition='digital' AND o.user_id=? AND o.payment_status='paid' LIMIT 1");
    $q->execute([$pid, $uid]);
    return (bool)$q->fetchColumn();
}

/* ------------------------------------------------------------------ orders */

function order_tab(array $o, array $items): string {
    if ($o['order_status'] === 'cancelled') return 'cancelled';
    if ($o['order_status'] === 'delivered') return 'completed';
    $allDigital = $items && !array_filter($items, function ($i) { return $i['edition'] !== 'digital'; });
    if ($allDigital && $o['payment_status'] === 'paid') return 'completed';
    if ($o['order_status'] === 'shipped') return 'receive';
    if ($o['payment_status'] === 'pending') return 'pay';
    return 'ship';
}
function order_tab_label(string $t): string { return ['pay' => 'To Pay', 'ship' => 'To Ship', 'receive' => 'To Receive', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$t] ?? ucfirst($t); }

function order_items_map(array $orderIds): array {
    if (!$orderIds) return [];
    $q = db()->prepare('SELECT oi.*,p.cover_path,p.format FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id IN (' . implode(',', array_fill(0, count($orderIds), '?')) . ') ORDER BY oi.id');
    $q->execute(array_values($orderIds));
    $map = [];
    foreach ($q->fetchAll() as $r) $map[$r['order_id']][] = $r;
    return $map;
}

function record_order_sales(int $oid): void {
    $sales = db()->prepare('SELECT oi.quantity,oi.unit_price,oi.unit_cost,p.genre FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
    $sales->execute([$oid]);
    foreach ($sales as $s) {
        db()->prepare("INSERT INTO analytics_history(record_date,category_name,units_sold,revenue,acquisition_cost,data_type) VALUES(CURDATE(),?,?,?,?,'historical_actual')")
            ->execute([$s['genre'] ?: 'Uncategorized', (int)$s['quantity'], (float)$s['unit_price'] * (int)$s['quantity'], (float)$s['unit_cost'] * (int)$s['quantity']]);
    }
}

function mark_order_paid(int $oid): void {
    $before=db()->prepare('SELECT order_status FROM orders WHERE id=?');$before->execute([$oid]);$oldStatus=$before->fetchColumn();
    $changed=db()->prepare("UPDATE orders SET payment_status='paid',order_status=IF(order_status='placed','processing',order_status) WHERE id=? AND payment_status IN ('pending','awaiting_cod')");$changed->execute([$oid]);
    if($changed->rowCount()!==1)return; // idempotent: analytics and entitlements are granted once per paid transition
    record_order_sales($oid);
    grant_order_library($oid);
    if(function_exists('feature_order_event')){feature_order_event($oid,'payment_confirmed','Payment manually confirmed by administrator');if($oldStatus==='placed')feature_order_event($oid,'processing','Order moved to processing after payment confirmation');$q=db()->prepare('SELECT user_id,order_number FROM orders WHERE id=?');$q->execute([$oid]);$n=$q->fetch();if($n&&function_exists('feature_notify'))feature_notify((int)$n['user_id'],'payment_confirmed','Payment confirmed','Payment for order '.$n['order_number'].' has been confirmed.','index.php?page=order&id='.$oid);}
}

function complete_delivery(array $order): void {
    if ($order['payment_status'] === 'awaiting_cod') {
        $changed=db()->prepare("UPDATE orders SET payment_status='paid' WHERE id=? AND payment_status='awaiting_cod'");$changed->execute([$order['id']]); // cash collected on delivery
        if($changed->rowCount()===1){record_order_sales((int)$order['id']);if(function_exists('feature_order_event'))feature_order_event((int)$order['id'],'payment_confirmed','Cash collected on delivery');}
    }
    db()->prepare("UPDATE orders SET order_status='delivered' WHERE id=?")->execute([$order['id']]);
    if(function_exists('feature_order_event'))feature_order_event((int)$order['id'],'delivered','Order delivered');
}

function cancel_order(array $order): void {
    if ($order['payment_status'] === 'paid') throw new Exception('Paid orders cannot be cancelled here. Process a documented refund instead.');
    if (in_array($order['order_status'], ['shipped', 'delivered', 'cancelled'], true)) throw new Exception('This order can no longer be cancelled.');
    $items = db()->prepare("SELECT * FROM order_items WHERE order_id=? AND edition='physical'");
    $items->execute([$order['id']]);
    foreach ($items as $it) {
        db()->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$it['quantity'], $it['product_id']]);
        record_inventory($it['product_id'], (int)$it['quantity'], 'adjustment', $order['order_number'], 'Stock restored after cancellation');
    }
    db()->prepare("UPDATE orders SET order_status='cancelled' WHERE id=?")->execute([$order['id']]);
    if(function_exists('feature_order_event'))feature_order_event((int)$order['id'],'cancelled','Unpaid order cancelled and stock restored');
}

/**
 * Create one order from several lines [['product_id'=>,'edition'=>,'quantity'=>]].
 * Runs in a transaction; throws on any problem (caller rolls back).
 * @return array [orderId, orderNumber, total]
 */
function place_order(array $lines, string $payment, string $recipient, string $phone, string $address, array $cartIds = []): array {
    $pdo = db(); $u = user();
    if (!isset(SHOP_PAYMENTS[$payment])) throw new Exception('Choose a valid payment method.');
    if (!$lines) throw new Exception('Select at least one item to check out.');
    $merged = [];
    foreach ($lines as $l) {
        $k = (int)$l['product_id'] . '|' . $l['edition'];
        if (!in_array($l['edition'], ['physical', 'digital'], true)) throw new Exception('Invalid edition.');
        if (isset($merged[$k])) $merged[$k]['quantity'] += (int)$l['quantity'];
        else $merged[$k] = ['product_id' => (int)$l['product_id'], 'edition' => $l['edition'], 'quantity' => (int)$l['quantity']];
    }
    ksort($merged); // consistent lock order
    $hasDigital = (bool)array_filter($merged, function ($l) { return $l['edition'] === 'digital'; });
    $hasPhysical = (bool)array_filter($merged, function ($l) { return $l['edition'] === 'physical'; });
    if ($hasDigital && $payment === 'Cash on Delivery') throw new Exception('Cash on Delivery is only available for physical items. Choose GCash or Bank transfer.');
    if ($hasPhysical && ($recipient === '' || $phone === '' || $address === '')) throw new Exception('Complete the recipient, phone number and delivery address.');

    $pdo->beginTransaction();
    if($cartIds){$lockedCart=$pdo->prepare('SELECT id FROM cart_items WHERE user_id=? AND id IN ('.implode(',',array_fill(0,count($cartIds),'?')).') FOR UPDATE');$lockedCart->execute(array_merge([(int)$u['id']],$cartIds));$lockedIds=array_map('intval',$lockedCart->fetchAll(PDO::FETCH_COLUMN));if(count($lockedIds)!==count(array_unique($cartIds)))throw new Exception('These cart items have already been checked out or changed. Refresh your cart.');}
    $subtotal = 0.0; $rows = [];
    foreach ($merged as $l) {
        $s = $pdo->prepare("SELECT * FROM products WHERE id=? AND status='active' FOR UPDATE");
        $s->execute([$l['product_id']]);
        $prod = $s->fetch();
        if (!$prod) throw new Exception('An item in your order is no longer available.');
        $digital = $l['edition'] === 'digital';
        $qty = $digital ? 1 : $l['quantity'];
        if ($qty < 1 || $qty > 50) throw new Exception('Quantity must be between 1 and 50.');
        $price = $digital ? (float)$prod['digital_price'] : (float)$prod['price'];
        if ($price <= 0) throw new Exception('"' . $prod['title'] . '" is not available in that edition.');
        if ($digital && owns_digital((int)$u['id'], (int)$prod['id'])) throw new Exception('You already own the digital edition of "' . $prod['title'] . '".');
        if (!$digital) {
            $r = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            $r->execute([$qty, $prod['id'], $qty]);
            if ($r->rowCount() !== 1) throw new Exception('Not enough stock for "' . $prod['title'] . '".');
        }
        $subtotal += $price * $qty;
        $rows[] = [$prod, $digital, $qty, $price];
    }
    $total = round($subtotal, 2);
    $num = 'LX-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $payStatus = $payment === 'Cash on Delivery' ? 'awaiting_cod' : 'pending';
    $pdo->prepare("INSERT INTO orders(order_number,user_id,subtotal,total,payment_method,payment_status,order_status,recipient,phone,shipping_address) VALUES(?,?,?,?,?,?, 'placed',?,?,?)")
        ->execute([$num, $u['id'], $total, $total, $payment, $payStatus, $hasPhysical ? $recipient : $u['name'], $phone, $address]);
    $oid = (int)$pdo->lastInsertId();
        if(function_exists('feature_order_event'))feature_order_event($oid,'placed','Order placed');
    foreach ($rows as [$prod, $digital, $qty, $price]) {
        $pdo->prepare('INSERT INTO order_items(order_id,product_id,title_snapshot,quantity,unit_price,unit_cost,edition) VALUES(?,?,?,?,?,?,?)')
            ->execute([$oid, $prod['id'], $prod['title'], $qty, $price, $prod['acquisition_cost'], $digital ? 'digital' : 'physical']);
        if (!$digital) record_inventory((int)$prod['id'], -$qty, 'sale', $num, 'Stock reserved for order');
    }
    if ($cartIds) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id=? AND id IN (' . implode(',', array_fill(0, count($cartIds), '?')) . ')')->execute(array_merge([$u['id']], $cartIds));
    }
    $pdo->commit();
    log_action('Order placed', 'orders', $oid, $num . ' · ' . $total);
    return [$oid, $num, $total];
}

/* ----------------------------------------------------------------- actions */

/** Handles cart / checkout / order POST actions. Returns normally if the action is not one of ours. */
function shop_handle_action(string $action): void {
    $pdo = db();
    switch ($action) {
    case 'cart_add':
    case 'buy_now': {
        require_login();
        $pid = (int)($_POST['product_id'] ?? 0);
        $edition = (string)($_POST['edition'] ?? 'physical');
        $qty = (int)($_POST['quantity'] ?? 1);
        if (!in_array($edition, ['physical', 'digital'], true)) throw new Exception('Choose an edition.');
        $s = $pdo->prepare("SELECT * FROM products WHERE id=? AND status='active'"); $s->execute([$pid]); $prod = $s->fetch();
        if (!$prod) throw new Exception('This title is unavailable.');
        $uid = (int)user()['id'];
        if ($edition === 'digital') {
            if ((float)$prod['digital_price'] <= 0) throw new Exception('There is no digital edition for this title.');
            if (owns_digital($uid, $pid)) throw new Exception('You already own the digital edition of this title.');
            $qty = 1;
        } else {
            if ((float)$prod['price'] <= 0 || (int)$prod['stock'] < 1) throw new Exception('The physical edition is out of stock.');
            if ($qty < 1 || $qty > 50) throw new Exception('Choose a quantity between 1 and 50.');
        }
        $cur = $pdo->prepare('SELECT id,quantity FROM cart_items WHERE user_id=? AND product_id=? AND edition=?'); $cur->execute([$uid, $pid, $edition]); $have = $cur->fetch();
        $new = $action === 'buy_now' || $edition === 'digital' ? $qty : ($have ? (int)$have['quantity'] : 0) + $qty;
        if ($edition === 'physical' && $new > (int)$prod['stock']) {
            throw new Exception($have && $action === 'cart_add' ? 'You already have ' . (int)$have['quantity'] . ' in your cart. Only ' . (int)$prod['stock'] . ' available.' : 'Only ' . (int)$prod['stock'] . ' left in stock.');
        }
        $pdo->prepare('INSERT INTO cart_items(user_id,product_id,edition,quantity) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)')->execute([$uid, $pid, $edition, $new]);
        if ($action === 'buy_now') {
            $cur->execute([$uid, $pid, $edition]);
            go('checkout&items=' . (int)$cur->fetchColumn());
        }
        $_SESSION['flash_success'] = 'Added to your cart.';
        go('product&id=' . $pid);
    }
    case 'cart_update': {
        require_login();
        $cid = (int)($_POST['cart_id'] ?? 0); $qty = (int)($_POST['quantity'] ?? 1);
        $q = $pdo->prepare('SELECT ci.id,ci.edition,p.stock FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.id=? AND ci.user_id=?');
        $q->execute([$cid, user()['id']]); $row = $q->fetch();
        if (!$row) throw new Exception('Cart item not found.');
        if ($row['edition'] === 'digital') $qty = 1;
        if ($qty < 1) $qty = 1;
        if ($qty > 50) throw new Exception('Maximum 50 per item.');
        if ($row['edition'] === 'physical' && $qty > (int)$row['stock']) throw new Exception('Only ' . (int)$row['stock'] . ' left in stock.');
        $pdo->prepare('UPDATE cart_items SET quantity=? WHERE id=?')->execute([$qty, $cid]);
        go('cart');
    }
    case 'cart_remove': {
        require_login();
        $pdo->prepare('DELETE FROM cart_items WHERE id=? AND user_id=?')->execute([(int)($_POST['cart_id'] ?? 0), user()['id']]);
        go('cart');
    }
    case 'cart_remove_selected':
    case 'cart_checkout': {
        require_login();
        $ids = array_values(array_unique(array_map('intval', $_POST['sel'] ?? [])));
        if (!$ids) throw new Exception('Select at least one item first.');
        if ($action === 'cart_remove_selected') {
            $pdo->prepare('DELETE FROM cart_items WHERE user_id=? AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')')->execute(array_merge([user()['id']], $ids));
            go('cart');
        }
        go('checkout&items=' . implode(',', $ids));
    }
    case 'place_order': {
        require_login();
        $ids = parse_ids($_POST['items'] ?? '');
        $rows = cart_rows((int)user()['id'], $ids);
        if (!$ids || count($rows) !== count($ids)) throw new Exception('Some items are no longer in your cart. Please review your cart.');
        $lines = [];
        foreach ($rows as $r) $lines[] = ['product_id' => $r['id'], 'edition' => $r['edition'], 'quantity' => $r['quantity']];
        [$oid, $num] = place_order($lines, (string)($_POST['payment'] ?? ''), post_text('recipient', 160), post_text('phone', 40), post_text('address', 1000), $ids);
        $_SESSION['flash_success'] = 'Order ' . $num . ' placed successfully.';
        go('order&id=' . $oid);
    }
    case 'cancel_my_order': {
        require_login();
        $oid = (int)($_POST['order_id'] ?? 0);
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE'); $q->execute([$oid, user()['id']]); $o = $q->fetch();
        if (!$o) throw new Exception('Order not found.');
        cancel_order($o);
        $pdo->commit();
        log_action('Order cancelled by customer', 'orders', $oid, $o['order_number']);
        $_SESSION['flash_success'] = 'Order ' . $o['order_number'] . ' was cancelled.';
        go('orders&tab=cancelled');
    }
    case 'confirm_received': {
        require_login();
        $oid = (int)($_POST['order_id'] ?? 0);
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE'); $q->execute([$oid, user()['id']]); $o = $q->fetch();
        if (!$o || $o['order_status'] !== 'shipped') throw new Exception('Only shipped orders can be confirmed as received.');
        complete_delivery($o);
        $pdo->commit();
        log_action('Order received by customer', 'orders', $oid, $o['order_number']);
        $_SESSION['flash_success'] = 'Thanks! Order ' . $o['order_number'] . ' is complete.';
        go('orders&tab=completed');
    }
    case 'admin_order_update': {
        require_role(['admin']);
        $oid = (int)($_POST['order_id'] ?? 0); $status = (string)($_POST['status'] ?? '');
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE'); $q->execute([$oid]); $o = $q->fetch();
        if (!$o) throw new Exception('Order not found.');
        if ($o['order_status'] === 'cancelled') throw new Exception('Cancelled orders cannot be updated.');
        if ($status === 'paid') {
            if (!in_array($o['payment_status'], ['pending', 'awaiting_cod'], true)) throw new Exception('This order cannot be marked paid from its current state.');
            mark_order_paid($oid);
        } elseif ($status === 'delivered' || in_array($status, ['processing', 'packed', 'shipped'], true)) {
            if (!in_array($o['payment_status'], ['paid', 'awaiting_cod'], true)) throw new Exception('Confirm payment before fulfilling this order.');
            if ($status === 'delivered') complete_delivery($o);
            else $pdo->prepare('UPDATE orders SET order_status=? WHERE id=?')->execute([$status, $oid]);
        } elseif ($status === 'cancelled') {
            cancel_order($o);
        } else throw new Exception('Invalid order status.');
        if(function_exists('feature_order_event')&&in_array($status,['processing','packed','shipped'],true))feature_order_event($oid,$status,'Order updated by administrator');$nq=$pdo->prepare('SELECT user_id,order_number FROM orders WHERE id=?');$nq->execute([$oid]);$no=$nq->fetch();if($no&&function_exists('feature_notify'))feature_notify((int)$no['user_id'],'order_status','Order status updated','Order '.$no['order_number'].' is now '.str_replace('_',' ',$status).'.','index.php?page=order&id='.$oid);
        $pdo->commit();
        log_action('Order updated', 'orders', $oid, $status);
        $_SESSION['flash_success'] = 'Order ' . $o['order_number'] . ' updated.';
        go('orders');
    }
    }
}
