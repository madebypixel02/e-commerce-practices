<?php
require '../includes/bootstrap.php';
require 'auth.php';

$orders = db_select(
    $db,
    'SELECT o.order_id, o.order_date, o.contact_email, o.order_total, c.customer_type,
            r.full_name, s.description AS status,
            (SELECT SUM(units) FROM order_line l WHERE l.order_id = o.order_id) AS units
       FROM orders o
       JOIN customer c ON c.customer_id = o.customer_id
       LEFT JOIN registered_customer r ON r.customer_id = o.customer_id
       JOIN order_status s ON s.status_id = o.status_id
      ORDER BY o.order_date DESC, o.order_id DESC'
);

$pageTitle = 'Orders';
require 'admin_header.php';
?>
<h1>Orders</h1>
<?php if (!$orders): ?>
    <p class="empty">There are no orders yet.</p>
<?php else: ?>
    <table class="table">
        <thead>
            <tr><th>#</th><th>Date</th><th>Customer</th><th>Type</th><th>Units</th><th>Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= (int) $o['order_id'] ?></td>
                <td><?= h(date('d/m/Y H:i', strtotime($o['order_date']))) ?></td>
                <td><?= h($o['full_name'] ?: $o['contact_email']) ?></td>
                <td><span class="tag tag-<?= h($o['customer_type']) ?>"><?= $o['customer_type'] === 'registered' ? 'Registered' : 'Guest' ?></span></td>
                <td><?= (int) $o['units'] ?></td>
                <td><?= money($o['order_total']) ?></td>
                <td><?= h($o['status']) ?></td>
                <td><a class="btn btn-small" href="order.php?id=<?= (int) $o['order_id'] ?>">Details</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</main>
</body>
</html>
