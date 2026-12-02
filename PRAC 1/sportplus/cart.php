<?php
require 'includes/bootstrap.php';

$lines = cart_lines($db);
$total = cart_total($lines);

$pageTitle = 'Cart';
require 'includes/header.php';
?>
<h1>Your cart</h1>

<?php if (!$lines): ?>
    <p class="empty">Your cart is empty. <a href="index.php">Go back to the store</a></p>
<?php else: ?>
    <table class="table">
        <thead>
            <tr><th>Product</th><th>Price</th><th>Units</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($lines as $line): ?>
            <tr>
                <td class="cart-product">
                    <img src="assets/img/products/<?= h($line['image']) ?>" alt="">
                    <a href="product.php?id=<?= (int) $line['product_id'] ?>"><?= h($line['name']) ?></a>
                </td>
                <td><?= money($line['price']) ?></td>
                <td>
                    <form method="post" action="cart_action.php" class="inline-form">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                        <input type="number" name="units" value="<?= (int) $line['units'] ?>" min="0" max="<?= (int) $line['stock'] ?>">
                        <button type="submit" class="btn btn-small">Update</button>
                    </form>
                </td>
                <td><?= money($line['line_total']) ?></td>
                <td>
                    <form method="post" action="cart_action.php" class="inline-form">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $line['product_id'] ?>">
                        <button type="submit" class="btn btn-small btn-light">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3">Total</th><th colspan="2"><?= money($total) ?></th></tr>
        </tfoot>
    </table>

    <div class="actions">
        <form method="post" action="cart_action.php">
            <input type="hidden" name="action" value="empty">
            <button type="submit" class="btn btn-light">Empty cart</button>
        </form>
        <a class="btn btn-light" href="index.php">Keep shopping</a>
        <a class="btn" href="checkout.php">Checkout</a>
    </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
