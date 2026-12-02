<?php
require 'includes/bootstrap.php';

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$rows = db_select(
    $db,
    'SELECT p.product_id, p.name, p.long_description, p.price, p.stock, p.image,
            c.category_id, c.name AS category_name
       FROM product p JOIN category c ON c.category_id = p.category_id
      WHERE p.product_id = ?',
    'i',
    [$productId]
);

if (!$rows) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require 'includes/header.php';
    echo '<p class="empty">This product does not exist. <a href="index.php">Back to the home page</a></p>';
    require 'includes/footer.php';
    exit;
}

$product = $rows[0];
$pageTitle = $product['name'];
require 'includes/header.php';
?>
<p class="breadcrumb">
    <a href="index.php">Home</a> /
    <a href="category.php?id=<?= (int) $product['category_id'] ?>"><?= h($product['category_name']) ?></a> /
    <?= h($product['name']) ?>
</p>

<article class="product">
    <img src="assets/img/products/<?= h($product['image']) ?>" alt="<?= h($product['name']) ?>">
    <div class="product-info">
        <h1><?= h($product['name']) ?></h1>
        <p class="price big"><?= money($product['price']) ?></p>
        <p><?= h($product['long_description']) ?></p>

        <?php if ($product['stock'] > 0): ?>
            <p class="stock">In stock (<?= (int) $product['stock'] ?> units)</p>
            <form method="post" action="cart_action.php" class="add-form">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                <label for="units">Units</label>
                <input type="number" id="units" name="units" value="1" min="1" max="<?= (int) $product['stock'] ?>">
                <button type="submit" class="btn">Add to cart</button>
            </form>
        <?php else: ?>
            <p class="stock out">Out of stock</p>
        <?php endif; ?>
    </div>
</article>
<?php require 'includes/footer.php'; ?>
