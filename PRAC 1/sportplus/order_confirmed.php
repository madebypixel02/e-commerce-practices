<?php
require 'includes/bootstrap.php';

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// only the customer that just made the order can see it
if (($_SESSION['last_order'] ?? 0) !== $orderId) {
    redirect('index.php');
}

$order = db_select(
    $db,
    'SELECT o.order_id, o.order_date, o.contact_email, o.ship_name, o.ship_address, o.ship_city,
            o.ship_postcode, o.order_total, c.customer_type
       FROM orders o JOIN customer c ON c.customer_id = o.customer_id
      WHERE o.order_id = ?',
    'i',
    [$orderId]
)[0];
$lines = db_select(
    $db,
    'SELECT p.name, l.units, l.unit_price, l.line_total
       FROM order_line l JOIN product p ON p.product_id = l.product_id
      WHERE l.order_id = ? ORDER BY l.line_number',
    'i',
    [$orderId]
);

$pageTitle = 'Order confirmed';
require 'includes/header.php';
?>
<ol class="steps">
    <li class="done">1. Your details</li><li class="done">2. Summary</li><li class="current">3. Confirmation</li>
</ol>
<div class="alert alert-ok">
    Thank you for your purchase! Your order number is <strong>#<?= (int) $order['order_id'] ?></strong>.
</div>

<div class="summary">
    <section class="box">
        <h2>Shipping</h2>
        <dl>
            <?php if ($order['ship_name']): ?><dt>Name</dt><dd><?= h($order['ship_name']) ?></dd><?php endif; ?>
            <dt>Email</dt><dd><?= h($order['contact_email']) ?></dd>
            <dt>Address</dt><dd><?= h($order['ship_address']) ?><br><?= h($order['ship_postcode']) ?> <?= h($order['ship_city']) ?></dd>
            <dt>Customer</dt><dd><?= $order['customer_type'] === 'registered' ? 'Registered' : 'Guest' ?></dd>
            <dt>Date</dt><dd><?= h(date('d/m/Y H:i', strtotime($order['order_date']))) ?></dd>
        </dl>
    </section>
    <section class="box">
        <h2>Products</h2>
        <table class="table">
            <thead><tr><th>Product</th><th>Units</th><th>Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $l): ?>
                <tr><td><?= h($l['name']) ?></td><td><?= (int) $l['units'] ?> × <?= money($l['unit_price']) ?></td><td><?= money($l['line_total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th><?= money($order['order_total']) ?></th></tr></tfoot>
        </table>
    </section>
</div>
<p><a class="btn" href="index.php">Back to the store</a></p>
<?php require 'includes/footer.php'; ?>
