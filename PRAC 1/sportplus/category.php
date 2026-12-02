<?php
require 'includes/bootstrap.php';

// category id by GET (category.php?id=2)
$categoryId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$rows = db_select($db, 'SELECT category_id, name, description FROM category WHERE category_id = ?', 'i', [$categoryId]);

if (!$rows) {
    http_response_code(404);
    $pageTitle = 'Category not found';
    require 'includes/header.php';
    echo '<p class="empty">This category does not exist. <a href="index.php">Back to the home page</a></p>';
    require 'includes/footer.php';
    exit;
}

$category = $rows[0];
$products = db_select(
    $db,
    'SELECT product_id, name, short_description, price, stock, image FROM product WHERE category_id = ? ORDER BY name',
    'i',
    [$categoryId]
);

$pageTitle = $category['name'];
require 'includes/header.php';
?>
<p class="breadcrumb"><a href="index.php">Home</a> / <?= h($category['name']) ?></p>
<h1><?= h($category['name']) ?></h1>
<p class="lead"><?= h($category['description']) ?></p>

<?php if (!$products): ?>
    <p class="empty">There are no products in this category yet.</p>
<?php else: ?>
    <section class="grid">
        <?php foreach ($products as $p): ?>
            <a class="card" href="product.php?id=<?= (int) $p['product_id'] ?>">
                <img src="assets/img/products/<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>">
                <div class="card-body">
                    <h2><?= h($p['name']) ?></h2>
                    <p><?= h($p['short_description']) ?></p>
                    <p class="price"><?= money($p['price']) ?></p>
                </div>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
