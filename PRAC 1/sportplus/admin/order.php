<?php
require '../includes/bootstrap.php';
require 'auth.php';

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$rows = db_select(
    $db,
    'SELECT o.*, c.customer_type, c.created_at, r.full_name, r.email AS registered_email,
            s.description AS status
       FROM orders o
       JOIN customer c ON c.customer_id = o.customer_id
       LEFT JOIN registered_customer r ON r.customer_id = o.customer_id
       JOIN order_status s ON s.status_id = o.status_id
      WHERE o.order_id = ?',
    'i',
    [$orderId]
);
if (!$rows) {
    flash(['type' => 'error', 'text' => 'That order does not exist.']);
    redirect('orders.php');
}
$order = $rows[0];
$lines = db_select(
    $db,
    'SELECT l.line_number, l.units, l.unit_price, l.line_total, p.product_id, p.name
       FROM order_line l JOIN product p ON p.product_id = l.product_id
      WHERE l.order_id = ? ORDER BY l.line_number',
    'i',
    [$orderId]
);

$pageTitle = 'Order #' . $orderId;
require 'admin_header.php';
?>
<p class="breadcrumb"><a href="orders.php">Orders</a> / Order #<?= (int) $order['order_id'] ?></p>
<h1>Order #<?= (int) $order['order_id'] ?></h1>

<div class="summary">
    <section class="box">
        <h2>Customer</h2>
        <dl>
            <dt>Type</dt><dd><?= $order['customer_type'] === 'registered' ? 'Registered' : 'Guest' ?> (customer #<?= (int) $order['customer_id'] ?>)</dd>
            <?php if ($order['full_name']): ?><dt>Full name</dt><dd><?= h($order['full_name']) ?></dd><?php endif; ?>
            <dt>Email</dt><dd><?= h($order['contact_email']) ?></dd>
            <dt>Shipping address</dt>
            <dd><?= h($order['ship_address']) ?><br><?= h($order['ship_postcode']) ?> <?= h($order['ship_city']) ?></dd>
        </dl>
    </section>
    <section class="box">
        <h2>Order</h2>
        <dl>
            <dt>Date</dt><dd><?= h(date('d/m/Y H:i', strtotime($order['order_date']))) ?></dd>
            <dt>Status</dt><dd><?= h($order['status']) ?></dd>
            <dt>Total</dt><dd><?= money($order['order_total']) ?></dd>
        </dl>
    </section>
</div>

<h2>Lines</h2>
<table class="table">
    <thead><tr><th>Line</th><th>Product</th><th>Unit price</th><th>Units</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($lines as $l): ?>
        <tr>
            <td><?= (int) $l['line_number'] ?></td>
            <td><?= h($l['name']) ?> <small>(#<?= (int) $l['product_id'] ?>)</small></td>
            <td><?= money($l['unit_price']) ?></td>
            <td><?= (int) $l['units'] ?></td>
            <td><?= money($l['line_total']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="4">Total</th><th><?= money($order['order_total']) ?></th></tr></tfoot>
</table>
</main>
</body>
</html>
